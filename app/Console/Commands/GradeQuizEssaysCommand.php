<?php

namespace App\Console\Commands;

use App\Jobs\GradeQuizBatchEssayQuestionsJob;
use App\Models\Quiz;
use App\Services\LlmGradingService;
use Illuminate\Console\Command;

class GradeQuizEssaysCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'quiz:grade-essays {quiz_id : ID of the quiz to grade} {--force : Force regrade already graded responses}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Grade all essay question responses for a quiz in batch using Qwen AI';

    /**
     * Execute the console command.
     */
    public function handle(LlmGradingService $gradingService): int
    {
        $quizId = (int) $this->argument('quiz_id');
        $force = (bool) $this->option('force');

        $quiz = Quiz::find($quizId);
        if (!$quiz) {
            $this->error("Quiz #{$quizId} not found.");
            return 1;
        }

        $this->info("Starting batch grading for Quiz #{$quizId}: '{$quiz->title}'...");

        $job = new GradeQuizBatchEssayQuestionsJob($quizId, $force);
        $job->handle($gradingService);

        $this->info("Batch grading completed successfully!");
        return 0;
    }
}
