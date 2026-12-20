<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StudentAuthController extends Controller
{
    // ------------------------------------------------------------------ show

    public function showLogin(): View
    {
        return view('auth.student-login');
    }

    // ------------------------------------------------------------------ login

    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'phone'    => ['required', 'string', 'max:30'],
            'password' => ['required', 'string'],
        ]);

        $this->ensureIsNotRateLimited($request);

        // Normalize phone number (handle Arabic numerals, spaces, and international prefixes)
        $easternDigits = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
        $westernDigits = ['0','1','2','3','4','5','6','7','8','9'];
        $normalizedPhone = str_replace($easternDigits, $westernDigits, trim($request->phone));
        $normalizedPhone = preg_replace('/[\s\-\(\)\.]+/', '', $normalizedPhone);

        if (str_starts_with($normalizedPhone, '+20')) {
            $normalizedPhone = '0' . substr($normalizedPhone, 3);
        } elseif (str_starts_with($normalizedPhone, '0020')) {
            $normalizedPhone = '0' . substr($normalizedPhone, 4);
        }

        $student = \App\Models\Student::where('phone', $normalizedPhone)->first();

        if (!$student || !$student->password || !\Illuminate\Support\Facades\Hash::check($request->password, $student->password)) {
            RateLimiter::hit($this->throttleKey($request), 60);

            return back()->withErrors([
                'phone' => __('رقم التليفون أو كلمة السر غلط.'),
            ])->onlyInput('phone');
        }

        Auth::guard('student')->login($student, $request->boolean('remember'));

        RateLimiter::clear($this->throttleKey($request));
        $request->session()->regenerate();

        return redirect()->intended(route('student.dashboard'));
    }

    // ----------------------------------------------------------------- logout

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('student')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('student.login');
    }

    // --------------------------------------------------------------- helpers

    protected function ensureIsNotRateLimited(Request $request): void
    {
        if (!RateLimiter::tooManyAttempts($this->throttleKey($request), 5)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey($request));

        abort(429, __('محاولات كتير أوي. حاول تاني بعد :seconds ثانية.', ['seconds' => $seconds]));
    }

    protected function throttleKey(Request $request): string
    {
        return Str::transliterate(Str::lower($request->input('phone')) . '|' . $request->ip());
    }
}
