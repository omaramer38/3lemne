<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StudentAuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.student-login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'phone'    => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $normalizedPhone = $this->normalizePhone($validated['phone']);
        $throttleKey = $this->throttleKey($normalizedPhone, $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withErrors([
                    'phone' => app()->getLocale() === 'ar'
                        ? "محاولات كثيرة متتالية. حاول مرة أخرى بعد {$seconds} ثانية."
                        : __('Too many login attempts. Please try again in :seconds seconds.', ['seconds' => $seconds]),
                ])
                ->onlyInput('phone');
        }

        if ($normalizedPhone === '') {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withErrors([
                    'phone' => __('رقم التليفون أو كلمة السر غلط.'),
                ])
                ->onlyInput('phone');
        }

        $student = Student::where('phone', $normalizedPhone)->first();

        if (! $student || ! $student->password || ! Hash::check($validated['password'], $student->password)) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withErrors([
                    'phone' => __('رقم التليفون أو كلمة السر غلط.'),
                ])
                ->onlyInput('phone');
        }

        // Prevent dual-guard session overlap if a teacher/admin tests student login in the same browser
        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
        }

        Auth::guard('student')->login($student, $request->boolean('remember'));

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        return redirect()->intended(route('student.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('student')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('student.login');
    }

    protected function normalizePhone(mixed $rawPhone): string
    {
        if (! is_string($rawPhone)) {
            return '';
        }

        $digits = strtr(trim($rawPhone), [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);

        $cleaned = preg_replace('/[\s\-\(\)\.]+/', '', $digits) ?? '';

        if (str_starts_with($cleaned, '+20')) {
            $cleaned = '0' . substr($cleaned, 3);
        } elseif (str_starts_with($cleaned, '0020')) {
            $cleaned = '0' . substr($cleaned, 4);
        }

        return $cleaned;
    }

    protected function throttleKey(string $normalizedPhone, ?string $ip): string
    {
        return Str::transliterate(Str::lower($normalizedPhone) . '|' . ($ip ?? 'unknown'));
    }
}
