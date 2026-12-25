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

    public bool $force;

    /**
     * Create a new job instance.
     */
    public function __construct(AssignmentSubmission $submission, bool $force = false)
    {
        $this->submission = $submission;
        $this->force = $force;
    }

    /**
     * Execute the job.
     */
    public function handle(AssignmentAiGradingService $gradingService): void
    {
        try {
            // If already manually graded by teacher, do not overwrite unless explicitly forced
            if ($this->submission->is_manually_graded && !$this->force) {
                return;
            }

            $result = $gradingService->gradeSubmission($this->submission);

            if (!($result['graded'] ?? true) || $result['score'] === null) {
                $this->submission->update([
                    'score'       => null,
                    'ai_feedback' => $result['feedback'],
                    'status'      => 'submitted',
                ]);
                Log::info("Assignment submission #{$this->submission->id} queued for manual review (non-text or unreadable file).");
                return;
            }

            $payload = [
                'score'       => $result['score'],
                'ai_feedback' => $result['feedback'],
                'status'      => 'graded',
                'graded_at'   => now(),
            ];
            if ($this->force) {
                $payload['is_manually_graded'] = false;
            }

            $this->submission->update($payload);

            Log::info("AI graded assignment submission #{$this->submission->id} with score {$result['score']}.");

        } catch (\Throwable $e) {
            Log::error("Failed to grade assignment submission #{$this->submission->id}: " . $e->getMessage(), [
                'exception' => $e,
            ]);
        }
    }
}
