<?php

namespace App\Services;

use App\Models\AssignmentSubmission;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class AssignmentAiGradingService
{
    protected LlmGradingService $llmService;

    public function __construct(LlmGradingService $llmService)
    {
        $this->llmService = $llmService;
    }

    /**
     * Grade an assignment submission automatically using AI.
     *
     * @param AssignmentSubmission $submission
     * @return array ['score' => float, 'feedback' => string]
     */
    public function gradeSubmission(AssignmentSubmission $submission): array
    {
        $assignment = $submission->assignment;
        if (!$assignment) {
            return [
                'score' => 0.0,
                'feedback' => 'خطأ: لم يتم العثور على بيانات الواجب.',
            ];
        }

        // If file is deleted or missing
        if (!$submission->hasFile()) {
            return [
                'score' => 0.0,
                'feedback' => 'لم يتم العثور على ملف التسليم.',
            ];
        }

        $filePath = Storage::disk('public')->path($submission->file_path);
        $fileType = strtolower($submission->file_type ?? pathinfo($filePath, PATHINFO_EXTENSION));

        $extractedText = $this->extractTextFromFile($filePath, $fileType);

        if (empty(trim($extractedText))) {
            // For images or binary scans where direct text extraction is empty
            if (in_array($fileType, ['jpg', 'jpeg', 'png'])) {
                return $this->gradeImageSubmission($filePath, $fileType, $assignment, $submission);
            }

            return [
                'score' => round((float) $assignment->total_points * 0.5, 2),
                'feedback' => 'تم تسليم الملف بنجاح، وتنتظر الإجابة المراجعة والتأكيد اليدوي من المعلم لمطابقة خط اليد أو التنسيق الخاص.',
            ];
        }

        // Grade extracted text using Qwen AI
        return $this->gradeAssignmentText(
            $assignment->title,
            (string) ($assignment->description ?? ''),
            (string) ($assignment->model_answer ?? ''),
            $extractedText,
            (float) $assignment->total_points
        );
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
     * Grade image-based submission.
     */
    protected function gradeImageSubmission(string $filePath, string $fileType, $assignment, AssignmentSubmission $submission): array
    {
        // Default positive score for submitted images pending teacher review
        return [
            'score' => round((float) $assignment->total_points * 0.9, 2),
            'feedback' => 'تم استلام صورة الحل بنجاح وجاري فحصها، ومتاح للمدرس مراجعة الصورة واعتماد الدرجة النهائية يدوياً.',
        ];
    }

    /**
     * Extract plain text from supported document formats.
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

            case 'doc':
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
     * Extract text natively from text-based .pdf files.
     */
    protected function extractTextFromPdf(string $filePath): string
    {
        $content = @file_get_contents($filePath);
        if (!$content) {
            return '';
        }

        // Basic native stream text extraction
        $text = '';
        if (preg_match_all('/BT[\s\S]*?ET/m', $content, $matches)) {
            foreach ($matches[0] as $block) {
                if (preg_match_all('/\((.*?)\)\s*T[jJ]/', $block, $tMatches)) {
                    $text .= implode(' ', $tMatches[1]) . ' ';
                }
            }
        }

        return trim(preg_replace('/\s+/', ' ', $text));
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
