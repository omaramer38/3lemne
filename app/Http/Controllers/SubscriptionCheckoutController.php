<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SubscriptionCheckoutController extends Controller
{
    public function show(Plan $plan): View|RedirectResponse
    {
        if ($plan->status !== 'active') {
            return redirect()->route('landing')->with('error', app()->getLocale() === 'ar'
                ? 'هذه الخطة غير متاحة حاليًا.'
                : 'This plan is currently unavailable.');
        }

        return view('subscriptions.checkout', [
            'plan' => $plan,
            'user' => Auth::user(),
            'instapayAddress' => Setting::get('instapay_address', ''),
            'vodafoneCashNumber' => Setting::get('vodafone_cash_number', ''),
            'supportWhatsapp' => Setting::get('support_whatsapp', '201067855817'),
            'supportPhone' => Setting::get('support_phone', '01067855817'),
        ]);
    }

    public function checkout(Request $request, Plan $plan): RedirectResponse
    {
        if ($plan->status !== 'active') {
            return redirect()->route('landing')->with('error', app()->getLocale() === 'ar'
                ? 'هذه الخطة غير متاحة حاليًا.'
                : 'This plan is currently unavailable.');
        }

        $validated = $this->validateCheckout($request);

        $receiptPath = $request->file('receipt')->store('payment-receipts', 'local');

        try {
            [, $subscription] = DB::transaction(function () use ($validated, $plan, $receiptPath) {
                $user = $this->resolveTeacherUser($validated);
                $coupon = $this->resolveCoupon($validated['coupon_code'] ?? null, $user);

                $pricing = $this->calculatePricing($plan, $coupon);

                $subscription = Subscription::create([
                    'user_id' => $user->id,
                    'plan_id' => $plan->id,
                    'coupon_id' => $coupon?->id,
                    'reference' => (string) Str::uuid(),
                    'started_at' => null,
                    'ended_at' => null,
                    'method' => $validated['payment_method'],
                    'gateway' => 'manual',
                    'status' => 'pending',
                    'original_amount' => $pricing['original_amount'],
                    'discount_amount' => $pricing['discount_amount'],
                    'amount' => $pricing['final_amount'],
                    'receipt_path' => $receiptPath,
                    'sender_reference' => $validated['sender_reference'] ?? null,
                ]);

                return [$user, $subscription];
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($receiptPath);
            throw $exception;
        }

        return redirect()->to(
            URL::temporarySignedRoute('checkout.result', now()->addHours(24), ['subscription' => $subscription->id])
        );
    }

    public function result(Request $request, Subscription $subscription): View
    {
        abort_unless(
            (Auth::check() && Auth::id() === $subscription->user_id) || $request->hasValidSignature(),
            403
        );

        $subscription->loadMissing('plan');

        return view('subscriptions.result', [
            'subscription' => $subscription,
            'supportWhatsapp' => Setting::get('support_whatsapp', '201067855817'),
            'supportPhone' => Setting::get('support_phone', '01067855817'),
        ]);
    }

    private function validateCheckout(Request $request): array
    {
        $rules = [
            'payment_method' => ['required', 'in:instapay,vodafone_cash'],
            'sender_reference' => ['nullable', 'string', 'max:120'],
            'receipt' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
        ];

        if (! Auth::check()) {
            $rules = array_merge([
                'name' => ['required', 'string', 'max:255'],
                'email' => [
                    'required',
                    'email',
                    'max:255',
                    function ($attribute, $value, $fail) {
                        $user = User::where('email', $value)->first();
                        if ($user && $user->status === 'active') {
                            $fail(__('This email is already registered and active. Please login.'));
                        }
                    },
                ],
                'phone' => [
                    'required',
                    'string',
                    'max:20',
                    function ($attribute, $value, $fail) {
                        $user = User::where('phone', $value)->first();
                        if ($user && $user->status === 'active') {
                            $fail(__('This phone number is already registered and active. Please login.'));
                        }
                    },
                ],
                'password' => ['required', 'confirmed', Password::defaults()],
            ], $rules);
        }

        return $request->validate($rules, [
            'payment_method.required' => app()->getLocale() === 'ar' ? 'يرجى اختيار طريقة التحويل.' : 'Please choose a transfer method.',
            'receipt.required' => app()->getLocale() === 'ar' ? 'يرجى رفع صورة وصل التحويل.' : 'Please upload the transfer receipt screenshot.',
            'receipt.image' => app()->getLocale() === 'ar' ? 'يجب أن يكون الملف صورة صالحة.' : 'The receipt must be a valid image file.',
            'receipt.max' => app()->getLocale() === 'ar' ? 'حجم الصورة يجب ألا يتجاوز 5 ميجابايت.' : 'The receipt image must not exceed 5 MB.',
        ]);
    }

    private function resolveTeacherUser(array $validated): User
    {
        if (Auth::check()) {
            $user = Auth::user();
            abort_unless($user->role === 'teacher', 403);

            return $user;
        }

        // Reuse an existing inactive account if the teacher retries checkout
        $user = User::where('email', $validated['email'])
            ->orWhere('phone', $validated['phone'])
            ->first();

        if ($user && $user->status === 'inactive') {
            $user->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'password' => Hash::make($validated['password']),
            ]);

            return $user;
        }

        return User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'role' => 'teacher',
            'status' => 'inactive',
            'locale' => app()->getLocale(),
            'theme' => 'light',
        ]);
    }

    private function resolveCoupon(?string $couponCode, User $user): ?Coupon
    {
        if (! $couponCode) {
            return null;
        }

        $normalizedCode = Str::upper(trim($couponCode));
        if ($normalizedCode === '') {
            return null;
        }

        $coupon = Coupon::query()
            ->where('code', $normalizedCode)
            ->lockForUpdate()
            ->first();

        if (! $coupon || ! $coupon->isActive()) {
            throw ValidationException::withMessages([
                'coupon_code' => app()->getLocale() === 'ar' ? 'الكوبون غير صالح أو منتهي الصلاحية.' : 'Invalid or expired coupon.',
            ]);
        }

        if ($coupon->hasBeenUsedByUser($user)) {
            throw ValidationException::withMessages([
                'coupon_code' => app()->getLocale() === 'ar' ? 'هذا الكوبون يمكن استخدامه مرة واحدة فقط لكل مدرس.' : 'This coupon can only be used once per teacher.',
            ]);
        }

        if ($coupon->hasPendingByUser($user)) {
            throw ValidationException::withMessages([
                'coupon_code' => app()->getLocale() === 'ar' ? 'لديك بالفعل طلب اشتراك قيد المراجعة يستخدم هذا الكوبون.' : 'You already have a pending subscription request using this coupon.',
            ]);
        }

        return $coupon;
    }

    private function calculatePricing(Plan $plan, ?Coupon $coupon): array
    {
        $basePrice = (int) $plan->price;
        $priceAfterPlanDiscount = $plan->final_price;

        $couponDiscount = $coupon
            ? (int) round($priceAfterPlanDiscount * (((float) $coupon->discount_percentage) / 100))
            : 0;

        return [
            'original_amount' => $basePrice,
            'discount_amount' => max(0, ($basePrice - $priceAfterPlanDiscount) + $couponDiscount),
            'final_amount' => max(0, $priceAfterPlanDiscount - $couponDiscount),
        ];
    }
}
