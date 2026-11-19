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
