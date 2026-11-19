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
                        ? 'عملية الدفع قيد التأكيد أو لم تكتمل بعد. إذا لم تقم بالدفع، يمكنك المحاولة مرة أخرى من صفحة الخطط.'
                        : 'Your payment is pending or incomplete. If you haven\'t paid yet, you can try again from the plans section.';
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

            // 3. Check for the latest active subscription — cached per user for 10 minutes
            $subscription = Cache::remember(
                "user_subscription:{$user->id}",
                now()->addMinutes(10),
                fn () => $user->subscriptions()
                    ->where('status', 'paid')
                    ->latest()
                    ->first()
            );

            if (!$subscription || ($subscription->ended_at && $subscription->ended_at->isPast())) {
                // Invalidate cache immediately so renewal is reflected without waiting
                Cache::forget("user_subscription:{$user->id}");

                return $this->redirectWithWarning($request, 'ar' === app()->getLocale()
                    ? 'اشتراكك انتهى. من فضلك قم بتجديد الاشتراك للوصول إلى لوحة التحكم.'
                    : 'Your subscription has expired. Please renew to access your dashboard.');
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

