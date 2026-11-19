@extends('layouts.marketing', ['title' => '3lemne | Subscription Status'])

@section('content')
    <main class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="surface-elevated rounded-[2rem] p-8 text-center">
            <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-full {{ $subscription->status === 'paid' ? 'bg-emerald-100 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300' : ($subscription->status === 'failed' ? 'bg-rose-100 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300' : 'bg-amber-100 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300') }}">
                <i data-lucide="{{ $subscription->status === 'paid' ? 'check-check' : ($subscription->status === 'failed' ? 'x-circle' : 'loader-circle') }}" class="h-9 w-9"></i>
            </div>

            <h1 class="app-title mt-6 text-3xl font-black">
                @if ($subscription->status === 'paid')
                    {{ __('Your subscription is active.') }}
                @elseif ($subscription->status === 'failed')
                    {{ __('Your payment was not completed.') }}
                @else
                    {{ __('Your payment is being confirmed.') }}
                @endif
            </h1>

            <p class="app-muted mt-4 text-base leading-8">
                @if ($subscription->status === 'paid')
                    {{ __('Your teacher account is now linked to the selected plan and ready to use.') }}
                @elseif ($subscription->status === 'failed')
                    {{ __('Please try the checkout again or contact support if the amount was deducted.') }}
                @else
                    {{ __('Your payment is pending. If successful, your account will be activated within 12 hours maximum. You can also contact support for faster activation.') }}
                @endif
            </p>

            <div class="mt-8 grid gap-4 sm:grid-cols-3">
                <div class="surface-card-muted p-4">
                    <p class="app-muted text-xs font-bold uppercase tracking-[0.2em]">{{ __('Plan') }}</p>
                    <p class="app-title mt-2 text-lg font-black">{{ $subscription->plan->name }}</p>
                </div>
                <div class="surface-card-muted p-4">
                    <p class="app-muted text-xs font-bold uppercase tracking-[0.2em]">{{ __('Amount') }}</p>
                    <p class="app-title mt-2 text-lg font-black">{{ number_format($subscription->amount) }} EGP</p>
                </div>
                <div class="surface-card-muted p-4">
                    <p class="app-muted text-xs font-bold uppercase tracking-[0.2em]">{{ __('Status') }}</p>
                    <p class="app-title mt-2 text-lg font-black uppercase">{{ $subscription->status }}</p>
                </div>
            </div>

            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <a href="{{ route('landing') }}" class="inline-flex items-center rounded-2xl border border-slate-200 px-5 py-3 text-sm font-bold app-title transition hover:border-indigo-300 hover:text-indigo-600 dark:border-slate-700">
                    {{ __('Back to Home') }}
                </a>
                <a href="{{ route('dashboard') }}" class="inline-flex items-center rounded-2xl bg-indigo-600 px-5 py-3 text-sm font-bold text-white transition hover:bg-indigo-700">
                    {{ __('Open Dashboard') }}
                </a>
            </div>
        </div>
    </main>
@endsection
