<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LlmGradingService
{
    /**
     * Grade a student's essay answer against the teacher's model answer.
     *
     * @param string $questionText
     * @param string $modelAnswer
     * @param string $studentAnswer
     * @param float  $maxPoints
     * @return array ['score' => float, 'feedback' => string]
     */
    public function grade(string $questionText, string $modelAnswer, string $studentAnswer, float $maxPoints): array
    {
        $studentAnswer = trim($studentAnswer);
        $modelAnswer   = trim($modelAnswer);

        // If student submitted empty response
        if (empty($studentAnswer)) {
            return [
                'score'    => 0.0,
                'feedback' => __('لم يتم تقديم إجابة على هذا السؤال.'),
            ];
        }

        $batch = $this->gradeBatch($questionText, $modelAnswer, $maxPoints, [
            ['response_id' => 1, 'student_answer' => $studentAnswer]
        ]);

        $first = reset($batch);
        if ($first && isset($first['score'])) {
            return [
                'score'    => $first['score'],
                'feedback' => $first['feedback'],
            ];
        }

        return $this->gradeWithFreeSemanticEngine($questionText, $modelAnswer, $studentAnswer, $maxPoints);
    }

    /**
     * Grade a batch of students' answers against a single question and model answer using Qwen AI.
     * Automatically chunks submissions in groups of up to 25 to preserve tokens and prevent truncation.
     *
     * @param string $questionText
     * @param string $modelAnswer
     * @param float  $maxPoints
     * @param array  $submissions Array of ['response_id' => int|string, 'student_answer' => string]
     * @return array Array of ['response_id' => int|string, 'score' => float, 'feedback' => string]
     */
    public function gradeBatch(string $questionText, string $modelAnswer, float $maxPoints, array $submissions): array
    {
        if (empty($submissions)) {
            return [];
        }

        $results = [];
        $toEvaluate = [];

        foreach ($submissions as $sub) {
            $id = $sub['response_id'] ?? null;
            $ans = trim((string) ($sub['student_answer'] ?? ''));

            if (empty($ans)) {
                $results[$id] = [
                    'response_id' => $id,
                    'score'       => 0.0,
                    'feedback'    => __('لم يتم تقديم إجابة على هذا السؤال.'),
                ];
            } else {
                $toEvaluate[] = [
                    'response_id'    => $id,
                    'student_answer' => $ans,
                ];
            }
        }

        if (!empty($toEvaluate)) {
            $apiKey  = config('services.ai.api_key') ?: env('GROQ_API_KEY', env('AI_API_KEY'));
            $baseUrl = config('services.ai.base_url') ?: env('AI_BASE_URL', 'https://api.groq.com/openai/v1');
            $model   = config('services.ai.model') ?: env('AI_MODEL', 'qwen/qwen3.8-27b');

            if (!empty($apiKey)) {
                // Chunk into sets of 25 to guarantee response fits within model output limits
                $chunks = array_chunk($toEvaluate, 25);
                foreach ($chunks as $chunk) {
                    $aiMap = $this->evaluateBatchWithQwen($baseUrl, $apiKey, $model, $questionText, $modelAnswer, $maxPoints, $chunk);
                    if ($aiMap !== null) {
                        foreach ($aiMap as $id => $grade) {
                            $results[$id] = $grade;
                        }
                    }
                }
            }

            // Fallback for any submission that failed AI evaluation
            foreach ($toEvaluate as $sub) {
                $id = $sub['response_id'];
                if (!isset($results[$id])) {
                    $fallback = $this->gradeWithFreeSemanticEngine($questionText, $modelAnswer, $sub['student_answer'], $maxPoints);
                    $results[$id] = [
                        'response_id' => $id,
                        'score'       => $fallback['score'],
                        'feedback'    => $fallback['feedback'],
                    ];
                }
            }
        }

        // Return sorted in original submission order
        $ordered = [];
        foreach ($submissions as $sub) {
            $id = $sub['response_id'] ?? null;
            if (isset($results[$id])) {
                $ordered[] = $results[$id];
            }
        }

        return $ordered;
    }

    /**
     * Send batch request to Qwen LLM using OpenAI-compatible Chat Completions API.
     */
    private function evaluateBatchWithQwen(
        string $baseUrl,
        string $apiKey,
        string $model,
        string $questionText,
        string $modelAnswer,
        float $maxPoints,
        array $submissions
    ): ?array {
        $systemPrompt = <<<PROMPT
أنت مصحح تعليمي وتربوي خبير ومحترف في تصحيح إجابات الطلاب على الأسئلة المقالية والعلمية.
مهمتك تقييم قائمة إجابات طلاب على سؤال معين بناءً على الإجابة النموذجية والدرجة القصوى المتاحة.

قواعد التقييم الإلزامية:
1. المعنى والمفهوم العلمي أولاً: لا تشترط التطابق الحرفي مع الإجابة النموذجية. ركز على صحة المفهوم والفكرة العلمية الجوهرية.
2. قبول العامية والأسلوب التعبيري الخاص: إذا أجاب الطالب بالعامية الدارجة (مثل المصرية: "بتتوزع الأول قبل ما تزدوج"، "عشان يقل التنافر"، "بترتبط بالمتفاعلات") وكانت الفكرة العلمية صحيحة، امنحه الدرجة كاملة (100%) فوراً دون أي خصم.
3. المسائل والحسابات الرياضية والكيميائية: إذا وصل الطالب للناتج الصحيح باستخدام قانون أو علاقة سليمة (مثل: pH = -log(0.01) = 2)، امنحه الدرجة كاملة فوراً دون اشتراط نصوص لفظية مكررة.
4. التقدير الجزئي العادل: امنح درجات جزئية عادلة ومناسبة إذا ذكر الطالب بعض العناصر الأساسية وأغفل أخرى.
5. الإجابة الخاطئة: إذا كانت الإجابة خاطئة علمياً أو بعيدة عن المطلوب، امنحه 0.
6. التغذية الراجعة (Feedback): تعليق موجز ودقيق ومشجع باللغة العربية يشرح سبب الدرجة بلباقة ووضوح.

صيغة الإخراج الإلزامية:
أجب حصراً بكائن JSON يحتوي على مصفوفة باسم "evaluations" بالشكل التالي فقط بدون أي نصوص خارجية:
{
  "evaluations": [
    {
      "response_id": 101,
      "score": 1.0,
      "feedback": "ملاحظتك التقييمية المختصرة باللغة العربية"
    }
  ]
}
PROMPT;

        $userPayload = [
            'question'     => $questionText,
            'model_answer' => $modelAnswer,
            'max_points'   => $maxPoints,
            'submissions'  => $submissions,
        ];

        $url = rtrim($baseUrl, '/') . '/chat/completions';

        try {
            $response = Http::withToken($apiKey)
                ->timeout(45)
                ->post($url, [
                    'model' => $model,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => json_encode($userPayload, JSON_UNESCAPED_UNICODE)],
                    ],
                    'temperature' => 0.1,
                    'response_format' => ['type' => 'json_object'],
                ]);

            if (!$response->successful()) {
                Log::warning('Qwen AI grading request failed: ' . $response->body());
                return null;
            }

            $data = $response->json();
            $rawText = $data['choices'][0]['message']['content'] ?? '';

            if (preg_match('/```(?:json)?\s*(\{.*?\})\s*```/s', $rawText, $matches)) {
                $rawText = $matches[1];
            } elseif (preg_match('/(\{.*\})/s', $rawText, $matches)) {
                $rawText = $matches[1];
            }

            $parsed = json_decode($rawText, true);
            $evaluations = $parsed['evaluations'] ?? (isset($parsed[0]) ? $parsed : null);

            if (!$evaluations && isset($parsed['response_id'])) {
                $evaluations = [$parsed];
            }

            if (!is_array($evaluations)) {
                return null;
            }

            $resultMap = [];
            foreach ($evaluations as $item) {
                if (!isset($item['response_id'])) {
                    continue;
                }
                $id = $item['response_id'];
                $score = (float) ($item['score'] ?? 0.0);
                $score = max(0.0, min($score, $maxPoints));
                $feedback = trim($item['feedback'] ?? '');

                $resultMap[$id] = [
                    'response_id' => $id,
                    'score'       => round($score, 2),
                    'feedback'    => $feedback ?: 'تم التقييم بواسطة الذكاء الاصطناعي.',
                ];
            }

            return $resultMap;
        } catch (\Throwable $e) {
            Log::warning('Qwen AI grading exception: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Built-in 100% Free Semantic & Keyword NLP Evaluator.
     * Evaluates concept coverage, key term match, and semantic density without external cost.
     */
    public function gradeWithFreeSemanticEngine(string $questionText, string $modelAnswer, string $studentAnswer, float $maxPoints): array
    {
        $normModel = $this->normalizeText($modelAnswer);
        $normStudent = $this->normalizeText($studentAnswer);

        // Exact normalized match
        if ($normModel === $normStudent) {
            return [
                'score'    => $maxPoints,
                'feedback' => 'إجابة نموذجية ممتازة ومطابقة للمطلوب تماماً.',
            ];
        }

        // Extract key terms (excluding common stopwords)
        $modelWords = $this->extractKeywords($normModel);
        $studentWords = $this->extractKeywords($normStudent);

        if (empty($modelWords)) {
            return [
                'score'    => $maxPoints,
                'feedback' => 'تم تقييم الإجابة وقبولها.',
            ];
        }

        // Extract question keywords to filter out question framing/context words repeated in model answer
        $normQuestion = $this->normalizeText($questionText);
        $questionWords = $this->extractKeywords($normQuestion);
        $questionStems = array_map(fn($w) => $this->stemArabic($w), $questionWords);

        // Substantive model words: core answer concepts excluding words already provided in the question
        $substantiveModelWords = [];
        foreach ($modelWords as $w) {
            $st = $this->stemArabic($w);
            $inQuestion = false;
            foreach ($questionStems as $qst) {
                if ($st === $qst || 
                    (mb_strlen($st) >= 3 && mb_strpos($qst, $st) !== false) || 
                    (mb_strlen($qst) >= 3 && mb_strpos($st, $qst) !== false)) {
                    $inQuestion = true;
                    break;
                }
            }
            if (!$inQuestion) {
                $substantiveModelWords[] = $w;
            }
        }

        // Calculate match ratio on substantive keywords, falling back to general model words
        if (!empty($substantiveModelWords)) {
            $substantiveRatio = $this->matchKeywords($substantiveModelWords, $studentWords);
            $generalRatio = $this->matchKeywords($modelWords, $studentWords);
            $matchRatio = max($substantiveRatio, $generalRatio);
        } else {
            $matchRatio = $this->matchKeywords($modelWords, $studentWords);
        }

        // String similarity metric (similar_text)
        similar_text($normModel, $normStudent, $similarityPercent);
        $simRatio = $similarityPercent / 100.0;

        // Effective coverage: do not let concise phrasing penalize correct answers
        if ($matchRatio >= 0.70) {
            $coverage = max($matchRatio, ($matchRatio * 0.85) + ($simRatio * 0.15));
        } else {
            $coverage = ($matchRatio * 0.80) + ($simRatio * 0.20);
        }
        $coverage = max(0.0, min(1.0, $coverage));

        // Fair educational grading: student who hits key concepts gets full score without needing verbatim words
        if ($matchRatio >= 0.75 || $coverage >= 0.60) {
            $score = $maxPoints;
            $feedback = 'إجابة ممتازة، شملت جميع الأفكار والمفاهيم الرئيسية المطلوبة.';
        } elseif ($coverage >= 0.45 || $matchRatio >= 0.50) {
            $score = round($maxPoints * 0.85, 1);
            $feedback = 'إجابة جيدة جداً، تضمنت معظم النقاط والمفاهيم الأساسية.';
        } elseif ($coverage >= 0.30 || $matchRatio >= 0.30) {
            $score = round($maxPoints * 0.60, 1);
            $feedback = 'إجابة مقبولة جزئياً، ذُكرت بعض المفاهيم ولكن الإجابة تحتاج إلى مزيد من التفصيل.';
        } elseif ($coverage >= 0.18 || $matchRatio >= 0.18) {
            $score = round($maxPoints * 0.30, 1);
            $feedback = 'إجابة ضعيفة، احتوت على القليل من العناصر المطلوبة في الإجابة النموذجية.';
        } else {
            $score = 0.0;
            $feedback = 'الإجابة غير صحيحة أو بعيدة عن المطلوب في السؤال.';
        }

        return [
            'score'    => min($score, $maxPoints),
            'feedback' => $feedback,
        ];
    }

    /**
     * Compute semantic match ratio between model keywords and student keywords with Arabic stemming.
     */
    private function matchKeywords(array $modelWords, array $studentWords): float
    {
        if (empty($modelWords)) {
            return 1.0;
        }

        $matchedCount = 0;
        foreach ($modelWords as $mWord) {
            $mStem = $this->stemArabic($mWord);
            foreach ($studentWords as $sWord) {
                $sStem = $this->stemArabic($sWord);
                if ($mWord === $sWord || $mStem === $sStem || 
                    (mb_strlen($mStem) >= 3 && mb_strpos($sStem, $mStem) !== false) || 
                    (mb_strlen($sStem) >= 3 && mb_strpos($mStem, $sStem) !== false)) {
                    $matchedCount++;
                    break;
                }
            }
        }

        return $matchedCount / count($modelWords);
    }

    /**
     * Light Arabic stemmer removing common prefixes and suffixes.
     */
    private function stemArabic(string $word): string
    {
        // Strip common prefixes: ال, و, ف, ب, ل, ك
        if (str_starts_with($word, 'ال') && mb_strlen($word) > 3) {
            $word = mb_substr($word, 2);
        }
        if ((str_starts_with($word, 'و') || str_starts_with($word, 'ف') || str_starts_with($word, 'ب') || str_starts_with($word, 'ل')) && mb_strlen($word) > 3) {
            $word = mb_substr($word, 1);
        }
        if (str_starts_with($word, 'ال') && mb_strlen($word) > 3) {
            $word = mb_substr($word, 2);
        }

        // Strip common suffixes
        $suffixes = ['هما', 'كما', 'هم', 'هن', 'كم', 'نا', 'ها', 'ان', 'ين', 'ون', 'ات', 'يه', 'ة', 'ه', 'ي'];
        foreach ($suffixes as $suf) {
            if (str_ends_with($word, $suf) && (mb_strlen($word) - mb_strlen($suf)) >= 3) {
                $word = mb_substr($word, 0, mb_strlen($word) - mb_strlen($suf));
                break;
            }
        }

        return $word;
    }

    /**
     * Normalize Arabic & English text for semantic comparison.
     */
    private function normalizeText(string $text): string
    {
        $text = mb_strtolower(trim($text));

        // Remove Arabic diacritics (Tashkeel)
        $tashkeel = ['ِ', 'ُ', 'ٓ', 'ٰ', 'ْ', 'ٌ', 'ٍ', 'ً', 'ّ', 'َ'];
        $text = str_replace($tashkeel, '', $text);

        // Normalize Arabic letters
        $text = str_replace(['أ', 'إ', 'آ', 'ٱ'], 'ا', $text);
        $text = str_replace('ة', 'ه', $text);
        $text = str_replace('ى', 'ي', $text);
        $text = str_replace(['ؤ', 'ئ'], 'ء', $text);

        // Remove punctuation and extra whitespaces
        $text = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text);
        $text = preg_replace('/\s+/', ' ', $text);

        return trim($text);
    }

    /**
     * Extract meaningful keywords from normalized text.
     */
    private function extractKeywords(string $normalizedText): array
    {
        $words = explode(' ', $normalizedText);
        $stopwords = [
            'في', 'من', 'على', 'عن', 'إلى', 'مع', 'هذا', 'هذه', 'ذلك', 'تلك', 'ان', 'أن', 'هو', 'هي',
            'هم', 'هن', 'كان', 'كانت', 'يكون', 'التي', 'الذي', 'الذين', 'ما', 'ماذا', 'كيف', 'لماذا',
            'هل', 'لا', 'لم', 'لن', 'قد', 'ثم', 'او', 'أو', 'ام', 'أم', 'بل', 'لكن', 'كل', 'بعض',
            'the', 'is', 'at', 'which', 'on', 'and', 'a', 'an', 'in', 'to', 'for', 'of', 'or', 'by'
        ];

        $keywords = [];
        foreach ($words as $w) {
            $w = trim($w);
            if (mb_strlen($w) >= 2 && !in_array($w, $stopwords, true)) {
                $keywords[] = $w;
            }
        }

        return array_values(array_unique($keywords));
    }
}
