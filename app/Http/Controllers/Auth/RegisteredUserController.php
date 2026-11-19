<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Redirect to landing page — teachers must subscribe to a plan first.
     * Free registration is not allowed.
     */
    public function create(): RedirectResponse
    {
        return redirect()->route('landing', ['#plans'])
            ->with('error', app()->getLocale() === 'ar'
                ? 'لازم تشترك في خطة الأول عشان تقدر تعمل حساب. اختار الخطة المناسبة من تحت.'
                : 'You must subscribe to a plan first to create an account. Choose a plan below.'
            );
    }

    /**
     * Handle an incoming registration request.
     * Block direct registration — must go through checkout.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        return redirect()->route('landing', ['#plans'])
            ->with('error', app()->getLocale() === 'ar'
                ? 'التسجيل المباشر غير متاح. من فضلك اشترك في خطة أولاً.'
                : 'Direct registration is not available. Please subscribe to a plan first.'
            );
    }
}
