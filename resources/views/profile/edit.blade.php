@extends(auth()->user()->role === 'admin' ? 'layouts.admin' : 'layouts.app')

@section('content')
<div class="space-y-8 pb-24">
    <div class="text-center">
        <h1 class="app-title text-3xl font-black tracking-tight">{{ __('Profile Settings') }}</h1>
        <p class="app-muted mt-2 text-sm">{{ __('Manage your account information and security') }}</p>
    </div>

    <div class="surface-card p-6 sm:p-8">
        <h2 class="app-title mb-5 text-lg font-bold">{{ __('Profile Information') }}</h2>
        <div class="max-w-3xl">
            @include('profile.partials.update-profile-information-form')
        </div>
    </div>

    <div class="surface-card p-6 sm:p-8">
        <h2 class="app-title mb-5 text-lg font-bold">{{ __('Update Password') }}</h2>
        <div class="max-w-3xl">
            @include('profile.partials.update-password-form')
        </div>
    </div>

    @if (! auth()->user()->isAdmin())
        <div class="surface-card border-rose-200/80 p-6 sm:p-8 dark:border-rose-500/20">
            <h2 class="mb-5 text-lg font-bold text-rose-600 dark:text-rose-300">{{ __('Delete Account') }}</h2>
            <div class="max-w-3xl">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    @endif
</div>

@endsection
