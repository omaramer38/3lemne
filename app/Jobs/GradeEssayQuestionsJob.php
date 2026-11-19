<?php

namespace App\Jobs;

use App\Models\QuizAttempt;
use App\Services\LlmGradingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class GradeEssayQuestionsJob implements ShouldQueue
{
    use Queueable;

    /**
     * @var QuizAttempt
     */
    public $attempt;

    /**
     * Create a new job instance.
     */
    public function __construct(QuizAttempt $attempt)
    {
        $this->attempt = $attempt;
    }

    /**
     * Execute the job.
     */
    public function handle(LlmGradingService $gradingService): void
    {
        try {
            $responses = $this->attempt->responses()
                ->whereHas('question', fn ($q) => $q->where('type', 'essay'))
                ->with('question')
                ->get();

            if ($responses->isEmpty()) {
                $this->attempt->update(['essay_grading_status' => 'completed']);
                return;
            }

            // Group responses by question to send prompt once per question
            $byQuestion = $responses->groupBy('quiz_question_id');

            foreach ($byQuestion as $questionId => $questionResponses) {
                $question = $questionResponses->first()->question;

                $submissions = [];
                foreach ($questionResponses as $response) {
                    // If teacher already manually graded it, do not overwrite
                    if ($response->is_manually_graded) {
                        continue;
                    }

                    $submissions[] = [
                        'response_id'    => $response->id,
                        'student_answer' => (string) ($response->text_response ?? ''),
                    ];
                }

                if (empty($submissions)) {
                    continue;
                }

                $grades = $gradingService->gradeBatch(
                    $question->question_text,
                    (string) ($question->model_answer ?? ''),
                    (float) $question->points,
                    $submissions
                );

                $gradesById = collect($grades)->keyBy('response_id');

                foreach ($questionResponses as $response) {
                    if ($gradesById->has($response->id)) {
                        $grade = $gradesById->get($response->id);
                        $response->update([
                            'score'       => $grade['score'],
                            'ai_feedback' => $grade['feedback'],
                            'graded_at'   => now(),
                        ]);
                    }
                }
            }

            // Recalculate and update the overall score for the attempt
            $this->attempt->recalculateAndSave();
            $this->attempt->update(['essay_grading_status' => 'completed']);

        } catch (\Throwable $e) {
            Log::error("Failed to grade essay questions for attempt #{$this->attempt->id}: " . $e->getMessage(), [
                'exception' => $e,
            ]);
        }
    }
}
