<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Subscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function index(Request $request): View
    {
        $rawQ = $request->query('q', '');
        $search = is_string($rawQ) ? mb_substr(trim($rawQ), 0, 100) : '';
        $rawStatus = $request->query('status', 'all');
        $statusFilter = is_string($rawStatus) ? $rawStatus : 'all';
        $allowedStatuses = ['all', 'active', 'inactive', 'expired', 'exhausted'];
        if (! in_array($statusFilter, $allowedStatuses, true)) {
            $statusFilter = 'all';
        }

        $now = Carbon::now();

        $query = Coupon::query()
            ->withCount([
                'subscriptions as successful_redemptions_count' => fn ($q) => $q->where('status', 'paid'),
                'subscriptions as pending_redemptions_count' => fn ($q) => $q->where('status', 'pending'),
            ]);

        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->where(function ($q) use ($like) {
                $q->where('code', 'like', $like)
                    ->orWhere('name', 'like', $like);
            });
        }

        $paidCountSubquery = Subscription::query()
            ->selectRaw('COUNT(*)')
            ->whereColumn('subscriptions.coupon_id', 'coupons.id')
            ->where('subscriptions.status', 'paid');

        match ($statusFilter) {
            'active' => $query
                ->where('status', 'active')
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', $now))
                ->where('max_redemptions', '>', $paidCountSubquery),
            'inactive' => $query->where('status', 'inactive'),
            'expired' => $query
                ->where('status', 'active')
                ->whereNotNull('expires_at')
                ->where('expires_at', '<=', $now),
            'exhausted' => $query
                ->where('status', 'active')
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', $now))
                ->where('max_redemptions', '<=', $paidCountSubquery),
            default => null,
        };

        $coupons = $query->latest()->paginate(15)->withQueryString();

        $stats = Cache::remember(Coupon::STATS_CACHE_KEY, 30, function () use ($now) {
            $paidSub = Subscription::query()
                ->selectRaw('COUNT(*)')
                ->whereColumn('subscriptions.coupon_id', 'coupons.id')
                ->where('subscriptions.status', 'paid');

            $totalCoupons = Coupon::query()->count();
            $activeCoupons = Coupon::query()
                ->where('status', 'active')
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', $now))
                ->where('max_redemptions', '>', $paidSub)
                ->count();

            $redemptionsAgg = Subscription::query()
                ->whereNotNull('coupon_id')
                ->where('status', 'paid')
                ->selectRaw('COUNT(*) as total_redemptions, COALESCE(SUM(discount_amount), 0) as total_discount')
                ->first();

            return [
                'total_coupons' => $totalCoupons,
                'active_coupons' => $activeCoupons,
                'total_redemptions' => (int) ($redemptionsAgg->total_redemptions ?? 0),
                'total_discount' => (float) ($redemptionsAgg->total_discount ?? 0),
            ];
        });

        return view('admin.coupons.index', compact('coupons', 'stats', 'search', 'statusFilter'));
    }

    public function create(): View
    {
        return view('admin.coupons.form', [
            'coupon' => new Coupon(['status' => 'active']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Coupon::create($this->validateCoupon($request));

        return redirect()->route('admin.coupons.index')
            ->with('success', __('Coupon created successfully.'));
    }

    public function edit(Coupon $coupon): View
    {
        $coupon->loadCount([
            'subscriptions as successful_redemptions_count' => fn ($q) => $q->where('status', 'paid'),
            'subscriptions as pending_redemptions_count' => fn ($q) => $q->where('status', 'pending'),
        ]);

        return view('admin.coupons.form', compact('coupon'));
    }

    public function update(Request $request, Coupon $coupon): RedirectResponse
    {
        $validated = $this->validateCoupon($request, $coupon);

        DB::transaction(function () use ($coupon, $validated): void {
            $locked = Coupon::query()->whereKey($coupon->id)->lockForUpdate()->firstOrFail();
            $usedCount = $locked->successfulRedemptionsCount();

            if ((int) $validated['max_redemptions'] < $usedCount) {
                throw ValidationException::withMessages([
                    'max_redemptions' => __('Max redemptions cannot be lower than already used count (:count).', ['count' => $usedCount]),
                ]);
            }

            $locked->update($validated);
        });

        return redirect()->route('admin.coupons.index')
            ->with('success', __('Coupon updated successfully.'));
    }

    public function toggleStatus(Coupon $coupon): RedirectResponse
    {
        $nextStatus = $coupon->status === 'active' ? 'inactive' : 'active';
        $coupon->update(['status' => $nextStatus]);

        return redirect()->route('admin.coupons.index')
            ->with('success', $nextStatus === 'active'
                ? __('Coupon activated successfully.')
                : __('Coupon deactivated successfully.'));
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        DB::transaction(function () use ($coupon): void {
            // Soft-delete to preserve historical coupon_id audit references on subscriptions.
            if ($coupon->status === 'active') {
                $coupon->update(['status' => 'inactive']);
            }

            $coupon->delete();
        });

        return redirect()->route('admin.coupons.index')
            ->with('success', __('Coupon deleted successfully.'));
    }

    private function validateCoupon(Request $request, ?Coupon $coupon = null): array
    {
        if ($request->has('code') && is_string($request->input('code'))) {
            $request->merge([
                'code' => Str::upper(trim($request->input('code'))),
            ]);
        }

        $expiryRules = ['nullable', 'date'];
        if ($coupon === null) {
            $expiryRules[] = 'after:now';
        }

        return $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('coupons', 'code')->ignore($coupon?->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'discount_percentage' => ['required', 'numeric', 'min:1', 'max:100'],
            'max_redemptions' => ['required', 'integer', 'min:1', 'max:1000000'],
            'expires_at' => $expiryRules,
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);
    }
}
