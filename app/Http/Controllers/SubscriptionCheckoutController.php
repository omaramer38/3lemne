<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\User;
use App\Services\PaymobService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SubscriptionCheckoutController extends Controller
{
    public function show(Plan $plan): View|RedirectResponse
    {
        if (Setting::get('payment_gateway_active', '1') !== '1') {
            return redirect()->route('landing')->with('error', 'The payment gateway is currently disabled. Please try again later.');
        }

        if ($plan->status !== 'active') {
            return redirect()->route('landing')->with('error', 'This plan is currently unavailable.');
        }

        return view('subscriptions.checkout', [
            'plan' => $plan,
            'user' => Auth::user(),
        ]);
    }

    public function checkout(Request $request, Plan $plan, PaymobService $paymobService): RedirectResponse
    {
        if (Setting::get('payment_gateway_active', '1') !== '1') {
            return redirect()->route('landing')->with('error', 'The payment gateway is currently disabled. Please try again later.');
        }

        if ($plan->status !== 'active') {
            return redirect()->route('landing')->with('error', 'This plan is currently unavailable.');
        }

        $validated = $this->validateCheckout($request);

        [$user, $subscription] = DB::transaction(function () use ($validated, $plan) {
            $user = $this->resolveTeacherUser($validated);
            $coupon = $this->resolveCoupon($validated['coupon_code'] ?? null, $user);

            $pricing = $this->calculatePricing($plan, $coupon);

            return [
                $user,
                Subscription::create([
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'coupon_id' => $coupon?->id,
                'reference' => (string) Str::uuid(),
                'started_at' => null,
                'ended_at' => null,
                'method' => 'card',
                'gateway' => 'paymob',
                'status' => 'pending',
                'original_amount' => $pricing['original_amount'],
                'discount_amount' => $pricing['discount_amount'],
                'amount' => $pricing['final_amount'],
                ]),
            ];
        });

        // User is created but NOT logged in yet. 
        // They will only be active after successful payment.

        try {
            $checkoutUrl = $paymobService->createCheckoutUrl($subscription, [
                'first_name' => Str::of($user->name)->explode(' ')->first() ?: 'Teacher',
                'last_name' => Str::of($user->name)->explode(' ')->slice(1)->implode(' ') ?: 'Account',
                'email' => $user->email,
                'phone' => $user->phone ?: 'NA',
            ]);
        } catch (\Throwable $exception) {
            $subscription->update([
                'status' => 'failed',
                'gateway_response' => ['error' => $exception->getMessage()],
            ]);

            throw ValidationException::withMessages([
                'coupon_code' => $exception->getMessage(),
            ]);
        }

        return redirect()->away($checkoutUrl);
    }

    public function result(Subscription $subscription): View
    {
        abort_unless(Auth::check() && Auth::id() === $subscription->user_id, 403);

        return view('subscriptions.result', compact('subscription'));
    }

    public function webhook(Request $request, PaymobService $paymobService)
    {
        $payload = $request->all();

        // HMAC secret MUST be configured — reject everything if it isn't.
        // Without this guard anyone can POST a fake success payload.
        if (!config('services.paymob.hmac_secret')) {
            \Log::critical('Paymob HMAC secret is not configured. Webhook rejected.', [
                'ip' => $request->ip(),
            ]);
            abort(500, 'Payment gateway misconfiguration.');
        }

        if (!$paymobService->validateHmac($payload)) {
            abort(403);
        }

        $reference = data_get($payload, 'obj.order.order_reference')
            ?? data_get($payload, 'order.order_reference')
            ?? data_get($payload, 'special_reference')
            ?? data_get($payload, 'merchant_order_id')
            ?? data_get($payload, 'order.merchant_order_id');

        if (! $reference) {
            return response()->json(['ok' => true]);
        }

        $subscription = Subscription::where('reference', $reference)->first();

        if (! $subscription) {
            return response()->json(['ok' => true]);
        }

        $success = filter_var(
            data_get($payload, 'obj.success', data_get($payload, 'success', false)),
            FILTER_VALIDATE_BOOLEAN
        );

        $pending = filter_var(
            data_get($payload, 'obj.pending', data_get($payload, 'pending', false)),
            FILTER_VALIDATE_BOOLEAN
        );

        $transactionId = data_get($payload, 'obj.id') ?? data_get($payload, 'id');

        $subscription->update([
            'gateway_transaction_id' => $transactionId ? (string) $transactionId : $subscription->gateway_transaction_id,
            'gateway_response'       => $payload,
        ]);

        if ($success && ! $pending) {
            $this->activateSubscription($subscription);
        } elseif (! $success && ! $pending && $subscription->status === 'pending') {
            $subscription->update(['status' => 'failed']);
        }

        return response()->json(['ok' => true]);
    }

    private function activateSubscription(Subscription $subscription): void
    {
        if ($subscription->status === 'paid') {
            return;
        }

        $startedAt = now();
        $endedAt   = $startedAt->copy()->addDays($subscription->plan->duration_days);

        $subscription->update([
            'status'     => 'paid',
            'started_at' => $startedAt,
            'ended_at'   => $endedAt,
        ]);

        $subscription->user->update([
            'plan_id' => $subscription->plan_id,
            'status'  => 'active',
        ]);

        // Bust the subscription cache so the teacher's next request sees the new status
        // immediately instead of waiting for the 10-minute TTL to expire.
        \Illuminate\Support\Facades\Cache::forget("user_subscription:{$subscription->user_id}");
    }

    private function validateCheckout(Request $request): array
    {
        if (Auth::check()) {
            return $request->validate([
                'coupon_code' => ['nullable', 'string', 'max:50'],
            ]);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                function ($attribute, $value, $fail) use ($request) {
                    $user = User::where('email', $value)->first();
                    if ($user && $user->status === 'active') {
                        $fail(__('This email is already registered and active. Please login.'));
                    }
                }
            ],
            'phone' => [
                'required',
                'string',
                'max:20',
                function ($attribute, $value, $fail) use ($request) {
                    $user = User::where('phone', $value)->first();
                    if ($user && $user->status === 'active') {
                        $fail(__('This phone number is already registered and active. Please login.'));
                    }
                }
            ],
            'password' => ['required', 'confirmed', Password::defaults()],
            'coupon_code' => ['nullable', 'string', 'max:50'],
        ]);
    }

    private function resolveTeacherUser(array $validated): User
    {
        if (Auth::check()) {
            $user = Auth::user();
            abort_unless($user->role === 'teacher', 403);

            return $user;
        }

        // Try to find an existing inactive user to avoid "duplicate" errors if they retry checkout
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

        $coupon = Coupon::whereRaw('LOWER(code) = ?', [Str::lower($couponCode)])->first();

        if (! $coupon || ! $coupon->isActive()) {
            throw ValidationException::withMessages([
                'coupon_code' => 'Invalid or expired coupon.',
            ]);
        }

        if ($coupon->hasBeenUsedByUser($user)) {
            throw ValidationException::withMessages([
                'coupon_code' => 'This coupon can only be used once per teacher.',
            ]);
        }

        return $coupon;
    }

    private function calculatePricing(Plan $plan, ?Coupon $coupon): array
    {
        $basePrice = (int) $plan->price;
        $planDiscount = (float) $plan->discount_percentage;
        $priceAfterPlanDiscount = (int) round($basePrice - ($basePrice * ($planDiscount / 100)));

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
