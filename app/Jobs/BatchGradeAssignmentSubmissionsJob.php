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

    public static function statusKey(int $assignmentId): string
    {
        return "assignment_batch_status:{$assignmentId}";
    }

    public function handle(AssignmentAiGradingService $gradingService): void
    {
        // Dual-env lock key (works cleanly on database/file cache on Hostinger and Redis on VPS)
        $lockKey = "assignment_batch_grading_lock:{$this->assignmentId}";
        if (!Cache::add($lockKey, true, 300)) {
            Log::info("Batch AI grading already running for assignment #{$this->assignmentId}; skipping duplicate job.");
            return;
        }

        $statusKey = self::statusKey($this->assignmentId);

        try {
            $assignment = Assignment::find($this->assignmentId);
            if (!$assignment) {
                return;
            }

            $baseQuery = $assignment->submissions()
                ->where('status', 'submitted')
                ->where('is_manually_graded', false)
                ->where('is_file_deleted', false)
                ->whereNotNull('file_path');

            $totalPending = (clone $baseQuery)->count();
            $totals = [
                'graded' => 0,
                'manual_review' => 0,
                'skipped' => 0,
                'failed' => 0,
            ];
            $processed = 0;

            Cache::put($statusKey, [
                'state' => 'running',
                'total' => $totalPending,
                'processed' => 0,
                'graded' => 0,
                'manual_review' => 0,
                'failed' => 0,
                'updated_at' => now()->toIso8601String(),
            ], 3600);

            $batchSize = max(1, min((int) config('services.ai.batch_size', AssignmentAiGradingService::BATCH_SIZE), 20));

            $baseQuery->orderBy('id')
                ->chunkById($batchSize, function ($chunk) use ($gradingService, $assignment, &$totals, &$processed, $totalPending, $statusKey) {
                    $result = $gradingService->gradeBatch($assignment, $chunk);
                    foreach ($totals as $key => $val) {
                        $totals[$key] = $val + ($result[$key] ?? 0);
                    }
                    $processed += $chunk->count();

                    Cache::put($statusKey, [
                        'state' => 'running',
                        'total' => $totalPending,
                        'processed' => $processed,
                        'graded' => $totals['graded'],
                        'manual_review' => $totals['manual_review'],
                        'failed' => $totals['failed'],
                        'updated_at' => now()->toIso8601String(),
                    ], 3600);
                });

            Cache::put($statusKey, [
                'state' => 'completed',
                'total' => $totalPending,
                'processed' => $processed,
                'graded' => $totals['graded'],
                'manual_review' => $totals['manual_review'],
                'failed' => $totals['failed'],
                'updated_at' => now()->toIso8601String(),
            ], 3600);

            Log::info("Batch AI grading completed for assignment #{$this->assignmentId}", $totals);
        } catch (\Throwable $e) {
            Cache::put($statusKey, [
                'state' => 'failed',
                'total' => 0,
                'processed' => 0,
                'graded' => 0,
                'manual_review' => 0,
                'failed' => 0,
                'message' => 'تعذر إكمال التصحيح الجماعي، يرجى المحاولة مرة أخرى.',
                'updated_at' => now()->toIso8601String(),
            ], 3600);

            Log::error("Batch AI grading failed for assignment #{$this->assignmentId}: " . $e->getMessage(), [
                'exception' => $e,
            ]);
            throw $e;
        } finally {
            Cache::forget($lockKey);
        }
    }
}
