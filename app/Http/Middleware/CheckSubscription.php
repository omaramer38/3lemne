<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class CheckSubscription
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        // Only apply to teachers. Admins and students have different rules.
        if ($user && $user->role === 'teacher') {

            // 1. Check if user is active
            if ($user->status !== 'active') {
                $pendingSubscription = $user->subscriptions()->where('status', 'pending')->latest()->first();
                
                if ($pendingSubscription) {
                    $message = 'ar' === app()->getLocale()
                        ? 'تم استلام طلب الاشتراك وصورة التحويل بنجاح. جاري المراجعة وسيتم تفعيل حسابك خلال 24 ساعة كحد أقصى.'
                        : 'We received your transfer receipt. Your account is under review and will be activated within 24 hours maximum.';
                    return $this->redirectWithWarning($request, $message);
                }

                return $this->redirectWithWarning($request, 'ar' === app()->getLocale()
                    ? 'حسابك غير مفعل حالياً. من فضلك اشترك في خطة أولاً لتتمكن من البدء.'
                    : 'Your account is currently inactive. Please subscribe to a plan first to get started.');
            }

            // 2. Check if they have a plan assigned
            if (!$user->plan_id) {
                return $this->redirectWithWarning($request, 'ar' === app()->getLocale()
                    ? 'من فضلك اختر خطة اشتراك لتتمكن من استخدام المنصة.'
                    : 'Please choose a subscription plan to use the platform.');
            }

            // 3. Pick the currently active paid subscription (with plan) — cached per user for 10 minutes.
            // Falls back to the latest ended paid subscription only for expiration messaging.
            $now = \Carbon\Carbon::now();
            $subscription = Cache::remember(
                "user_subscription:{$user->id}",
                $now->copy()->addMinutes(10),
                function () use ($user, $now) {
                    $active = $user->subscriptions()
                        ->with('plan')
                        ->where('status', 'paid')
                        ->where(function ($q) use ($now) {
                            $q->whereNull('started_at')->orWhere('started_at', '<=', $now);
                        })
                        ->where(function ($q) use ($now) {
                            $q->whereNull('ended_at')->orWhere('ended_at', '>', $now);
                        })
                        ->orderBy('started_at')
                        ->orderBy('id')
                        ->first();

                    if ($active) {
                        return $active;
                    }

                    return $user->subscriptions()
                        ->with('plan')
                        ->where('status', 'paid')
                        ->orderByDesc('ended_at')
                        ->orderByDesc('id')
                        ->first();
                }
            );

            if ($subscription && ! $subscription->relationLoaded('plan')) {
                $subscription->load('plan');
                Cache::put("user_subscription:{$user->id}", $subscription, $now->copy()->addMinutes(10));
            }

            if (!$subscription || ($subscription->ended_at && $subscription->ended_at->isPast())) {
                // Invalidate cache immediately so renewal is reflected without waiting
                Cache::forget("user_subscription:{$user->id}");

                return $this->redirectWithWarning($request, 'ar' === app()->getLocale()
                    ? 'اشتراكك انتهى. من فضلك قم بتجديد الاشتراك للوصول إلى لوحة التحكم.'
                    : 'Your subscription has expired. Please renew to access your dashboard.');
            }

            // Auto-sync user.plan_id when a queued renewal becomes the active subscription.
            if ($subscription->plan_id && (int) $user->plan_id !== (int) $subscription->plan_id) {
                $user->update(['plan_id' => $subscription->plan_id]);
                Cache::forget("user_subscription:{$user->id}");
            }
        }

        return $next($request);
    }

    private function redirectWithWarning(Request $request, string $message): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['error' => $message], 403);
        }

        return redirect()->route('landing', ['#plans'])->with('error', $message);
    }
}

