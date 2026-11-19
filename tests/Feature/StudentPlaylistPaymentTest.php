<?php

use App\Models\Playlist;
use App\Models\PlaylistPayment;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;

test('teacher can record a course payment for an eligible student', function () {
    $teacher = User::factory()->create([
        'role' => 'teacher',
    ]);

    $subject = Subject::create([
        'user_id' => $teacher->id,
        'name' => 'Physics',
    ]);

    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Course Student',
        'phone' => '01000000003',
    ]);

    $subject->students()->attach($student->id);

    $playlist = Playlist::create([
        'subject_id' => $subject->id,
        'name' => 'Kinematics',
        'price' => 150,
        'access_scope' => 'all',
        'requires_payment' => true,
        'is_active' => true,
    ]);

    $response = $this
        ->actingAs($teacher)
        ->post(route('subject.students.playlist-payments.store', [$subject, $student]), [
            'playlist_id' => $playlist->id,
            'playlist_amount' => 100,
            'playlist_method' => 'cash',
            'playlist_paid_at' => '2026-05-10',
            'playlist_notes' => 'Discounted course access',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('subject.students.show', [$subject, $student]));

    $payment = PlaylistPayment::first();

    expect($payment)->not->toBeNull();
    expect($payment->amount)->toBe(100);
    expect($payment->playlist_id)->toBe($playlist->id);
    expect($payment->notes)->toBe('Discounted course access');

    $pivot = $playlist->students()->whereKey($student->id)->first();

    expect($pivot)->not->toBeNull();
    expect((bool) $pivot->pivot->has_paid)->toBeTrue();
});

test('teacher cannot record a course payment for a playlist outside the student scope', function () {
    $teacher = User::factory()->create([
        'role' => 'teacher',
    ]);

    $subject = Subject::create([
        'user_id' => $teacher->id,
        'name' => 'Chemistry',
    ]);

    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Not Assigned',
        'phone' => '01000000004',
    ]);

    $otherStudent = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Assigned Student',
        'phone' => '01000000005',
    ]);

    $subject->students()->attach([$student->id, $otherStudent->id]);

    $playlist = Playlist::create([
        'subject_id' => $subject->id,
        'name' => 'Organic Chemistry',
        'price' => 150,
        'access_scope' => 'students',
        'requires_payment' => true,
        'is_active' => true,
    ]);

    $playlist->students()->attach($otherStudent->id, ['has_paid' => false]);

    $response = $this
        ->actingAs($teacher)
        ->from(route('subject.students.show', [$subject, $student]))
        ->post(route('subject.students.playlist-payments.store', [$subject, $student]), [
            'playlist_id' => $playlist->id,
            'playlist_amount' => 150,
            'playlist_method' => 'cash',
            'playlist_paid_at' => '2026-05-11',
        ]);

    $response
        ->assertRedirect(route('subject.students.show', [$subject, $student]))
        ->assertSessionHasErrors('playlist_id');

    expect(PlaylistPayment::count())->toBe(0);
});
