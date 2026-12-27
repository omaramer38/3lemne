<?php

use App\Models\Material;
use App\Models\Playlist;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;

test('student can verify playlist access using phone number and open playlist videos', function () {
    $teacher = User::factory()->create([
        'role' => 'teacher',
    ]);

    $subject = Subject::create([
        'user_id' => $teacher->id,
        'name' => 'Physics',
    ]);

    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Playlist Student',
        'phone' => '01000000011',
    ]);

    $subject->students()->attach($student->id);

    $playlist = Playlist::create([
        'subject_id' => $subject->id,
        'name' => 'Unit One Playlist',
        'description' => 'Core lessons',
        'access_scope' => 'all',
        'requires_payment' => true,
        'is_active' => true,
    ]);

    $playlist->students()->attach($student->id, ['has_paid' => true]);

    $material = Material::create([
        'subject_id' => $subject->id,
        'playlist_id' => $playlist->id,
        'name' => 'Kinematics Intro',
        'file_path' => 'abc123',
        'file_type' => 'youtube_video',
        'public_token' => 'video-token-123',
        'is_active' => true,
    ]);

    $this->post(route('student.playlists.verify', $playlist), [
        'phone' => $student->phone,
    ])->assertRedirect(route('student.playlists.show', $playlist));

    $this->get(route('student.playlists.show', $playlist))
        ->assertOk()
        ->assertSee('Unit One Playlist')
        ->assertSee('Kinematics Intro');

    $this->get(route('student.materials.watch', $material))
        ->assertOk()
        ->assertSee('Kinematics Intro');
});

test('student cannot access paid playlist by phone without recorded payment', function () {
    $teacher = User::factory()->create([
        'role' => 'teacher',
    ]);

    $subject = Subject::create([
        'user_id' => $teacher->id,
        'name' => 'Chemistry',
    ]);

    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Unpaid Student',
        'phone' => '01000000012',
    ]);

    $subject->students()->attach($student->id);

    $playlist = Playlist::create([
        'subject_id' => $subject->id,
        'name' => 'Locked Playlist',
        'access_scope' => 'all',
        'requires_payment' => true,
        'is_active' => true,
    ]);

    $this->from(route('student.playlists.show', $playlist))
        ->post(route('student.playlists.verify', $playlist), [
            'phone' => $student->phone,
        ])
        ->assertRedirect(route('student.playlists.show', $playlist))
        ->assertSessionHasErrors('phone');
});

test('watch page scopes playlist students to current student only, uses Video Portal label, and links back to subject when ungrouped', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'Biology']);
    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Active Student',
        'phone' => '01000000021',
    ]);
    $classmate = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Hidden Classmate',
        'phone' => '01000000022',
    ]);

    $subject->students()->attach([$student->id, $classmate->id]);

    $playlist = Playlist::create([
        'subject_id' => $subject->id,
        'name' => 'Unit Two',
        'access_scope' => 'all',
        'requires_payment' => true,
        'is_active' => true,
    ]);
    $playlist->students()->attach([
        $student->id => ['has_paid' => true],
        $classmate->id => ['has_paid' => true],
    ]);

    $playlistVideo = Material::create([
        'subject_id' => $subject->id,
        'playlist_id' => $playlist->id,
        'name' => 'Cell Division',
        'file_path' => 'abc_123-XYZ',
        'file_type' => 'youtube_video',
        'public_token' => 'video-token-456',
        'is_active' => true,
    ]);

    $res = $this->actingAs($student, 'student')
        ->get(route('student.materials.watch', $playlistVideo));

    $res->assertOk();
    $res->assertDontSee('Quiz Portal');
    $res->assertDontSee('بوابة الاختبار');
    $res->assertDontSee('Hidden Classmate');
    expect($res->viewData('material')->playlist->students->pluck('id')->all())->toBe([$student->id]);

    // General video without playlist: back link must point to subject page (not "#")
    \App\Models\StudentPayment::create([
        'student_id' => $student->id,
        'subject_id' => $subject->id,
        'amount' => 100,
        'method' => 'cash',
        'type' => 'monthly',
        'paid_at' => now(),
    ]);

    $generalVideo = Material::create([
        'subject_id' => $subject->id,
        'playlist_id' => null,
        'name' => 'General Lesson',
        'file_path' => 'xyz987',
        'file_type' => 'youtube_video',
        'public_token' => 'video-token-789',
        'is_active' => true,
    ]);

    $generalRes = $this->actingAs($student, 'student')
        ->get(route('student.materials.watch', $generalVideo));

    $generalRes->assertOk();
    $generalRes->assertSee(route('student.subjects.show', $subject), false);
    $generalRes->assertDontSee('href="#"', false);
    $generalRes->assertDontSee('Biology • </p>', false);
});
