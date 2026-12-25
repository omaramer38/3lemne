<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreQuestionRequest;
use App\Models\Question;
use App\Models\Subject;
use App\Services\QuestionBankService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use ArPHP\I18N\Arabic;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;

class QuestionBankController extends Controller
{
    public function __construct(
        private readonly QuestionBankService $questionBankService
    ) {
        $this->middleware('auth');
        $this->middleware('role:teacher');
    }

    /**
     * Display the question bank for a subject.
     */
    public function index(Request $request, Subject $subject)
    {
        $this->authorize('viewBank', [Question::class, $subject]);

        $search = $request->input('search');
        $units = $subject->units()->orderBy('name')->get();
        $unitId = $request->input('unit_id');
        $selectedUnit = null;
        $filterUnitId = null;

        if ($unitId === 'general') {
            $filterUnitId = 'general';
        } elseif (is_numeric($unitId)) {
            $selectedUnit = $units->firstWhere('id', (int) $unitId);
            $filterUnitId = $selectedUnit?->id;
        }

        $questions = $this->questionBankService->searchQuestions(
            $subject->id,
            $search,
            20,
            $filterUnitId
        );

        return view('question-bank.index', compact('subject', 'questions', 'search', 'units', 'selectedUnit', 'unitId'));
    }

    /**
     * Store a new question in the bank.
     */
    public function store(StoreQuestionRequest $request, Subject $subject)
    {
        $this->authorize('create', [Question::class, $subject]);

        $validated = $request->validated();

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store("questions/{$subject->id}", 'public');
        }

        $question = $this->questionBankService->createQuestionIfNotExists(
            $subject->id,
            $validated['question_text'],
            $validated['answers'],
            Auth::id(),
            $validated['unit_id'] ?? null,
            $validated['points'] ?? null,
            $imagePath
        );

