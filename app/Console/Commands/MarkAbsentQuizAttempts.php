<?php

namespace App\Console\Commands;

use App\Models\Quiz;
use Illuminate\Console\Command;

class MarkAbsentQuizAttempts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'quizzes:mark-absent';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create zero-score attempts for enrolled students who missed ended quizzes';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $createdAttempts = 0;

        Quiz::query()
            ->where('is_active', true)
            ->where('end_time', '<', now())
            ->with(['subject.students', 'groups'])
            ->chunkById(50, function ($quizzes) use (&$createdAttempts) {
                foreach ($quizzes as $quiz) {
                    $existingStudentIds = $quiz->attempts()->pluck('student_id')->all();

                    $eligibleStudents = $quiz->subject->students->filter(function ($student) use ($quiz) {
                        $enrolledAt = $student->pivot?->created_at;

                        if ($enrolledAt && $quiz->end_time->lt($enrolledAt)) {
                            return false;
                        }

                        return $quiz->appliesToStudent($student);
                    });

                    $missingStudentIds = $eligibleStudents
                        ->pluck('id')
                        ->diff($existingStudentIds);

                    foreach ($missingStudentIds as $studentId) {
                        $quiz->attempts()->create([
                            'student_id' => $studentId,
                            'user_id' => null,
                            'started_at' => $quiz->end_time,
                            'submitted_at' => $quiz->end_time,
                            'score' => 0,
                            'status' => 'absent',
                            'is_completed' => true,
                        ]);

                        $createdAttempts++;
                    }
                }
            });

        $this->info("Created {$createdAttempts} absent quiz attempts.");

        return self::SUCCESS;
    }
}
