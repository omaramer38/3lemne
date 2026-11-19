<?php

use App\Models\Student;
use App\Models\StudentPayment;
use App\Models\Subject;
use App\Models\User;
use App\Http\Controllers\StudentController;
use Illuminate\View\View;

test('teacher can store payment notes for a student', function () {
    $teacher = User::factory()->create([
        'role' => 'teacher',
    ]);

    $subject = Subject::create([
        'user_id' => $teacher->id,
        'name' => 'Math',
    ]);

    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Test Student',
        'phone' => '01000000001',
    ]);

    $subject->students()->attach($student->id);

    $response = $this
        ->actingAs($teacher)
        ->post(route('subject.students.payments.store', [$subject, $student]), [
            'amount' => 250,
            'method' => 'cash',
            'paid_at' => '2026-05-01',
            'notes' => 'Paid May tuition and workbook',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('subject.students.show', [$subject, $student]));

    $payment = StudentPayment::first();

    expect($payment)->not->toBeNull();
    expect($payment->notes)->toBe('Paid May tuition and workbook');
});

test('payment notes are visible in the student payment history', function () {
    $teacher = User::factory()->create([
        'role' => 'teacher',
    ]);

    $subject = Subject::create([
        'user_id' => $teacher->id,
        'name' => 'Science',
    ]);

    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Student With Note',
        'phone' => '01000000002',
    ]);

    $subject->students()->attach($student->id);

    $student->payments()->create([
        'subject_id' => $subject->id,
        'amount' => 300,
        'method' => 'cash',
        'paid_at' => '2026-05-02',
        'notes' => 'Paid May tuition and workbook',
    ]);

    $this->actingAs($teacher);

    $response = app(StudentController::class)->showForSubject($subject, $student);

    expect($response)->toBeInstanceOf(View::class);
    expect($response->getData()['payments']->first()->notes)->toBe('Paid May tuition and workbook');
});
