<?php

namespace App\Services;

/**
 * Zero-cost, deterministic pure-PHP grader for structured assignment answer keys.
 * Supports decimals (3.14), ranges/expressions (1-2), numeric lists (1, 2, 3), letters (a, b, c), and value+unit tokens (34N, 53s, 54ms).
 */
class StructuredAnswerGrader
{
    private const ARABIC_DIGITS = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    private const LATIN_DIGITS  = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

    /**
     * Parse newline-separated answer lines while PRESERVING leading and internal blank lines
     * so skipping question #1 or #2 never shifts subsequent answers.
     * Only trailing empty lines are trimmed.
     *
     * @return array<int, string>
     */
    public static function parseLines(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $lines = array_map('trim', $lines);

        // Trim only trailing empty lines so leading/internal positions stay aligned.
        while (! empty($lines) && end($lines) === '') {
            array_pop($lines);
        }

        return array_values($lines);
    }

    /**
     * Normalize a single answer token:
     * - Arabic/Persian digits -> Latin digits
     * - Strip optional leading item numbering ONLY when followed by whitespace (e.g. "1) 3.14", "2. 3.14", "3- a")
     *   NEVER corrupt decimals ("3.14") or expressions/ranges ("1-2")!
     * - Remove whitespace so "34 ms" == "34ms"
     * - Case-fold single-letter MCQ choices (a/A -> a), while preserving unit case (54ms != 54Ms).
     */
    public static function normalize(string $value): string
    {
        $converted = str_replace(self::ARABIC_DIGITS, self::LATIN_DIGITS, trim($value));
        // Only strip explicit item prefixes like "1) ", "2. ", "3: " — NEVER strip "-" so "1-2" and "1 - 2" stay intact!
        $converted = preg_replace('/^\d+\s*[\)\.\:]\s+/u', '', $converted) ?? $converted;
        $converted = preg_replace('/\s+/u', '', $converted) ?? $converted;

        if (preg_match('/^[a-zA-Z]$/', $converted) === 1) {
            return strtolower($converted);
        }

        return $converted;
    }

    /**
     * Grade student structured answers against teacher answer key.
     *
     * @return array{total: int, correct: int, score: float, details: array<int, array{index: int, expected: string, submitted: string, is_correct: bool}>}
     */
    public static function grade(?string $answerKeyRaw, ?string $studentAnswersRaw, float $totalPoints): array
    {
        $expectedLines = self::parseLines($answerKeyRaw);
        $submittedLines = self::parseLines($studentAnswersRaw);

        $total = count($expectedLines);
        if ($total === 0) {
            return [
                'total' => 0,
                'correct' => 0,
                'score' => 0.0,
                'details' => [],
            ];
        }

        $correct = 0;
        $details = [];

        foreach ($expectedLines as $idx => $expectedRaw) {
            $submittedRaw = $submittedLines[$idx] ?? '';
            $isCorrect = $expectedRaw !== ''
                && $submittedRaw !== ''
                && self::normalize($submittedRaw) === self::normalize($expectedRaw);

            if ($isCorrect) {
                $correct++;
            }

            $details[] = [
                'index' => $idx + 1,
                'expected' => $expectedRaw,
                'submitted' => $submittedRaw,
                'is_correct' => $isCorrect,
            ];
        }

        $score = $totalPoints > 0
            ? round(($correct / $total) * $totalPoints, 2)
            : 0.0;

        return [
            'total' => $total,
            'correct' => $correct,
            'score' => $score,
            'details' => $details,
        ];
    }
}
