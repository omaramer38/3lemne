<?php

namespace App\Jobs;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizResponse;
use App\Services\LlmGradingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class GradeQuizBatchEssayQuestionsJob implements ShouldQueue
{
    use Queueable;

    public int $quizId;
    public bool $forceRegrade;

    /**
     * Create a new job instance.
     *
     * @param int $quizId
     * @param bool $forceRegrade If true, regrades even already graded responses unless manually graded
     */
    public function __construct(int $quizId, bool $forceRegrade = false)
    {
        $this->quizId = $quizId;
        $this->forceRegrade = $forceRegrade;
    }

    /**
     * Execute the batch grading job across all students for the quiz.
     */
    public function handle(LlmGradingService $gradingService): void
    {
        try {
            $quiz = Quiz::with(['questions' => fn ($q) => $q->where('type', 'essay')])->find($this->quizId);
            if (!$quiz || $quiz->questions->isEmpty()) {
                return;
            }

            $affectedAttemptIds = [];

            foreach ($quiz->questions as $question) {
                $query = QuizResponse::where('quiz_question_id', $question->id)
                    ->where('is_manually_graded', false);

                if (!$this->forceRegrade) {
                    $query->whereNull('score');
                }

                $responses = $query->get();
                if ($responses->isEmpty()) {
                    continue;
                }

                $submissions = [];
                foreach ($responses as $resp) {
                    $submissions[] = [
                        'response_id'    => $resp->id,
                        'student_answer' => (string) ($resp->text_response ?? ''),
                    ];
                    $affectedAttemptIds[$resp->quiz_attempt_id] = true;
                }

                $grades = $gradingService->gradeBatch(
                    $question->question_text,
                    (string) ($question->model_answer ?? ''),
                    (float) $question->points,
                    $submissions
                );

                $gradesById = collect($grades)->keyBy('response_id');

                foreach ($responses as $resp) {
                    if ($gradesById->has($resp->id)) {
                        $grade = $gradesById->get($resp->id);
                        $resp->update([
                            'score'       => $grade['score'],
                            'ai_feedback' => $grade['feedback'],
                            'graded_at'   => now(),
                        ]);
                    }
                }
            }

            // Recalculate totals for all affected attempts
            foreach (array_keys($affectedAttemptIds) as $attemptId) {
                $attempt = QuizAttempt::find($attemptId);
                if ($attempt) {
                    $attempt->recalculateAndSave();
                    $attempt->update(['essay_grading_status' => 'completed']);
                }
            }

            Log::info("Batch AI grading completed for Quiz #{$this->quizId} with " . count($affectedAttemptIds) . " attempts.");

        } catch (\Throwable $e) {
            Log::error("Failed batch grading for Quiz #{$this->quizId}: " . $e->getMessage(), [
                'exception' => $e,
            ]);
        }
    }
}
