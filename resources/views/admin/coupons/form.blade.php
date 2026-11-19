@extends('layouts.admin')

@section('content')
    <div class="space-y-8">
        <div>
            <h1 class="text-3xl font-bold text-slate-900 dark:text-white tracking-tight">{{ $coupon->exists ? __('Edit Coupon') : __('Create Coupon') }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">{{ __('Define the discount percentage, total allowed redemptions, and whether the coupon is currently active.') }}</p>
        </div>

        <div class="premium-card p-6 sm:p-8 bg-white">
            <form method="POST" action="{{ $coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}" class="space-y-6">
                @csrf
                @if ($coupon->exists)
                    @method('PUT')
                @endif

                <div class="grid gap-6 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-bold">{{ __('Coupon Name') }}</label>
                        <input type="text" name="name" value="{{ old('name', $coupon->name) }}" required>
                        @error('name')
                            <p class="mt-2 text-sm text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-bold">{{ __('Coupon Code') }}</label>
                        <input type="text" name="code" value="{{ old('code', $coupon->code) }}" required>
                        @error('code')
                            <p class="mt-2 text-sm text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-2 block text-sm font-bold">{{ __('Description') }}</label>
                        <textarea name="description" rows="4">{{ old('description', $coupon->description) }}</textarea>
                        @error('description')
                            <p class="mt-2 text-sm text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-bold">{{ __('Discount Percentage') }}</label>
                        <input type="number" name="discount_percentage" min="1" max="100" step="0.01" value="{{ old('discount_percentage', $coupon->discount_percentage ?? 10) }}" required>
                        @error('discount_percentage')
                            <p class="mt-2 text-sm text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-bold">{{ __('Max Redemptions') }}</label>
                        <input type="number" name="max_redemptions" min="1" value="{{ old('max_redemptions', $coupon->max_redemptions ?? 1) }}" required>
                        @error('max_redemptions')
                            <p class="mt-2 text-sm text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-bold">{{ __('Expiry Date') }}</label>
                        <input type="datetime-local" name="expires_at" value="{{ old('expires_at', $coupon->expires_at?->format('Y-m-d\\TH:i')) }}">
                        @error('expires_at')
                            <p class="mt-2 text-sm text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-bold">{{ __('Status') }}</label>
                        <select name="status">
                            <option value="active" @selected(old('status', $coupon->status ?? 'active') === 'active')>{{ __('Active') }}</option>
                            <option value="inactive" @selected(old('status', $coupon->status ?? 'active') === 'inactive')>{{ __('Inactive') }}</option>
                        </select>
                        @error('status')
                            <p class="mt-2 text-sm text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('admin.coupons.index') }}" class="inline-flex items-center rounded-xl border border-slate-200 px-5 py-3 text-sm font-bold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                        {{ __('Cancel') }}
                    </a>
                    <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-5 py-3 text-sm font-bold text-white transition hover:bg-indigo-700">
                        {{ $coupon->exists ? __('Update Coupon') : __('Create Coupon') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
