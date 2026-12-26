<?php

use App\Models\Assignment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Student;
use App\Models\StudentPayment;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Cache::flush();
    Storage::fake('public');
});

function makeSubjectShowFixture(): array
{
    $teacher = User::factory()->create(['role' => 'teacher', 'status' => 'active']);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'احياء', 'description' => 'Bio']);
    $group = $subject->groups()->create(['name' => 'Group 1']);

    $paidStudent = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Paid Student',
        'phone' => '01011111111',
        'password' => Hash::make('secret123'),
    ]);
    $unpaidStudent = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Unpaid Student',
        'phone' => '01022222222',
        'password' => Hash::make('secret123'),
    ]);
    $outsider = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Outsider',
        'phone' => '01033333333',
        'password' => Hash::make('secret123'),
    ]);

    $subject->students()->attach([
        $paidStudent->id => ['group_id' => $group->id, 'student_name' => 'Paid Student'],
        $unpaidStudent->id => ['group_id' => $group->id, 'student_name' => 'Unpaid Student'],
    ]);

    StudentPayment::create([
        'student_id' => $paidStudent->id,
        'subject_id' => $subject->id,
        'amount' => 200,
        'method' => 'cash',
        'type' => 'monthly',
        'paid_at' => now(),
    ]);

    return [$teacher, $subject, $group, $paidStudent, $unpaidStudent, $outsider];
}

it('serves authorized student material download with nosniff and sanitized header, and blocks unpaid/outsider', function () {
    [$teacher, $subject, $group, $paidStudent, $unpaidStudent, $outsider] = makeSubjectShowFixture();

    $path = "subjects/{$subject->id}/lesson.pdf";
    Storage::disk('public')->put($path, '%PDF-1.4 content');

    $pdf = $subject->materials()->create([
        'name' => "Bad\r\n\"File/Name",
        'file_path' => $path,
        'file_size_bytes' => 16,
        'file_type' => 'pdf',
        'is_active' => true,
    ]);

    $video = $subject->materials()->create([
        'name' => 'Video Lesson',
        'file_path' => 'dQw4w9WgXcQ',
        'file_type' => 'youtube_video',
        'is_active' => true,
    ]);

    // Paid enrolled student succeeds with nosniff + forced attachment + sanitized filename
    $res = $this->actingAs($paidStudent, 'student')
        ->get(route('student.materials.download', $pdf));

    $res->assertOk();
    $res->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($res->headers->get('Content-Disposition'))->toContain('attachment; filename="BadFileName.pdf"');
    expect($res->headers->get('Content-Disposition'))->toContain("filename*=UTF-8''");

    // Video material returns 404
    $this->actingAs($paidStudent, 'student')
        ->get(route('student.materials.download', $video))
        ->assertNotFound();

    // Unpaid student gets 403 (closes paywall bypass!)
    $this->actingAs($unpaidStudent, 'student')
        ->get(route('student.materials.download', $pdf))
        ->assertForbidden();

    // Outsider gets 403
    $this->actingAs($outsider, 'student')
        ->get(route('student.materials.download', $pdf))
        ->assertForbidden();
});

it('renders Arabic localized subject page without asset(storage/), fixes absent/late states, and avoids N+1 on playlists', function () {
    [$teacher, $subject, $group, $paidStudent] = makeSubjectShowFixture();

    $playlist = $subject->playlists()->create([
        'name' => 'الوحدة الأولى',
        'price' => 0,
        'access_scope' => 'all',
        'requires_payment' => false,
        'is_active' => true,
    ]);

    $path = "subjects/{$subject->id}/sheet.pdf";
    Storage::disk('public')->put($path, '%PDF-1.4 sheet');

    for ($i = 1; $i <= 5; $i++) {
        $subject->materials()->create([
            'playlist_id' => $playlist->id,
            'name' => "ملزمة {$i}",
            'file_path' => $path,
            'file_size_bytes' => 14,
            'file_type' => 'pdf',
            'is_active' => true,
        ]);
    }

    // Absent quiz
    $quiz = Quiz::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'كويز الغياب',
        'start_time' => now()->subDays(2),
        'end_time' => now()->subDay(),
        'duration_minutes' => 15,
        'is_active' => true,
    ]);
    QuizAttempt::create([
        'quiz_id' => $quiz->id,
        'student_id' => $paidStudent->id,
        'score' => 0,
        'is_completed' => true,
        'status' => 'absent',
        'started_at' => now()->subDays(2),
        'submitted_at' => now()->subDays(2),
    ]);

    // Late assignment
    Assignment::create([
        'user_id' => $teacher->id,
        'subject_id' => $subject->id,
        'title' => 'واجب منتهي',
        'start_time' => now()->subDays(5),
        'due_time' => now()->subDay(),
        'total_points' => 10,
        'is_active' => true,
    ]);

    DB::enableQueryLog();
    $response = $this->actingAs($paidStudent, 'student')
        ->get(route('student.subjects.show', $subject));
    $queries = collect(DB::getQueryLog())->pluck('query');
    DB::disableQueryLog();

    $response->assertOk();
    $response->assertDontSee('storage/subjects/', false);
    $response->assertDontSee('PLAYLIST PROGRESS');
    $response->assertDontSee('Open this playlist from inside your account only');
    $response->assertDontSee('My Watch History');
    $response->assertSee('انتهى الموعد');
    $response->assertDontSee('سلّم الآن');
    $response->assertSee('غائب');

    // Zero N+1 queries on playlists table or student_subjects pivot across multiple quizzes/materials
    $playlistSelects = $queries->filter(fn (string $sql) => str_contains($sql, 'from "playlists"') || str_contains($sql, 'from `playlists`'))->count();
    expect($playlistSelects)->toBeLessThanOrEqual(2);

    $subjectSelects = $queries->filter(fn (string $sql) => str_contains($sql, 'from "subjects"') || str_contains($sql, 'from `subjects`'))->count();
    expect($subjectSelects)->toBeLessThanOrEqual(3);
});
