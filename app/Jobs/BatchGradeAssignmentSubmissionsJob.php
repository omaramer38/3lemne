<?php

namespace App\Jobs;

use App\Models\Assignment;
use App\Services\AssignmentAiGradingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class BatchGradeAssignmentSubmissionsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 180;

    public int $assignmentId;

    public function __construct(int $assignmentId)
    {
        $this->assignmentId = $assignmentId;
    }

    public function handle(AssignmentAiGradingService $gradingService): void
    {
        // Dual-env lock key (works cleanly on database/file cache on Hostinger and Redis on VPS)
        $lockKey = "assignment_batch_grading_lock:{$this->assignmentId}";
        if (!Cache::add($lockKey, true, 300)) {
            Log::info("Batch AI grading already running for assignment #{$this->assignmentId}; skipping duplicate job.");
            return;
        }

        try {
            $assignment = Assignment::find($this->assignmentId);
            if (!$assignment) {
                return;
            }

            $totals = [
                'graded' => 0,
                'manual_review' => 0,
                'skipped' => 0,
                'failed' => 0,
            ];

            $batchSize = max(1, min((int) config('services.ai.batch_size', AssignmentAiGradingService::BATCH_SIZE), 20));

            $assignment->submissions()
                ->where('status', 'submitted')
                ->where('is_manually_graded', false)
                ->where('is_file_deleted', false)
                ->whereNotNull('file_path')
                ->orderBy('id')
                ->chunkById($batchSize, function ($chunk) use ($gradingService, $assignment, &$totals) {
                    $result = $gradingService->gradeBatch($assignment, $chunk);
                    foreach ($totals as $key => $val) {
                        $totals[$key] = $val + ($result[$key] ?? 0);
                    }
                });

            Log::info("Batch AI grading completed for assignment #{$this->assignmentId}", $totals);
        } catch (\Throwable $e) {
            Log::error("Batch AI grading failed for assignment #{$this->assignmentId}: " . $e->getMessage(), [
                'exception' => $e,
            ]);
            throw $e;
        } finally {
            Cache::forget($lockKey);
        }
    }
}
