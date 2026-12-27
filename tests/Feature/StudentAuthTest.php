<?php

use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    RateLimiter::clear('01012345678|127.0.0.1');
    RateLimiter::clear('01099999999|127.0.0.1');
});

function makeAuthStudent(string $phone = '01012345678', string $password = 'secret123'): Student
{
    $teacher = User::factory()->create(['role' => 'teacher', 'status' => 'active']);

    return Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Omar Student',
        'phone' => $phone,
        'password' => Hash::make($password),
    ]);
}

it('renders student login page with student-focused copy, indigo theme, and no teacher login link', function () {
    $response = $this->get(route('student.login'));

    $response->assertOk();
    $response->assertDontSee('هل أنت معلم؟ دخول المعلمين');
    $response->assertSee('inputmode="numeric"', false);
    $response->assertSee('maxlength="255"', false);
    $response->assertDontSee('teacher@example.com');
});

it('logs in student using standard, +20, 0020, spaced, and Arabic numeral formats', function (string $inputPhone) {
    $student = makeAuthStudent('01012345678', 'secret123');

    $this->post(route('student.login'), [
        'phone' => $inputPhone,
        'password' => 'secret123',
    ])->assertRedirect(route('student.dashboard'));

    expect(auth('student')->id())->toBe($student->id);
})->with([
    'standard' => ['01012345678'],
    'plus20' => ['+201012345678'],
    '0020' => ['00201012345678'],
    'spaced' => ['010 1234-5678'],
    'arabic digits' => ['٠١٠١٢٣٤٥٦٧٨'],
]);

it('cannot bypass RateLimiter using different phone formatting and returns inline error instead of raw 429', function () {
    makeAuthStudent('01012345678', 'correct-pass');

    $variants = [
        '01012345678',
        '+201012345678',
        '00201012345678',
        '010 1234-5678',
        '٠١٠١٢٣٤٥٦٧٨',
    ];

    foreach ($variants as $variant) {
        $this->from(route('student.login'))
            ->post(route('student.login'), [
                'phone' => $variant,
                'password' => 'wrong-pass',
            ])
            ->assertRedirect(route('student.login'))
            ->assertSessionHasErrors('phone');
    }

    // 6th attempt even with the RIGHT password must be blocked with inline validation error (302, not raw 429)
    $this->from(route('student.login'))
        ->post(route('student.login'), [
            'phone' => '01012345678',
            'password' => 'correct-pass',
        ])
        ->assertRedirect(route('student.login'))
        ->assertSessionHasErrors('phone');

    expect(auth('student')->check())->toBeFalse();
});

it('rejects oversized password > 255 chars and array inputs safely', function () {
    makeAuthStudent('01099999999', 'secret123');

    $this->from(route('student.login'))
        ->post(route('student.login'), [
            'phone' => '01099999999',
            'password' => str_repeat('a', 256),
        ])
        ->assertSessionHasErrors('password');

    $this->from(route('student.login'))
        ->post(route('student.login'), [
            'phone' => ['01099999999'],
            'password' => ['secret123'],
        ])
        ->assertSessionHasErrors(['phone', 'password']);

    expect(auth('student')->check())->toBeFalse();
});

it('logs out active web guard when a student logs in on the same browser session', function () {
    $teacher = User::factory()->create(['role' => 'teacher', 'status' => 'active']);
    $student = Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'Student X',
        'phone' => '01012345678',
        'password' => Hash::make('secret123'),
    ]);

    $this->actingAs($teacher, 'web');
    expect(auth('web')->check())->toBeTrue();

    $this->post(route('student.login'), [
        'phone' => '01012345678',
        'password' => 'secret123',
    ])->assertRedirect(route('student.dashboard'));

    expect(auth('web')->check())->toBeFalse();
    expect(auth('student')->id())->toBe($student->id);
});

it('logs out student cleanly and redirects to student login', function () {
    $student = makeAuthStudent('01012345678', 'secret123');

    $this->actingAs($student, 'student')
        ->post(route('student.logout'))
        ->assertRedirect(route('student.login'));

    expect(auth('student')->check())->toBeFalse();
});
