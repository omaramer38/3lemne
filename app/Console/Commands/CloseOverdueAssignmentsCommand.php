<?php

namespace App\Console\Commands;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CloseOverdueAssignmentsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'assignment:close-overdue';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Close overdue assignments and auto-assign 0 score to students who missed the deadline';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $now = now();
        $overdueAssignments = Assignment::with(['subject.students', 'groups.students'])
            ->where('due_time', '<=', $now)
            ->where('is_active', true)
            ->get();

        if ($overdueAssignments->isEmpty()) {
            $this->info("No overdue assignments to process.");
            return 0;
        }

        $totalClosed = 0;

        foreach ($overdueAssignments as $assignment) {
            // Determine eligible students (from targeted groups or all subject students)
            if ($assignment->groups->isNotEmpty()) {
                $eligibleStudents = $assignment->groups->flatMap->students->unique('id');
            } else {
                $eligibleStudents = $assignment->subject->students;
            }

            foreach ($eligibleStudents as $student) {
                $existing = AssignmentSubmission::where('assignment_id', $assignment->id)
                    ->where('student_id', $student->id)
                    ->first();

                if (!$existing) {
                    AssignmentSubmission::create([
                        'assignment_id' => $assignment->id,
                        'student_id'    => $student->id,
                        'status'        => 'missed',
                        'score'         => 0.00,
                        'ai_feedback'   => 'انتهى موعد تسليم الواجب ولم يتم تقديم حل في الوقت المحدد (تم تصفير الدرجة تلقائياً).',
                        'graded_at'     => $now,
                    ]);
                    $totalClosed++;
                }
            }
        }

        $this->info("Successfully processed overdue assignments. Auto-assigned 0 to {$totalClosed} missed submission(s).");
        Log::info("CloseOverdueAssignmentsCommand executed: auto-assigned 0 to {$totalClosed} student(s).");

        return 0;
    }
}
