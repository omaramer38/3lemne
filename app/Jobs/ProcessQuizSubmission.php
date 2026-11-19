<?php

namespace App\Jobs;

use App\Models\QuizAttempt;
use App\Models\QuizResponse;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class ProcessQuizSubmission implements ShouldQueue
{
    use Queueable;

    /**
     * @var QuizAttempt
     */
    protected $attempt;

    /**
     * @var array
     */
    protected $responses;

    /**
     * @var array
     */
    protected $textResponses;

    /**
     * Create a new job instance.
     */
    public function __construct(QuizAttempt $attempt, array $responses, array $textResponses = [])
    {
        $this->attempt = $attempt;
        $this->responses = $responses;
        $this->textResponses = $textResponses;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        DB::transaction(function () {
            // Delete old responses if any
            $this->attempt->responses()->delete();

            // Bulk insert all responses at once (1 query instead of N)
            $now = now();
            $rows = [];
            foreach ($this->responses as $questionId => $optionData) {
                if ($optionData) {
                    $optionIds = is_array($optionData) ? $optionData : [$optionData];
                    foreach ($optionIds as $optionId) {
                        if (is_numeric($optionId)) {
                            $rows[] = [
                                'quiz_attempt_id'  => $this->attempt->id,
                                'quiz_question_id' => $questionId,
                                'quiz_option_id'   => (int) $optionId,
                                'text_response'    => null,
                                'score'            => 0,
                                'created_at'       => $now,
                                'updated_at'       => $now,
                            ];
                        }
                    }
                }
            }

            foreach ($this->textResponses as $questionId => $text) {
                if ($text !== null && trim($text) !== '') {
                    $rows[] = [
                        'quiz_attempt_id'  => $this->attempt->id,
                        'quiz_question_id' => $questionId,
                        'quiz_option_id'   => null,
                        'text_response'    => trim($text),
                        'score'            => 0,
                        'created_at'       => $now,
                        'updated_at'       => $now,
                    ];
                }
            }

            if (!empty($rows)) {
                QuizResponse::insert($rows);
            }

            $hasEssay = $this->attempt->quiz->questions()->where('type', 'essay')->exists();
            $gradingStatus = $hasEssay ? 'pending' : 'not_needed';

            // Finalize attempt
            $this->attempt->update([
                'score'                => $this->attempt->calculateScore(),
                'is_completed'         => true,
                'submitted_at'         => $now,
                'status'               => 'submitted',
                'essay_grading_status' => $gradingStatus,
            ]);

            if ($hasEssay) {
                \App\Jobs\GradeEssayQuestionsJob::dispatch($this->attempt);
            }
        });
    }
}
