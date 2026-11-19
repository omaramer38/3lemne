<?php

namespace App\Console\Commands;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RecalculateQuizScores extends Command
{
    protected $signature = 'quiz:recalculate-scores {--quiz= : Recalculate for a specific quiz ID} {--dry-run : Show what would change without saving}';
    protected $description = 'Recalculate all quiz attempt scores and fix quiz total_score values';

    public function handle(): int
    {
        $quizId = $this->option('quiz');
        $dryRun = $this->option('dry-run');

        if ($dryRun) {
            $this->info('🔍 DRY RUN MODE — no changes will be saved.');
        }

        // Step 1: Fix quiz total_score values (must equal sum of question points)
        $quizzesQuery = Quiz::withTrashed()->withCount('questions');
        if ($quizId) {
            $quizzesQuery->where('id', $quizId);
        }

        $quizzes = $quizzesQuery->get();
        $quizFixCount = 0;

        foreach ($quizzes as $quiz) {
            $correctTotal = (float) $quiz->questions()->sum('points');
            $currentTotal = (float) $quiz->total_score;

            if (abs($correctTotal - $currentTotal) > 0.001) {
                $this->warn("  Quiz #{$quiz->id} \"{$quiz->title}\": total_score {$currentTotal} → {$correctTotal}");
                if (!$dryRun) {
                    $quiz->update(['total_score' => $correctTotal]);
                }
                $quizFixCount++;
            }
        }

        $this->info("✅ Fixed {$quizFixCount} quiz total_score values.");

        // Step 2: Recalculate all attempt scores
        $attemptsQuery = QuizAttempt::where('is_completed', true);
        if ($quizId) {
            $attemptsQuery->where('quiz_id', $quizId);
        }

        $attempts = $attemptsQuery->get();
        $scoreFixCount = 0;

        foreach ($attempts as $attempt) {
            $newScore = $attempt->calculateScore();
            $oldScore = (float) $attempt->score;

            if (abs($newScore - $oldScore) > 0.001) {
                $this->warn("  Attempt #{$attempt->id} (Quiz #{$attempt->quiz_id}): score {$oldScore} → {$newScore}");
                if (!$dryRun) {
                    $attempt->update(['score' => $newScore]);
                }
                $scoreFixCount++;
            }
        }

        $this->info("✅ Fixed {$scoreFixCount} attempt scores out of {$attempts->count()} total.");

        if ($dryRun) {
            $this->info('💡 Run without --dry-run to apply changes.');
        }

        return self::SUCCESS;
    }
}
