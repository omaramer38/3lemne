@extends('layouts.admin')

@section('content')
    <div class="space-y-6 animate-in fade-in duration-500 mb-20">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="app-title text-2xl sm:text-3xl font-bold tracking-tight">
                    {{ $coupon->exists ? __('Edit Coupon') : __('Create Coupon') }}
                </h1>
                <p class="app-muted text-sm mt-1">
                    {{ __('Define the discount percentage, total allowed redemptions, and whether the coupon is currently active.') }}
                </p>
            </div>
            <a href="{{ route('admin.coupons.index') }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl font-bold text-xs sm:text-sm no-underline shrink-0"
                style="min-height: 44px; padding-inline: 1rem; background: var(--surface-muted); color: var(--text-primary); border: 1px solid var(--border-primary);">
                <i data-lucide="arrow-right" class="w-4 h-4 rtl:rotate-0 ltr:rotate-180"></i>
                <span>{{ __('Back to Coupons') }}</span>
            </a>
        </div>

        @if ($coupon->exists)
            @php
                $usedCount = $coupon->successfulRedemptionsCount();
                $pendingCount = $coupon->pendingRedemptionsCount();
                $computed = $coupon->computedStatus();
                $statusClasses = [
                    'active' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400',
                    'inactive' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
                    'expired' => 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400',
                    'exhausted' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400',
                ];
                $statusLabels = [
                    'active' => __('Active'),
                    'inactive' => __('Inactive'),
                    'expired' => __('Expired'),
                    'exhausted' => __('Exhausted'),
                ];
            @endphp
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="premium-card p-4">
                    <p class="app-soft text-[11px] font-bold">{{ __('Status') }}</p>
                    <span class="mt-1.5 inline-flex px-2.5 py-1 rounded-full text-xs font-bold {{ $statusClasses[$computed] ?? $statusClasses['inactive'] }}">
                        {{ $statusLabels[$computed] ?? __('Inactive') }}
                    </span>
                </div>
                <div class="premium-card p-4">
                    <p class="app-soft text-[11px] font-bold">{{ __('Usage') }}</p>
                    <p class="app-title text-xl font-black mt-1" dir="ltr">{{ $usedCount }} / {{ $coupon->max_redemptions }}</p>
                </div>
                <div class="premium-card p-4">
                    <p class="app-soft text-[11px] font-bold">{{ __('Pending') }}</p>
                    <p class="text-xl font-black mt-1 text-amber-600 dark:text-amber-400">{{ number_format($pendingCount) }}</p>
                </div>
            </div>

            @if ($coupon->status === 'active' && $coupon->isExpired())
                <div class="rounded-xl p-4 flex items-start gap-3 text-sm font-semibold text-rose-700 dark:text-rose-300"
                    style="background: rgba(244, 63, 94, 0.08); border: 1px solid rgba(244, 63, 94, 0.25);">
                    <i data-lucide="alert-triangle" class="w-5 h-5 shrink-0 mt-0.5"></i>
                    <span>{{ __('This coupon is set to active, but its expiry date has passed. Update the expiry date so teachers can use it.') }}</span>
                </div>
            @elseif ($coupon->status === 'active' && $coupon->isExhausted())
                <div class="rounded-xl p-4 flex items-start gap-3 text-sm font-semibold text-amber-700 dark:text-amber-300"
                    style="background: rgba(245, 158, 11, 0.08); border: 1px solid rgba(245, 158, 11, 0.25);">
                    <i data-lucide="alert-triangle" class="w-5 h-5 shrink-0 mt-0.5"></i>
                    <span>{{ __('This coupon is set to active, but it has reached its maximum redemptions. Increase the limit so teachers can use it.') }}</span>
                </div>
            @endif
        @endif

        <div class="premium-card p-6 sm:p-8">
            <form method="POST" action="{{ $coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}" class="space-y-6">
                @csrf
                @if ($coupon->exists)
                    @method('PUT')
                @endif

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label for="coupon_name" class="mb-2 block text-sm font-bold app-title">{{ __('Coupon Name') }}</label>
                        <input id="coupon_name"
                            type="text"
                            name="name"
                            maxlength="255"
                            value="{{ old('name', $coupon->name) }}"
                            placeholder="{{ __('Example: Launch Offer') }}"
                            required
                            class="w-full rounded-xl"
                            style="border: 1px solid var(--border-primary); background: var(--surface-muted); color: var(--text-primary);">
                        @error('name')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <div class="mb-2 flex items-center justify-between gap-2">
                            <label for="coupon_code" class="block text-sm font-bold app-title">{{ __('Coupon Code') }}</label>
                            <button type="button"
                                class="js-generate-code inline-flex items-center gap-1 rounded-lg px-2.5 py-1 text-[11px] font-bold transition-colors"
                                @if ($coupon->exists)
                                    data-confirm-message="{{ __('Replace the current coupon code? Teachers who already have the old code will not be able to use it.') }}"
                                @endif
                                style="background: var(--surface-muted); color: var(--brand-primary); border: 1px solid var(--border-primary);">
                                <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                                <span>{{ __('Generate Code') }}</span>
                            </button>
                        </div>
                        <input id="coupon_code"
                            type="text"
                            name="code"
                            maxlength="50"
                            pattern="[A-Za-z0-9_-]+"
                            title="{{ __('Uppercase letters, numbers, dashes, and underscores only.') }}"
                            value="{{ old('code', $coupon->code) }}"
                            placeholder="{{ __('Example: SAVE20') }}"
                            required
                            dir="ltr"
                            class="w-full rounded-xl uppercase font-bold tracking-wider"
                            style="border: 1px solid var(--border-primary); background: var(--surface-muted); color: var(--text-primary);">
                        <p class="mt-1.5 text-[11px] app-soft">{{ __('Uppercase letters, numbers, dashes, and underscores only.') }}</p>
                        @error('code')
                            <p class="mt-1 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label for="coupon_description" class="mb-2 block text-sm font-bold app-title">{{ __('Description') }}</label>
                        <textarea id="coupon_description"
                            name="description"
                            rows="3"
                            maxlength="1000"
                            placeholder="{{ __('Optional notes about this campaign...') }}"
                            class="w-full rounded-xl"
                            style="border: 1px solid var(--border-primary); background: var(--surface-muted); color: var(--text-primary);">{{ old('description', $coupon->description) }}</textarea>
                        @error('description')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="coupon_discount" class="mb-2 block text-sm font-bold app-title">{{ __('Discount Percentage') }}</label>
                        <input id="coupon_discount"
                            type="number"
                            name="discount_percentage"
                            min="1"
                            max="100"
                            step="0.01"
                            value="{{ old('discount_percentage', $coupon->discount_percentage ?? 10) }}"
                            required
                            dir="ltr"
                            class="w-full rounded-xl font-bold"
                            style="border: 1px solid var(--border-primary); background: var(--surface-muted); color: var(--text-primary);">
                        <p id="discount_preview" class="mt-1.5 text-[11px] font-semibold app-soft"
                            data-label="{{ __('Example on 500 EGP') }}"
                            data-discount-label="{{ __('Discount value') }}"></p>
                        @error('discount_percentage')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="coupon_max" class="mb-2 block text-sm font-bold app-title">{{ __('Max Redemptions') }}</label>
                        <input id="coupon_max"
                            type="number"
                            name="max_redemptions"
                            min="{{ $coupon->exists ? max(1, $coupon->successfulRedemptionsCount()) : 1 }}"
                            max="1000000"
                            value="{{ old('max_redemptions', $coupon->max_redemptions ?? 1) }}"
                            required
                            dir="ltr"
                            class="w-full rounded-xl font-bold"
                            style="border: 1px solid var(--border-primary); background: var(--surface-muted); color: var(--text-primary);">
                        @if ($coupon->exists && $coupon->successfulRedemptionsCount() > 0)
                            <p class="mt-1.5 text-[11px] app-soft">
                                {{ __('Usage') }}: {{ $coupon->successfulRedemptionsCount() }}
                            </p>
                        @endif
                        @error('max_redemptions')
                            <p class="mt-1 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="coupon_expiry" class="mb-2 block text-sm font-bold app-title">
                            {{ __('Expiry Date') }}
                            <span class="text-[11px] font-semibold app-soft" dir="ltr">({{ config('app.timezone') }})</span>
                        </label>
                        <input id="coupon_expiry"
                            type="datetime-local"
                            name="expires_at"
                            value="{{ old('expires_at', $coupon->expires_at?->format('Y-m-d\\TH:i')) }}"
                            dir="ltr"
                            class="w-full rounded-xl"
                            style="border: 1px solid var(--border-primary); background: var(--surface-muted); color: var(--text-primary);">
                        <p class="mt-1.5 text-[11px] app-soft">{{ __('Leave empty for no expiry date.') }}</p>
                        @error('expires_at')
                            <p class="mt-1 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="coupon_status" class="mb-2 block text-sm font-bold app-title">{{ __('Status') }}</label>
                        <select id="coupon_status"
                            name="status"
                            class="w-full rounded-xl font-semibold"
                            style="min-height: 46px; line-height: 1.5 !important; padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; padding-inline-start: 0.875rem !important; padding-inline-end: 2rem !important; border: 1px solid var(--border-primary); background: var(--surface-muted); color: var(--text-primary);">
                            <option value="active" @selected(old('status', $coupon->status ?? 'active') === 'active')>{{ __('Active') }}</option>
                            <option value="inactive" @selected(old('status', $coupon->status ?? 'active') === 'inactive')>{{ __('Inactive') }}</option>
                        </select>
                        @error('status')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3 pt-4" style="border-top: 1px solid var(--border-primary);">
                    <a href="{{ route('admin.coupons.index') }}"
                        class="inline-flex items-center justify-center rounded-xl font-bold text-sm no-underline"
                        style="min-height: 46px; padding-inline: 1.25rem; background: var(--surface-muted); color: var(--text-primary); border: 1px solid var(--border-primary);">
                        {{ __('Cancel') }}
                    </a>
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl font-bold text-sm shadow-md"
                        style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%); color: #fff !important; min-height: 46px; padding-inline: 1.5rem;">
                        <i data-lucide="save" class="w-4 h-4" style="color: #fff !important;"></i>
                        <span>{{ $coupon->exists ? __('Update Coupon') : __('Create Coupon') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const couponCodeInput = document.getElementById('coupon_code');
        if (couponCodeInput) {
            couponCodeInput.addEventListener('blur', () => {
                couponCodeInput.value = couponCodeInput.value.trim().toUpperCase();
            });
        }

        document.querySelectorAll('.js-generate-code').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (!couponCodeInput) {
                    return;
                }
                const confirmMsg = btn.dataset.confirmMessage;
                if (confirmMsg && couponCodeInput.value.trim() !== '' && !window.confirm(confirmMsg)) {
                    return;
                }
                const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
                let code = '3L-';
                for (let i = 0; i < 6; i++) {
                    code += chars.charAt(Math.floor(Math.random() * chars.length));
                }
                couponCodeInput.value = code;
                couponCodeInput.focus();
            });
        });

        const discountInput = document.getElementById('coupon_discount');
        const discountPreview = document.getElementById('discount_preview');
        const updateDiscountPreview = () => {
            if (!discountInput || !discountPreview) {
                return;
            }
            const pct = parseFloat(discountInput.value);
            if (!Number.isFinite(pct) || pct <= 0 || pct > 100) {
                discountPreview.textContent = '';
                return;
            }
            const base = 500;
            const discount = Math.round(base * (pct / 100));
            const finalPrice = Math.max(0, base - discount);
            discountPreview.textContent = `${discountPreview.dataset.label}: ${base} → ${finalPrice} EGP (${discountPreview.dataset.discountLabel}: ${discount} EGP)`;
        };
        if (discountInput) {
            discountInput.addEventListener('input', updateDiscountPreview);
            updateDiscountPreview();
        }
    </script>
@endsection