        return redirect()
            ->route('question-bank.index', $subject)
            ->with('success', __('Question added to the bank successfully!'));
    }

    /**
     * Store a new unit for the subject's question bank.
     */
    public function storeUnit(Request $request, Subject $subject)
    {
        $this->authorize('create', [Question::class, $subject]);

        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $subject->units()->create([
            'name'       => $request->input('name'),
            'created_by' => Auth::id(),
        ]);

        return redirect()
            ->route('question-bank.index', $subject)
            ->with('success', __('Unit created successfully.'));
    }

    /**
     * Update an existing question in the bank.
     */
    public function update(StoreQuestionRequest $request, Subject $subject, Question $question)
    {
        abort_unless((int) $question->subject_id === (int) $subject->id, 404);
        $this->authorize('update', $question);

        $validated = $request->validated();

        $imagePath = null;
        if ($request->hasFile('image')) {
            if ($question->image_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($question->image_path)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($question->image_path);
            }
            $imagePath = $request->file('image')->store("questions/{$subject->id}", 'public');
        } elseif ($request->boolean('remove_image')) {
            if ($question->image_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($question->image_path)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($question->image_path);
            }
            $imagePath = '';
        }

        $this->questionBankService->updateQuestion(
            $question,
            $validated['question_text'],
            $validated['answers'],
            $validated['unit_id'] ?? null,
            $validated['points'] ?? null,
            $imagePath
        );

        return redirect()
            ->route('question-bank.index', $subject)
            ->with('success', __('Question updated successfully!'));
    }

    /**
     * Delete a question from the bank.
     */
    public function destroy(Subject $subject, Question $question)
    {
        abort_unless((int) $question->subject_id === (int) $subject->id, 404);

        $this->authorize('delete', $question);

        $deleted = $this->questionBankService->deleteQuestion($question);

        if (!$deleted) {
            return redirect()
                ->route('question-bank.index', $subject)
                ->with('error', 'Cannot delete this question — it is used in quizzes with student attempts.');
        }

        return redirect()
            ->route('question-bank.index', $subject)
            ->with('success', 'Question deleted successfully.');
    }

    /**
     * API: Fetch questions for a subject (used by quiz creation form).
     */
    public function apiSearch(Request $request, Subject $subject)
    {
        $this->authorize('viewBank', [Question::class, $subject]);

        $search = $request->input('q');
        $limit = min((int) $request->input('limit', 50), 100);
        $unitId = $request->input('unit_id');
        $unitId = $unitId === 'general' ? 'general' : (is_numeric($unitId) ? (int) $unitId : null);

        if (is_int($unitId) && !$subject->units()->where('id', $unitId)->exists()) {
            $unitId = null;
        }

        $questions = $this->questionBankService->getQuestionsForApi(
            $subject->id,
            $search,
            $limit,
            $unitId
        );

        return response()->json([
            'questions' => $questions->map(fn (Question $q) => [
                'id'            => $q->id,
                'question_text' => $q->question_text,
                'image_path'    => $q->image_path,
                'image_url'     => $q->image_path ? url('img/' . $q->image_path) : null,
                'points'        => $q->points,
                'answers'       => $q->answers->map(fn ($a) => [
                    'id'         => $a->id,
                    'text'       => $a->answer_text,
                    'is_correct' => $a->is_correct,
                ]),
            ]),
        ]);
    }

    /**
     * Export the question bank as PDF (supports unit filter & teacher/student copies).
     */
    public function exportPdf(Request $request, Subject $subject)
    {
        $this->authorize('export', [Question::class, $subject]);

        try {
            $rawSubjectName = $subject->name;
            $unitParam = $request->query('unit_id');
            $filterUnitId = null;

            if ($unitParam === 'general') {
                $filterUnitId = 'general';
            } elseif (is_numeric($unitParam)) {
                $unitId = (int) $unitParam;
                if ($subject->units()->where('id', $unitId)->exists()) {
                    $filterUnitId = $unitId;
                }
            }

            $includeAnswers = $request->query('include_answers', '1') !== '0';
            $questions = $this->questionBankService->getAllQuestionsForExport($subject->id, $filterUnitId, 500);
            $subject->loadMissing('user:id,name');

            if ($questions->isEmpty()) {
                return redirect()
                    ->route('question-bank.index', $subject)
                    ->with('error', app()->getLocale() === 'ar' ? 'لا توجد أسئلة لتصديرها.' : 'No questions in the bank to export.');
            }

            $arabic = class_exists(Arabic::class) ? new Arabic() : null;
            $shape = function (?string $text) use ($arabic): string {
                $text = (string) ($text ?? '');
                if ($text === '' || ! $arabic) {
                    return $text;
                }
                if (preg_match('/\p{Arabic}/u', $text)) {
                    return $arabic->utf8Glyphs($text, 1000, true, true);
                }
                return $text;
            };

            $publicDisk = Storage::disk('public');
            foreach ($questions as $question) {
                $question->shaped_text = $shape($question->question_text);
                $question->pdf_image_uri = null;

                if ($question->image_path && str_starts_with($question->image_path, 'questions/') && ! str_contains($question->image_path, '..')) {
                    if ($publicDisk->exists($question->image_path)) {
                        $binary = $publicDisk->get($question->image_path);
                        $ext = strtolower(pathinfo($question->image_path, PATHINFO_EXTENSION));
                        $mime = match ($ext) {
                            'jpg', 'jpeg' => 'image/jpeg',
                            'webp' => 'image/webp',
                            'gif' => 'image/gif',
                            default => 'image/png',
                        };
                        if (strlen($binary) <= 2 * 1024 * 1024) {
                            $question->pdf_image_uri = 'data:' . $mime . ';base64,' . base64_encode($binary);
                        }
                    }
                }

                foreach ($question->answers as $answer) {
                    $answer->shaped_text = $shape($answer->answer_text);
                }
            }

            $generalLabel = app()->getLocale() === 'ar' ? 'أسئلة عامة' : __('General');
            $grouped = $questions->groupBy(fn ($question) => $shape($question->unit?->name ?? $generalLabel));

            $isAr = app()->getLocale() === 'ar';
            $modeText = $includeAnswers
                ? ($isAr ? 'نسخة المدرس (بنموذج الإجابة)' : 'Teacher Copy (Answer Key)')
                : ($isAr ? 'نسخة الطالب (بدون إجابات)' : 'Student Copy (Worksheet)');

            $pdfData = [
                'subject' => $subject,
                'questions' => $questions,
                'grouped' => $grouped,
                'totalQuestions' => $questions->count(),
                'includeAnswers' => $includeAnswers,
                'shapedSubjectName' => $shape($rawSubjectName),
                'shapedTeacherName' => $shape($subject->user?->name ?? '—'),
                'generatedAt' => now()->format('d/m/Y H:i'),
                'labels' => [
                    'title' => $rawSubjectName . ' - Question Bank',
                    'mode' => $shape($modeText),
                    'teacher' => $shape($isAr ? 'المدرس' : 'Teacher'),
                    'total_questions' => $shape($isAr ? 'إجمالي الأسئلة' : 'Total Questions'),
                    'points' => $shape($isAr ? 'درجة' : 'pts'),
                    'correct_answer' => $shape($isAr ? 'إجابة صحيحة' : 'Correct Answer'),
                    'generated_via' => $shape($isAr ? 'تم التصدير عبر منصة علمني 3lemne' : 'Generated via 3lemne Platform'),
                ],
            ];

            $pdf = Pdf::loadView('question-bank.pdf', $pdfData);
            $pdf->setPaper('A4', 'portrait');

            $safeName = trim(preg_replace('/[^a-zA-Z0-9_-]+/', '_', $rawSubjectName), '_');
            $suffix = $includeAnswers ? 'teacher' : 'student';
            $filename = 'question_bank_' . ($safeName !== '' ? $safeName : ('subject_' . $subject->id)) . '_' . $suffix . '_' . now()->format('Ymd') . '.pdf';

            return $pdf->download($filename);
        } catch (\Throwable $e) {
            report($e);

            return redirect()
                ->route('question-bank.index', $subject)
                ->with('error', app()->getLocale() === 'ar' ? 'تعذر إنشاء ملف PDF. يرجى المحاولة مرة أخرى.' : 'Failed to generate PDF. Please try again later.');
        }
    }

    /**
     * Download a ready-to-fill Word (.docx) template for easy question importing.
     */
    public function downloadWordTemplate(Subject $subject)
    {
        $this->authorize('viewBank', [Question::class, $subject]);

        $phpWord = new PhpWord();
        $section = $phpWord->addSection();

        $rtlPara = ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::RIGHT, 'bidi' => true];
        $titleFont = ['name' => 'Arial', 'size' => 14, 'bold' => true, 'color' => '1E3A8A', 'rtl' => true];
        $noteFont = ['name' => 'Arial', 'size' => 10, 'color' => '475569', 'rtl' => true];
        $qFont = ['name' => 'Arial', 'size' => 12, 'bold' => true, 'color' => '0F172A', 'rtl' => true];
        $aFont = ['name' => 'Arial', 'size' => 11, 'color' => '1E293B', 'rtl' => true];

        $section->addText('قالب استيراد الأسئلة لمنصة 3lemne — ' . $subject->name, $titleFont, $rtlPara);
        $section->addText('الطريقة: اكتب السؤال في سطر، ثم كل اختيار في سطر منفصل يبدأ بـ ( - ) أو ( أ) / ب) )، واكتب (صح) أو (correct) بجانب الإجابة الصحيحة.', $noteFont, $rtlPara);
        $section->addText('احذف هذا التنويه واستبدل الأمثلة بأسئلتك، ثم ارفع الملف بصيغة .docx.', $noteFont, $rtlPara);
        $section->addTextBreak(1);

        $section->addText('س1: ما هو ناتج جمع 5 + 7؟', $qFont, $rtlPara);
        $section->addText('- 10', $aFont, $rtlPara);
        $section->addText('- 12 (صح)', $aFont, $rtlPara);
        $section->addText('- 14', $aFont, $rtlPara);
        $section->addText('- 15', $aFont, $rtlPara);
        $section->addTextBreak(1);

        $section->addText('س2: ما هي عاصمة مصر؟', $qFont, $rtlPara);
        $section->addText('أ) الإسكندرية', $aFont, $rtlPara);
        $section->addText('ب) القاهرة (correct)', $aFont, $rtlPara);
        $section->addText('ج) الجيزة', $aFont, $rtlPara);
        $section->addText('د) أسوان', $aFont, $rtlPara);

        $tempPath = tempnam(sys_get_temp_dir(), '3lemne_qb_') . '.docx';
        $writer = IOFactory::createWriter($phpWord, 'Word2007');
        $writer->save($tempPath);

        return response()->download($tempPath, '3lemne_questions_template.docx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Import questions from a .docx Word file into the question bank.
     */
    public function importWord(Request $request, Subject $subject)
    {
        $this->authorize('update', $subject);

        $validated = $request->validate([
            'word_file' => 'required|file|mimes:docx|max:5120',
            'unit_id' => [
                'nullable',
                'integer',
                Rule::exists('units', 'id')->where(fn ($q) => $q->where('subject_id', $subject->id)),
            ],
            'default_points' => 'nullable|numeric|min:0|max:1000',
        ]);

        $unitId = isset($validated['unit_id']) ? (int) $validated['unit_id'] : null;
        $defaultPoints = array_key_exists('default_points', $validated) && $validated['default_points'] !== null
            ? (float) $validated['default_points']
            : null;

        try {
            $phpWord = IOFactory::load($request->file('word_file')->getRealPath());
            $extracted = [];
            $imageCount = 0;

            foreach ($phpWord->getSections() as $section) {
                foreach ($section->getElements() as $element) {
                    $this->extractWordElements($element, $extracted, $imageCount);
                }
            }

            $questionsData = [];
            $currentQuestion = null;
            $skippedCount = 0;

            $commitCurrentQuestion = function () use (&$currentQuestion, &$questionsData, &$skippedCount): void {
                if (! $currentQuestion) {
                    return;
                }
                if (count($currentQuestion['answers']) >= 2) {
                    $questionsData[] = $currentQuestion;
                } else {
                    $skippedCount++;
                }
                $currentQuestion = null;
            };

            foreach ($extracted as $item) {
                if ($item['type'] === 'image') {
                    if ($currentQuestion && $currentQuestion['image'] === null) {
                        $currentQuestion['image'] = $item;
                    }
                    continue;
                }

                $lines = preg_split('/\R/u', (string) $item['content']) ?: [];
                foreach ($lines as $rawLine) {
                    $line = trim($rawLine);
                    if ($line === '') {
                        continue;
                    }

                    // Skip template instruction lines if teacher forgot to delete them
                    if (
                        str_contains($line, 'قالب استيراد الأسئلة لمنصة') ||
                        str_contains($line, 'احذف هذا التنويه واستبدل الأمثلة') ||
                        str_starts_with($line, 'الطريقة: اكتب السؤال في سطر')
                    ) {
                        continue;
                    }

                    $isOption = false;
                    $answerText = '';
                    $isCorrect = false;

                    if (preg_match('/^(?:[-*\x{2022}\x{2023}\x{25E6}\x{25AA}\x{2013}\x{2014}]|[أإآا-يa-zA-Z][\.\)\-\:]|\([أإآا-يa-zA-Z]\)|\[[أإآا-يa-zA-Z]\])\s*(.+)/u', $line, $matches)) {
                        $isOption = true;
                        $answerText = $matches[1];
                    } elseif ($currentQuestion && preg_match('/\((صح|correct|√|✓)\)|\[(صح|correct|√|✓)\]/ui', $line)) {
                        $isOption = true;
                        $answerText = $line;
                    } elseif ($currentQuestion && count($currentQuestion['answers']) < 6 && preg_match('/^[1-6][\.\)\-]\s*(.+)/u', $line, $matches) && ! preg_match('/[؟\?]/u', $line) && ! empty($currentQuestion['answers'])) {
                        $isOption = true;
                        $answerText = $matches[1];
                    }

                    if ($isOption) {
                        if (! $currentQuestion) {
                            continue;
                        }

                        if (preg_match('/\((صح|correct|√|✓)\)|\[(صح|correct|√|✓)\]/ui', $answerText)) {
                            $isCorrect = true;
                            $answerText = preg_replace('/\((صح|correct|√|✓)\)|\[(صح|correct|√|✓)\]/ui', '', $answerText);
                        } elseif (preg_match('/\s*\*\s*$/u', $answerText)) {
                            $isCorrect = true;
                            $answerText = preg_replace('/\s*\*\s*$/u', '', $answerText);
                        }

                        $cleanAnswer = trim((string) $answerText);
                        if ($cleanAnswer !== '' && count($currentQuestion['answers']) < 6) {
                            $currentQuestion['answers'][] = [
                                'text' => mb_substr($cleanAnswer, 0, 500),
                                'is_correct' => $isCorrect,
                            ];
                        }
                    } else {
                        $commitCurrentQuestion();

                        $cleanQText = preg_replace('/^(?:س(?:ؤال)?\s*\d*[\.:\-\)]?|q(?:uestion)?\s*\d*[\.:\-\)]?|\d+[\.\)\-:])\s*/ui', '', $line);
                        $finalQText = trim((string) $cleanQText) ?: $line;

                        $currentQuestion = [
                            'question_text' => mb_substr($finalQText, 0, 2000),
                            'image' => null,
                            'answers' => [],
                        ];
                    }
                }
            }

            $commitCurrentQuestion();

            if (empty($questionsData)) {
                return back()->with('error', app()->getLocale() === 'ar'
                    ? 'لم يتم العثور على أسئلة صالحة في الملف. تأكد أن كل سؤال تحته إجابتان على الأقل، أو حمّل قالب Word الجاهز.'
                    : __('No valid questions found in the file. Each question needs at least 2 answers.'));
            }

            $importedCount = 0;
            $duplicateCount = 0;
            $noCorrectCount = 0;
            $storedImagePaths = [];

            try {
                DB::transaction(function () use (
                    $subject,
                    $questionsData,
                    $unitId,
                    $defaultPoints,
                    &$importedCount,
                    &$duplicateCount,
                    &$noCorrectCount,
                    &$storedImagePaths
                ) {
                    $disk = Storage::disk('public');

                    foreach ($questionsData as $qData) {
                        $hash = $this->questionBankService->generateHash($qData['question_text']);
                        $exists = Question::where('subject_id', $subject->id)
                            ->where('question_hash', $hash)
                            ->exists();

                        if ($exists) {
                            $duplicateCount++;
                            continue;
                        }

                        $imagePath = null;
                        if (! empty($qData['image'])) {
                            $filename = 'questions/' . $subject->id . '/' . Str::random(32) . '.' . $qData['image']['ext'];
                            $disk->put($filename, $qData['image']['binary']);
                            $storedImagePaths[] = $filename;
                            $imagePath = $filename;
                        }

                        $hasCorrect = collect($qData['answers'])->contains(fn ($a) => ! empty($a['is_correct']));
                        if (! $hasCorrect) {
                            $noCorrectCount++;
                        }

                        $this->questionBankService->createQuestionIfNotExists(
                            $subject->id,
                            $qData['question_text'],
                            $qData['answers'],
                            auth()->id(),
                            $unitId,
                            $defaultPoints,
                            $imagePath
                        );

                        $importedCount++;
                    }
                });
            } catch (\Throwable $txError) {
                if (! empty($storedImagePaths)) {
                    Storage::disk('public')->delete($storedImagePaths);
                }
                throw $txError;
            }

            $isAr = app()->getLocale() === 'ar';
            $parts = [];
            if ($importedCount > 0) {
                $parts[] = $isAr ? "تم استيراد {$importedCount} سؤال بنجاح" : "{$importedCount} questions imported successfully";
            }
            if ($duplicateCount > 0) {
                $parts[] = $isAr ? "تم تخطي {$duplicateCount} سؤال مكرر" : "{$duplicateCount} duplicate skipped";
            }
            if ($skippedCount > 0) {
                $parts[] = $isAr ? "تم تخطي {$skippedCount} فقرة غير مكتملة" : "{$skippedCount} incomplete skipped";
            }
            if ($noCorrectCount > 0) {
                $parts[] = $isAr ? "تنبيه: {$noCorrectCount} سؤال بدون إجابة صحيحة محددة (يرجى مراجعتها)" : "Note: {$noCorrectCount} question(s) have no correct answer marked";
            }

            $message = implode(' • ', $parts) ?: ($isAr ? 'لم يتم استيراد أسئلة جديدة.' : 'No new questions imported.');

            return back()->with($importedCount > 0 ? 'success' : 'error', $message);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', app()->getLocale() === 'ar'
                ? 'تعذر قراءة ملف Word. تأكد أنه ملف .docx سليم وحاول مرة أخرى.'
                : 'Failed to process the Word file. Please ensure it is a valid .docx file.');
        }
    }

    /**
     * Extract Word elements while keeping each paragraph/TextRun joined as a single line
     * and buffering validated images in memory to avoid orphan files on disk.
     */
    private function extractWordElements($element, array &$extracted, int &$imageCount): void
    {
        $maxImages = 50;
        $maxImageBytes = 2 * 1024 * 1024;
        $allowedExts = ['png', 'jpg', 'jpeg', 'webp', 'gif'];

        if ($element instanceof \PhpOffice\PhpWord\Element\Image) {
            if ($imageCount >= $maxImages) {
                return;
            }
            $imageBinary = $element->getImageString();
            if ($imageBinary && strlen($imageBinary) <= $maxImageBytes) {
                $ext = strtolower((string) ($element->getImageExtension() ?: 'png'));
                if (in_array($ext, $allowedExts, true)) {
                    $extracted[] = ['type' => 'image', 'binary' => $imageBinary, 'ext' => $ext];
                    $imageCount++;
                }
            }
            return;
        }

        // Preserve a full TextRun (e.g., mixed bold + normal Arabic text) as ONE line
        if ($element instanceof \PhpOffice\PhpWord\Element\TextRun) {
            $buffer = '';
            foreach ($element->getElements() as $child) {
                if ($child instanceof \PhpOffice\PhpWord\Element\Image) {
                    if (trim($buffer) !== '') {
                        $extracted[] = ['type' => 'text', 'content' => trim($buffer)];
                        $buffer = '';
                    }
                    $this->extractWordElements($child, $extracted, $imageCount);
                } elseif ($child instanceof \PhpOffice\PhpWord\Element\TextBreak) {
                    if (trim($buffer) !== '') {
                        $extracted[] = ['type' => 'text', 'content' => trim($buffer)];
                        $buffer = '';
                    }
                } elseif (method_exists($child, 'getText')) {
                    $buffer .= (string) $child->getText();
                }
            }
            if (trim($buffer) !== '') {
                $extracted[] = ['type' => 'text', 'content' => trim($buffer)];
            }
            return;
        }

        // Preserve ListItem as an option line so auto-bulleted/numbered Word lists parse cleanly
        if ($element instanceof \PhpOffice\PhpWord\Element\ListItem) {
            $text = trim((string) $element->getText());
            if ($text !== '') {
                $extracted[] = ['type' => 'text', 'content' => '- ' . $text];
            }
            return;
        }

        if ($element instanceof \PhpOffice\PhpWord\Element\ListItemRun) {
            $buffer = '';
            foreach ($element->getElements() as $child) {
                if (method_exists($child, 'getText')) {
                    $buffer .= (string) $child->getText();
                }
            }
            if (trim($buffer) !== '') {
                $extracted[] = ['type' => 'text', 'content' => '- ' . trim($buffer)];
            }
            return;
        }

        if (method_exists($element, 'getText')) {
            $text = trim((string) $element->getText());
            if ($text !== '') {
                $extracted[] = ['type' => 'text', 'content' => $text];
            }
        } elseif (method_exists($element, 'getElements')) {
            foreach ($element->getElements() as $child) {
                $this->extractWordElements($child, $extracted, $imageCount);
            }
        } elseif (method_exists($element, 'getParagraphs')) {
            foreach ($element->getParagraphs() as $para) {
                $this->extractWordElements($para, $extracted, $imageCount);
            }
        } elseif (method_exists($element, 'getItems')) {
            foreach ($element->getItems() as $item) {
                $this->extractWordElements($item, $extracted, $imageCount);
            }
        }
    }
}
