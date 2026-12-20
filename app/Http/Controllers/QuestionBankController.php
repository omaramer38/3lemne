<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreQuestionRequest;
use App\Models\Question;
use App\Models\Subject;
use App\Services\QuestionBankService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use ArPHP\I18N\Arabic;
use PhpOffice\PhpWord\IOFactory;
use Illuminate\Support\Facades\DB;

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
     * Export the question bank as PDF.
     */
    public function exportPdf(Subject $subject)
    {
        $this->authorize('export', [Question::class, $subject]);

        try {
            $rawSubjectName = $subject->name;
            $questions = $this->questionBankService->getAllQuestionsForExport($subject->id);
            $grouped = $questions->groupBy(fn ($question) => $question->unit?->name ?? __('General'));
            $subject->loadMissing('user:id,name');

            if ($questions->isEmpty()) {
                return redirect()
                    ->route('question-bank.index', $subject)
                    ->with('error', 'No questions in the bank to export.');
            }

            if (class_exists(Arabic::class)) {
                $arabic = new Arabic();
                
                // For dompdf, we need to reshape and reverse (forceRTL = true)
                // We also increase max_chars to 1000 to handle long questions
                $subject->name = $arabic->utf8Glyphs($subject->name, 1000, true, true);
                if ($subject->user) {
                    $subject->user->name = $arabic->utf8Glyphs($subject->user->name, 1000, true, true);
                }

                foreach ($questions as $question) {
                    $question->question_text = $arabic->utf8Glyphs($question->question_text, 1000, true, true);
                    foreach ($question->answers as $answer) {
                        $answer->answer_text = $arabic->utf8Glyphs($answer->answer_text, 1000, true, true);
                    }
                }
            }

            $pdfData = [
                'subject'   => $subject,
                'grouped'   => $grouped,
                'labels'    => [
                    'correct_answer' => class_exists(Arabic::class) ? (new Arabic())->utf8Glyphs(__('Correct Answer'), 1000, true, true) : __('Correct Answer'),
                    'generated_via'  => class_exists(Arabic::class) ? (new Arabic())->utf8Glyphs(__('Generated via 3lemne Platform'), 1000, true, true) : __('Generated via 3lemne Platform'),
                ]
            ];

            $pdf = Pdf::loadView('question-bank.pdf', $pdfData);

            $pdf->setPaper('A4', 'portrait');

            // Safe filename computed from the raw subject name (before Arabic glyph shaping)
            $safeName = trim(preg_replace('/[^a-zA-Z0-9_-]+/', '_', $rawSubjectName), '_');
            $filename = 'question_bank_' . ($safeName !== '' ? $safeName : ('subject_' . $subject->id)) . '_' . now()->format('Ymd') . '.pdf';

            return $pdf->download($filename);
        } catch (\Exception $e) {
            report($e);

            return redirect()
                ->route('question-bank.index', $subject)
                ->with('error', 'Failed to generate PDF. Please try again later.');
        }
    }

    public function importWord(Request $request, Subject $subject)
    {
        $this->authorize('update', $subject);

        $request->validate([
            'word_file' => 'required|file|mimes:docx|max:5120',
        ]);

        try {
            $phpWord = IOFactory::load($request->file('word_file')->getRealPath());
            $extracted = [];
            foreach ($phpWord->getSections() as $section) {
                foreach ($section->getElements() as $element) {
                    $this->extractWordElements($element, $subject, $extracted);
                }
            }

            $questionsData = [];
            $currentQuestion = null;

            foreach ($extracted as $item) {
                if ($item['type'] === 'image') {
                    if ($currentQuestion) {
                        $currentQuestion['image_path'] = $item['path'];
                    }
                    continue;
                }

                $lines = explode("\n", (string) $item['content']);
                foreach ($lines as $line) {
                    $line = trim($line);
                    if (empty($line)) continue;

                    $isOption = false;
                    $answerText = '';
                    $isCorrect = false;

                    if (preg_match('/^(?:[-*\x{2022}\x{2023}\x{25E6}\x{25AA}\x{2013}]|[أ-يa-zA-Z][\.\)\-\:]|\([أ-يa-zA-Z]\)|\[[أ-يa-zA-Z]\])\s*(.*)/u', $line, $matches)) {
                        $isOption = true;
                        $answerText = $matches[1];
                    } elseif (preg_match('/\((صح|correct|√)\)|\[(صح|correct|√)\]/ui', $line)) {
                        $isOption = true;
                        $answerText = $line;
                    } elseif ($currentQuestion && !empty($currentQuestion['answers']) && count($currentQuestion['answers']) < 6 && preg_match('/^[1-6][\.\)\-]\s*(.*)/u', $line, $matches) && !preg_match('/[؟\?]/u', $line)) {
                        $isOption = true;
                        $answerText = $matches[1];
                    }

                    if ($isOption) {
                        if ($currentQuestion) {
                            if (preg_match('/\((صح|correct|√)\)|\[(صح|correct|√)\]/ui', $answerText)) {
                                $isCorrect = true;
                                $answerText = preg_replace('/\((صح|correct|√)\)|\[(صح|correct|√)\]/ui', '', $answerText);
                            }

                            $cleanAnswer = trim($answerText);
                            if (!empty($cleanAnswer)) {
                                $currentQuestion['answers'][] = [
                                    'answer_text' => $cleanAnswer,
                                    'is_correct'  => $isCorrect,
                                ];
                            }
                        }
                    } else {
                        // New question!
                        if ($currentQuestion && !empty($currentQuestion['answers'])) {
                            $questionsData[] = $currentQuestion;
                        }

                        $cleanQText = preg_replace('/^(?:س(?:ؤال)?\s*\d*[\.:\-]?|q(?:uestion)?\s*\d*[\.:\-]?|\d+[\.\)\-:])\s*/ui', '', $line);

                        $currentQuestion = [
                            'question_text' => trim($cleanQText) ?: $line,
                            'image_path'    => null,
                            'answers'       => [],
                        ];
                    }
                }
            }

            // Add the last question
            if ($currentQuestion && !empty($currentQuestion['answers'])) {
                $questionsData[] = $currentQuestion;
            }

            if (empty($questionsData)) {
                return back()->with('error', __('No questions found in the file. Please check the format.'));
            }

            DB::transaction(function () use ($subject, $questionsData) {
                foreach ($questionsData as $qData) {
                    $answersForService = array_map(function($a) {
                        return [
                            'text' => $a['answer_text'],
                            'is_correct' => $a['is_correct']
                        ];
                    }, $qData['answers']);

                    $this->questionBankService->createQuestionIfNotExists(
                        $subject->id,
                        $qData['question_text'],
                        $answersForService,
                        auth()->id(),
                        null,
                        $qData['points'] ?? null,
                        $qData['image_path'] ?? null
                    );
                }
            });

            return back()->with('success', count($questionsData) . ' ' . __('questions imported successfully!'));
        } catch (\Exception $e) {
            return back()->with('error', __('Error processing file: ') . $e->getMessage());
        }
    }

    private function extractWordElements($element, Subject $subject, array &$extracted): void
    {
        if ($element instanceof \PhpOffice\PhpWord\Element\Image) {
            $imageBinary = $element->getImageString();
            if ($imageBinary) {
                $ext = strtolower((string) ($element->getImageExtension() ?: 'png'));
                $allowedExts = ['png', 'jpg', 'jpeg', 'webp', 'gif'];
                if (!in_array($ext, $allowedExts, true)) {
                    return;
                }
                $filename = 'questions/' . $subject->id . '/' . \Illuminate\Support\Str::random(32) . '.' . $ext;
                \Illuminate\Support\Facades\Storage::disk('public')->put($filename, $imageBinary);
                $extracted[] = ['type' => 'image', 'path' => $filename];
            }
        } elseif (method_exists($element, 'getText')) {
            $text = trim((string) $element->getText());
            if ($text !== '') {
                $extracted[] = ['type' => 'text', 'content' => $text];
            }
        } elseif (method_exists($element, 'getElements')) {
            foreach ($element->getElements() as $child) {
                $this->extractWordElements($child, $subject, $extracted);
            }
        } elseif (method_exists($element, 'getParagraphs')) {
            foreach ($element->getParagraphs() as $para) {
                $this->extractWordElements($para, $subject, $extracted);
            }
        } elseif (method_exists($element, 'getItems')) {
            foreach ($element->getItems() as $item) {
                $this->extractWordElements($item, $subject, $extracted);
            }
        }
    }
}
