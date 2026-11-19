<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\Student;
use App\Models\User;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'student_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignId('student_id')
                    ->nullable()
                    ->after('student_phone')
                    ->constrained('students')
                    ->nullOnDelete();
            });
        }

        // Backfill a User account for EVERY existing student who doesn't have one
        $students = Student::whereNull('deleted_at')->get();

        foreach ($students as $student) {
            if (empty($student->phone)) {
                continue;
            }

            // Check if user already exists with this phone or student_id
            $user = User::where('student_id', $student->id)
                ->orWhere(function ($q) use ($student) {
                    $q->where('role', 'student')
                      ->where('student_phone', $student->phone);
                })
                ->first();

            if ($user) {
                $user->update([
                    'student_id'    => $student->id,
                    'student_phone' => $student->phone,
                    'name'          => $student->full_name,
                    'password'      => Hash::make('123456'), // Ensure password is 123456
                ]);
            } else {
                // Ensure email is unique
                $email = 'student_' . $student->id . '@3lemne.local';
                $counter = 1;
                while (User::where('email', $email)->exists()) {
                    $email = 'student_' . $student->id . '_' . $counter . '@3lemne.local';
                    $counter++;
                }

                User::create([
                    'name'              => $student->full_name,
                    'email'             => $email,
                    'student_phone'     => $student->phone,
                    'student_id'        => $student->id,
                    'password'          => Hash::make('123456'),
                    'role'              => 'student',
                    'email_verified_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'student_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropForeign(['student_id']);
                $table->dropColumn('student_id');
            });
        }
    }
};
