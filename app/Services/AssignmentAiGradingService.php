<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class AssignmentAiGradingService
{
    public const BATCH_SIZE = 6;
    private const MAX_ANSWER_CHARS_BATCH = 2000;
    private const MAX_PDF_BYTES = 5242880; // 5 MB read cap
    private const MAX_PDF_STREAMS = 50;
    private const MAX_STREAM_INFLATED_BYTES = 2097152; // 2 MB zip-bomb cap

    protected LlmGradingService $llmService;

    public function __construct(LlmGradingService $llmService)
    {
        $this->llmService = $llmService;
    }

    /**
     * Grade an assignment submission automatically using AI.
     *
     * Never assigns fake/arbitrary scores for images or unreadable files.
     *
     * @param AssignmentSubmission $submission
     * @return array{score: float|null, feedback: string, graded: bool}
     */
    public function gradeSubmission(AssignmentSubmission $submission): array
    {
        $assignment = $submission->assignment;
        if (!$assignment) {
            return [
                'score' => null,
                'feedback' => 'خطأ: لم يتم العثور على بيانات الواجب.',
                'graded' => false,
            ];
        }

        if (!$submission->hasFile()) {
            return [
                'score' => null,
                'feedback' => 'لم يتم العثور على ملف التسليم.',
                'graded' => false,
            ];
        }

        $filePath = Storage::disk('public')->path($submission->file_path);
        $fileType = strtolower($submission->file_type ?? pathinfo($filePath, PATHINFO_EXTENSION));

        // Images and legacy binary .doc files require manual teacher review
        if (in_array($fileType, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'doc'], true)) {
            return $this->manualReviewResult($fileType);
        }

        $extractedText = $this->extractTextFromFile($filePath, $fileType);

        if (empty(trim($extractedText))) {
            return $this->manualReviewResult($fileType);
        }

        $result = $this->gradeAssignmentText(
            $assignment->title,
            (string) ($assignment->description ?? ''),
            (string) ($assignment->model_answer ?? ''),
            $extractedText,
            (float) $assignment->total_points
        );

        return [
            'score' => $result['score'],
            'feedback' => $result['feedback'],
            'graded' => true,
        ];
    }

    /**
     * Grade a batch of submissions in a single AI request (anonymized by submission ID, no PII sent).
     *
     * @param Assignment $assignment
     * @param Collection<int, AssignmentSubmission> $submissions
     * @return array{graded: int, manual_review: int, skipped: int, failed: int}
     */
    public function gradeBatch(Assignment $assignment, Collection $submissions): array
    {
        $stats = [
            'graded' => 0,
            'manual_review' => 0,
            'skipped' => 0,
            'failed' => 0,
        ];

        $maxPoints = (float) $assignment->total_points;
        $payloadItems = [];
        $validSubmissions = [];

        foreach ($submissions as $submission) {
            if ($submission->is_manually_graded || !$submission->hasFile()) {
                $stats['skipped']++;
                continue;
            }

            $filePath = Storage::disk('public')->path($submission->file_path);
            $fileType = strtolower($submission->file_type ?? pathinfo($filePath, PATHINFO_EXTENSION));

            if (in_array($fileType, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'doc'], true)) {
                $manual = $this->manualReviewResult($fileType);
                $submission->update([
                    'score' => null,
                    'ai_feedback' => $manual['feedback'],
                    'status' => 'submitted',
                ]);
                $stats['manual_review']++;
                continue;
            }

            $extractedText = trim($this->extractTextFromFile($filePath, $fileType));
            if ($extractedText === '') {
                $manual = $this->manualReviewResult($fileType);
                $submission->update([
                    'score' => null,
                    'ai_feedback' => $manual['feedback'],
                    'status' => 'submitted',
                ]);
                $stats['manual_review']++;
                continue;
            }

            $id = (int) $submission->id;
            $validSubmissions[$id] = $submission;
            $payloadItems[] = [
                'id' => $id,
                'answer' => mb_substr($extractedText, 0, self::MAX_ANSWER_CHARS_BATCH),
            ];
        }

        if (empty($payloadItems)) {
            return $stats;
        }

        $aiResults = $this->callBatchAiWithDivideAndConquer(
            (string) $assignment->title,
            (string) ($assignment->description ?? ''),
            (string) ($assignment->model_answer ?? ''),
            $payloadItems,
            $maxPoints
        );

        foreach ($validSubmissions as $id => $submission) {
            if (!isset($aiResults[$id])) {
                $stats['failed']++;
                continue;
            }

            $score = max(0.0, min((float) $aiResults[$id]['score'], $maxPoints));
            $feedback = trim((string) ($aiResults[$id]['feedback'] ?? ''));

            $submission->update([
                'score' => round($score, 2),
                'ai_feedback' => $feedback !== '' ? $feedback : 'تم تقييم الواجب بواسطة الذكاء الاصطناعي.',
                'status' => 'graded',
                'graded_at' => now(),
            ]);
            $stats['graded']++;
        }

        return $stats;
    }

    /**
     * Divide & Conquer batch caller: if a chunk fails or returns truncated/incomplete JSON,
     * split it in half and retry down to single items so partial progress is never lost.
     *
     * @param array<int, array{id: int, answer: string}> $items
     * @return array<int, array{score: float, feedback: string}>
     */
    protected function callBatchAiWithDivideAndConquer(
        string $title,
        string $description,
        string $modelAnswer,
        array $items,
        float $maxPoints
    ): array {
        if (empty($items)) {
            return [];
        }

        $mapped = $this->callBatchAi($title, $description, $modelAnswer, $items, $maxPoints);

        // Identify items missing from AI response
        $missing = array_values(array_filter(
            $items,
            fn (array $item) => !isset($mapped[(int) $item['id']])
        ));

        if (empty($missing) || count($items) <= 1) {
            return $mapped;
        }

        // Split missing items in half and retry (prevents JSON truncation from killing the whole batch)
        $half = max(1, (int) ceil(count($missing) / 2));
        foreach (array_chunk($missing, $half) as $subChunk) {
            $subMapped = $this->callBatchAiWithDivideAndConquer($title, $description, $modelAnswer, $subChunk, $maxPoints);
            foreach ($subMapped as $id => $res) {
                $mapped[$id] = $res;
            }
        }

        return $mapped;
    }

    /**
     * Send up to BATCH_SIZE anonymized student answers in one API call.
     *
     * @param array<int, array{id: int, answer: string}> $items
     * @return array<int, array{score: float, feedback: string}>
     */
    protected function callBatchAi(
        string $title,
        string $description,
        string $modelAnswer,
        array $items,
        float $maxPoints
    ): array {
        $apiKey  = config('services.ai.api_key') ?: env('GROQ_API_KEY', env('AI_API_KEY'));
        $baseUrl = config('services.ai.base_url') ?: env('AI_BASE_URL', 'https://api.groq.com/openai/v1');
        $model   = config('services.ai.model') ?: env('AI_MODEL', 'qwen/qwen3.8-27b');

        if (empty($apiKey)) {
            Log::warning('Batch assignment AI grading skipped: missing AI API key.');
            return [];
        }

        $allowedIds = array_fill_keys(array_column($items, 'id'), true);

        $systemPrompt = <<<PROMPT
أنت مصحح تعليمي وتربوي خبير في تصحيح الواجبات المدرسية والجامعية.
سيصلك واجب واحد مع إجابة نموذجية وقائمة بإجابات عدة طلاب (كل طالب ممثل برقم id فقط بدون اسم).
قيّم كل إجابة بشكل مستقل تماماً عن باقي الطلاب مقارنة بالإجابة النموذجية والدرجة القصوى ({$maxPoints}).

قواعد إلزامية:
1. ركّز على صحة المفاهيم والخطوات العلمية ولا تشترط التطابق الحرفي.
2. اقبل الأسلوب الخاص أو العامية ما دامت الفكرة صحيحة.
3. امنح درجات جزئية عادلة.
4. اكتب تعليقاً عربياً مختصراً جداً (سطر إلى سطرين فقط) لكل طالب يوضح نقاط القوة وما ينقصه.
5. لا تخترع أي id غير موجود في القائمة المرسلة، وأعد نتيجة لكل id مرسل.

صيغة الإخراج الإلزامية (JSON فقط بدون أي نص خارجي):
{
  "results": [
    {"id": 123, "score": 8.5, "feedback": "ملاحظاتك المختصرة باللغة العربية"}
  ]
}
PROMPT;

        $userPayload = [
            'assignment_title'       => $title,
            'assignment_description' => mb_substr($description, 0, 1500),
            'model_answer'           => mb_substr($modelAnswer, 0, 4000),
            'max_points'             => $maxPoints,
            'submissions'            => $items,
        ];

        try {
            $response = Http::withToken($apiKey)
                ->timeout(90)
                ->post(rtrim($baseUrl, '/') . '/chat/completions', [
                    'model' => $model,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => json_encode($userPayload, JSON_UNESCAPED_UNICODE)],
                    ],
                    'temperature' => 0.1,
                    'max_tokens' => 2048,
                    'response_format' => ['type' => 'json_object'],
                ]);

            if (!$response->successful()) {
                Log::warning('Batch assignment AI grading HTTP error: ' . $response->status());
                return [];
            }

            $rawText = (string) ($response->json('choices.0.message.content') ?? '');
            if (preg_match('/```(?:json)?\s*(\{.*?\})\s*```/s', $rawText, $matches)) {
                $rawText = $matches[1];
            } elseif (preg_match('/(\{.*\})/s', $rawText, $matches)) {
                $rawText = $matches[1];
            }

            $parsed = json_decode($rawText, true);
            $rows = $parsed['results'] ?? (is_array($parsed) ? $parsed : []);
            if (!is_array($rows)) {
                return [];
            }

            $mapped = [];
            foreach ($rows as $row) {
                if (!is_array($row) || !isset($row['id'], $row['score']) || !is_numeric($row['score'])) {
                    continue;
                }
                $id = (int) $row['id'];
                // Strict whitelist: ignore hallucinated or out-of-batch IDs
                if (!isset($allowedIds[$id])) {
                    continue;
                }
                $mapped[$id] = [
                    'score' => (float) $row['score'],
                    'feedback' => trim((string) ($row['feedback'] ?? '')),
                ];
            }

            return $mapped;
        } catch (\Throwable $e) {
            Log::warning('Batch assignment AI grading failed: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Honest result for images, scanned PDFs, and legacy binary .doc files.
     *
     * @return array{score: null, feedback: string, graded: false}
     */
    protected function manualReviewResult(string $fileType): array
    {
        $reason = in_array($fileType, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)
            ? 'تم استلام صورة الحل بنجاح، وبانتظار المراجعة والتصحيح اليدوي من المعلم (التصحيح الذكي يدعم ملفات Word .docx وملفات PDF النصية فقط).'
            : 'تم استلام الملف بنجاح، لكن تعذر استخراج نص قابل للتصحيح التلقائي (ملف PDF مصوّر أو صيغة غير نصية). بانتظار المراجعة اليدوية من المعلم.';

        return [
            'score' => null,
            'feedback' => $reason,
            'graded' => false,
        ];
    }

    /**
     * Grade extracted text against assignment model answer using Qwen AI.
     */
    public function gradeAssignmentText(
        string $title,
        string $description,
        string $modelAnswer,
        string $studentText,
        float $maxPoints
    ): array {
        $apiKey  = config('services.ai.api_key') ?: env('GROQ_API_KEY', env('AI_API_KEY'));
        $baseUrl = config('services.ai.base_url') ?: env('AI_BASE_URL', 'https://api.groq.com/openai/v1');
        $model   = config('services.ai.model') ?: env('AI_MODEL', 'qwen/qwen3.8-27b');

        $systemPrompt = <<<PROMPT
أنت مصحح تعليمي وتربوي خبير ومحترف في تصحيح الواجبات والتكليفات المدرسية والجامعية.
مهمتك تقييم حل الطالب للواجب مقارنة بالإجابة النموذجية ومعايير المعلم والدرجة القصوى.

قواعد التقييم الإلزامية:
1. تقييم المضمون والفهم: ركز على صحة المفاهيم والخطوات العلمية والحلول، ولا تشترط التطابق الحرفي مع الإجابة النموذجية.
2. قبول اللهجات والأسلوب التعبيري: قبول الأسلوب الخاص أو العامية إذا كانت الفكرة والمعلومة صحيحة.
3. التقدير العادل: امنح درجات جزئية مناسبة إذا كانت بعض الأسئلة أو الأجزاء محلولة بشكل سليم وأجزاء أخرى ناقصة.
4. التغذية الراجعة (Feedback): اكتب تعليقاً توضيحياً مشجعاً ومختصراً باللغة العربية يشرح نقاط القوة وما ينقص الطالب لتحسين أدائه.

صيغة الإخراج الإلزامية:
أجب حصراً بكائن JSON صالح بالشكل التالي فقط:
{
  "score": 8.5,
  "feedback": "ملاحظاتك التقييمية باللغة العربية"
}
PROMPT;

        $userPayload = [
            'assignment_title'       => $title,
            'assignment_description' => $description,
            'model_answer'           => $modelAnswer,
            'student_submission'     => mb_substr($studentText, 0, 4000), // Limit tokens
            'max_points'             => $maxPoints,
        ];

        if (!empty($apiKey)) {
            try {
                $response = Http::withToken($apiKey)
                    ->timeout(45)
                    ->post(rtrim($baseUrl, '/') . '/chat/completions', [
                        'model' => $model,
                        'messages' => [
                            ['role' => 'system', 'content' => $systemPrompt],
                            ['role' => 'user', 'content' => json_encode($userPayload, JSON_UNESCAPED_UNICODE)],
                        ],
                        'temperature' => 0.1,
                        'response_format' => ['type' => 'json_object'],
                    ]);

                if ($response->successful()) {
                    $data = $response->json();
                    $rawText = $data['choices'][0]['message']['content'] ?? '';

                    if (preg_match('/```(?:json)?\s*(\{.*?\})\s*```/s', $rawText, $matches)) {
                        $rawText = $matches[1];
                    } elseif (preg_match('/(\{.*\})/s', $rawText, $matches)) {
                        $rawText = $matches[1];
                    }

                    $parsed = json_decode($rawText, true);
                    if (is_array($parsed) && isset($parsed['score'])) {
                        $score = (float) $parsed['score'];
                        $score = max(0.0, min($score, $maxPoints));
                        $feedback = trim($parsed['feedback'] ?? '');

                        return [
                            'score'    => round($score, 2),
                            'feedback' => $feedback ?: 'تم تقييم الواجب بواسطة الذكاء الاصطناعي.',
                        ];
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Assignment AI grading failed: ' . $e->getMessage());
            }
        }

        // Fallback to local heuristic evaluator if AI is unavailable
        $fallback = $this->llmService->gradeWithFreeSemanticEngine(
            $title . ' ' . $description,
            $modelAnswer,
            $studentText,
            $maxPoints
        );

        return [
            'score'    => $fallback['score'],
            'feedback' => $fallback['feedback'],
        ];
    }

    /**
     * Extract plain text from supported text-based document formats.
     */
    public function extractTextFromFile(string $filePath, string $fileType): string
    {
        if (!file_exists($filePath)) {
            return '';
        }

        switch (strtolower($fileType)) {
            case 'docx':
                return $this->extractTextFromDocx($filePath);

            case 'pdf':
                return $this->extractTextFromPdf($filePath);

            case 'txt':
                return $this->extractTextFromTxt($filePath);

            default:
                return '';
        }
    }

    /**
     * Extract text natively from .docx files without external dependencies.
     */
    protected function extractTextFromDocx(string $filePath): string
    {
        $text = '';
        $zip = new ZipArchive();

        if ($zip->open($filePath) === true) {
            $xmlIndex = $zip->locateName('word/document.xml');
            if ($xmlIndex !== false) {
                $xmlData = $zip->getFromIndex($xmlIndex);
                if ($xmlData) {
                    // Replace paragraph endings with spaces
                    $cleanXml = str_replace(['</w:p>', '</w:r>', '<w:tab/>'], [' ', ' ', ' '], $xmlData);
                    $text = strip_tags($cleanXml);
                    $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
                    $text = preg_replace('/\s+/', ' ', $text);
                }
            }
            $zip->close();
        }

        return trim($text);
    }

    /**
     * Extract text natively from text-based .pdf files (supports FlateDecode streams with bomb caps).
     */
    protected function extractTextFromPdf(string $filePath): string
    {
        $size = @filesize($filePath);
        if (!$size || $size > self::MAX_PDF_BYTES) {
            return '';
        }

        $content = @file_get_contents($filePath);
        if (!$content) {
            return '';
        }

        $chunks = [];
        // 1) Inspect compressed/raw PDF streams safely (capped count & inflated size)
        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $content, $streamMatches)) {
            $streams = array_slice($streamMatches[1], 0, self::MAX_PDF_STREAMS);
            foreach ($streams as $rawStream) {
                $decoded = $rawStream;
                $inflated = @gzuncompress($rawStream, self::MAX_STREAM_INFLATED_BYTES);
                if ($inflated === false) {
                    $inflated = @gzinflate($rawStream, self::MAX_STREAM_INFLATED_BYTES);
                }
                if (is_string($inflated) && $inflated !== '') {
                    $decoded = $inflated;
                }
                $extracted = $this->extractPdfTextOperators($decoded);
                if ($extracted !== '') {
                    $chunks[] = $extracted;
                }
            }
        }

        // 2) Fallback: scan top-level uncompressed text blocks if streams yielded nothing
        if (empty($chunks)) {
            $fallback = $this->extractPdfTextOperators($content);
            if ($fallback !== '') {
                $chunks[] = $fallback;
            }
        }

        $text = trim(preg_replace('/\s+/u', ' ', implode(' ', $chunks)) ?? '');
        // Discard binary noise: require at least a few readable letters/digits
        return preg_match('/[\p{L}\p{N}]{2,}/u', $text) ? $text : '';
    }

    /**
     * Extract literal strings from PDF BT...ET blocks (Tj and TJ operators).
     */
    protected function extractPdfTextOperators(string $data): string
    {
        if (!str_contains($data, 'BT') || !str_contains($data, 'ET')) {
            return '';
        }

        $parts = [];
        if (preg_match_all('/BT[\s\S]*?ET/m', $data, $blocks)) {
            foreach ($blocks[0] as $block) {
                if (preg_match_all('/\(([^()\\\\]*(?:\\\\.[^()\\\\]*)*)\)\s*Tj/s', $block, $tj)) {
                    foreach ($tj[1] as $s) {
                        $parts[] = $this->decodePdfString($s);
                    }
                }
                if (preg_match_all('/\[(.*?)\]\s*TJ/s', $block, $tjArr)) {
                    foreach ($tjArr[1] as $arrContent) {
                        if (preg_match_all('/\(([^()\\\\]*(?:\\\\.[^()\\\\]*)*)\)/s', $arrContent, $inner)) {
                            foreach ($inner[1] as $s) {
                                $parts[] = $this->decodePdfString($s);
                            }
                        }
                    }
                }
            }
        }

        return trim(implode(' ', array_filter($parts, fn ($s) => $s !== '')));
    }

    /**
     * Decode escaped PDF literal string (handles UTF-16BE BOM when present).
     */
    protected function decodePdfString(string $raw): string
    {
        $unescaped = stripcslashes($raw);
        if (str_starts_with($unescaped, "\xFE\xFF")) {
            $converted = @mb_convert_encoding(substr($unescaped, 2), 'UTF-8', 'UTF-16BE');
            return is_string($converted) ? trim($converted) : '';
        }

        return trim(preg_replace('/[^\P{C}\n\r\t]/u', '', $unescaped) ?? '');
    }

    /**
     * Extract text from plain text or doc string extraction.
     */
    protected function extractTextFromTxt(string $filePath): string
    {
        $content = @file_get_contents($filePath);
        if (!$content) {
            return '';
        }

        // Filter out non-printable binary characters
        $printable = preg_replace('/[^\P{C}\n\r\t]/u', '', $content);
        return trim(preg_replace('/\s+/', ' ', $printable));
    }
}
