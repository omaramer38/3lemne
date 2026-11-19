@extends('layouts.marketing', ['title' => '3lemne | Checkout'])

@section('content')
    @php
        $basePrice = (int) $plan->price;
        $planDiscount = (int) round($basePrice * ((float) $plan->discount_percentage / 100));
        $priceAfterPlanDiscount = $basePrice - $planDiscount;
    @endphp
    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="grid gap-6 lg:grid-cols-[0.95fr_1.05fr]">
            <section class="surface-elevated rounded-[2rem] p-6 sm:p-8">
                <p class="app-muted text-xs font-black uppercase tracking-[0.24em]">{{ __('Selected plan') }}</p>
                <h1 class="app-title mt-3 text-3xl font-black">{{ $plan->name }}</h1>
                <p class="app-muted mt-3 leading-7">{{ $plan->description }}</p>

                <div class="mt-8 rounded-[1.5rem] bg-gradient-to-br from-indigo-600 to-sky-500 p-6 text-white">
                    @if ($planDiscount > 0)
                        <p class="text-sm font-semibold text-indigo-100 line-through">{{ number_format($basePrice) }} EGP</p>
                    @endif
                    <div class="mt-2 locale-aware-row items-end gap-2">
                        <span class="text-5xl font-black">{{ number_format($priceAfterPlanDiscount) }}</span>
                        <span class="pb-2 text-sm font-semibold">EGP</span>
                    </div>
                    <p class="mt-3 text-sm text-indigo-100">{{ __('Final plan price before any coupon is applied.') }}</p>
                </div>

                <div class="mt-8 grid gap-3">
                    <div class="surface-card-muted locale-aware-row justify-between p-4">
                        <span class="app-muted text-sm font-semibold">{{ __('Students limit') }}</span>
                        <span class="app-title text-sm font-black">{{ number_format($plan->max_students) }}</span>
                    </div>
                    <div class="surface-card-muted locale-aware-row justify-between p-4">
                        <span class="app-muted text-sm font-semibold">{{ __('Storage space') }}</span>
                        <span class="app-title text-sm font-black">{{ rtrim(rtrim(number_format($plan->storage_limit_gb, 2), '0'), '.') }} GB</span>
                    </div>
                    <div class="surface-card-muted p-4">
                        <p class="app-title text-sm font-bold">{{ __('Payment gateway') }}</p>
                        <p class="app-muted mt-1 text-sm">Paymob</p>
                    </div>
                </div>
            </section>

            <section class="surface-card rounded-[2rem] p-6 sm:p-8">
                <p class="app-muted text-xs font-black uppercase tracking-[0.24em]">{{ __('Checkout') }}</p>
                <h2 class="app-title mt-3 text-3xl font-black">{{ auth()->check() ? __('Confirm your subscription') : __('Create your teacher account and continue') }}</h2>

                <form method="POST" action="{{ route('checkout.store', $plan) }}" class="mt-8 space-y-5">
                    @csrf

                    @guest
                        <div class="grid gap-5 md:grid-cols-2">
                            <div>
                                <label class="mb-2 block text-sm font-bold">{{ __('Name') }}</label>
                                <input type="text" name="name" value="{{ old('name') }}" required>
                                @error('name')
                                    <p class="mt-2 text-sm text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-bold">{{ __('Phone Number') }}</label>
                                <input type="text" name="phone" value="{{ old('phone') }}" required>
                                @error('phone')
                                    <p class="mt-2 text-sm text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-bold">{{ __('Email') }}</label>
                                <input type="email" name="email" value="{{ old('email') }}" required>
                                @error('email')
                                    <p class="mt-2 text-sm text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-bold">{{ __('Password') }}</label>
                                <input type="password" name="password" required>
                                @error('password')
                                    <p class="mt-2 text-sm text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="md:col-span-2">
                                <label class="mb-2 block text-sm font-bold">{{ __('Confirm Password') }}</label>
                                <input type="password" name="password_confirmation" required>
                            </div>
                        </div>
                    @else
                        <div class="surface-card-muted rounded-[1.5rem] p-5">
                            <p class="app-title text-base font-black">{{ $user->name }}</p>
                            <p class="app-muted mt-1 text-sm">{{ $user->email }}</p>
                            @if ($user->phone)
                                <p class="app-muted mt-1 text-sm">{{ $user->phone }}</p>
                            @endif
                        </div>
                    @endguest

                    <div>
                        <label class="mb-2 block text-sm font-bold">{{ __('Coupon Code') }}</label>
                        <input type="text" name="coupon_code" value="{{ old('coupon_code') }}" placeholder="{{ __('Optional') }}">
                        <p class="app-muted mt-2 text-xs">{{ __('Coupons can be limited by total usage count and can only be used once by each teacher.') }}</p>
                        @error('coupon_code')
                            <p class="mt-2 text-sm text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="rounded-[1.5rem] border border-indigo-200/60 bg-indigo-50/80 p-5 dark:border-indigo-500/20 dark:bg-indigo-500/10">
                        <p class="text-sm font-bold text-indigo-700 dark:text-indigo-300">{{ __('You will be redirected to Paymob to complete the payment securely.') }}</p>
                    </div>

                    <button type="submit" class="inline-flex w-full items-center justify-center rounded-2xl bg-indigo-600 px-5 py-3 text-sm font-black text-white transition hover:bg-indigo-700">
                        {{ __('Continue to Paymob') }}
                    </button>
                </form>
            </section>
        </div>
    </main>
@endsection
