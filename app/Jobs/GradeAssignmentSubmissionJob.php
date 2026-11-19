<?php

namespace App\Jobs;

use App\Models\AssignmentSubmission;
use App\Services\AssignmentAiGradingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class GradeAssignmentSubmissionJob implements ShouldQueue
{
    use Queueable;

    public AssignmentSubmission $submission;

    /**
     * Create a new job instance.
     */
    public function __construct(AssignmentSubmission $submission)
    {
        $this->submission = $submission;
    }

    /**
     * Execute the job.
     */
    public function handle(AssignmentAiGradingService $gradingService): void
    {
        try {
            // If already manually graded by teacher, do not overwrite
            if ($this->submission->is_manually_graded) {
                return;
            }

            $result = $gradingService->gradeSubmission($this->submission);

            $this->submission->update([
                'score'       => $result['score'],
                'ai_feedback' => $result['feedback'],
                'status'      => 'graded',
                'graded_at'   => now(),
            ]);

            Log::info("AI graded assignment submission #{$this->submission->id} with score {$result['score']}.");

        } catch (\Throwable $e) {
            Log::error("Failed to grade assignment submission #{$this->submission->id}: " . $e->getMessage(), [
                'exception' => $e,
            ]);
        }
    }
}
