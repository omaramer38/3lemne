<?php

namespace App\Services;

/**
 * Zero-cost, deterministic pure-PHP grader for structured assignment answer keys.
 * Supports numeric lists (1, 2, 3), letters (a, b, c), and value+unit tokens (34n, 53s, 54ms).
 */
class StructuredAnswerGrader
{
    private const ARABIC_DIGITS = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    private const LATIN_DIGITS  = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

    /**
     * Parse newline-separated answer lines into a clean indexed array.
     *
     * @return array<int, string>
     */
    public static function parseLines(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $result = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                continue;
            }
            $result[] = $trimmed;
        }

        return $result;
    }

    /**
     * Normalize a single answer token for forgiving exact matching:
     * - Arabic/Persian digits -> Latin digits
     * - Strip optional leading item numbering like "1)" or "2." or "3-"
     * - Lowercase + strip all spaces so "34 N" == "34n" == "34N"
     */
    public static function normalize(string $value): string
    {
        $converted = str_replace(self::ARABIC_DIGITS, self::LATIN_DIGITS, trim($value));
        $converted = preg_replace('/^\d+\s*[\)\.\-:]\s*/u', '', $converted) ?? $converted;
        $converted = mb_strtolower($converted, 'UTF-8');

        return preg_replace('/\s+/u', '', $converted) ?? $converted;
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
            $isCorrect = $submittedRaw !== '' && self::normalize($submittedRaw) === self::normalize($expectedRaw);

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
