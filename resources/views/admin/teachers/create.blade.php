@extends('layouts.admin')

@section('content')
    @php
        $isEdit = $teacher->exists;
        $isRtl = app()->getLocale() === 'ar';
        $arrowIcon = $isRtl ? 'arrow-right' : 'arrow-left';
        $subExpiry = isset($subscription) && $subscription?->ended_at ? $subscription->ended_at : null;
        $daysLeft = $subExpiry ? (int) ceil(now()->diffInDays($subExpiry, false)) : null;
    @endphp

    <div class="space-y-6">
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 dark:text-white tracking-tight">
                    {{ $isEdit ? __('Edit Teacher') : __('Add Teacher') }}
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    {{ $isEdit ? __('Update teacher details, subscription, or password.') : __('Create a new teacher account and optionally assign a manual subscription.') }}
                </p>
            </div>
            <a href="{{ route('admin.teachers.index') }}" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition-premium shrink-0">
                <i data-lucide="{{ $arrowIcon }}" class="w-4 h-4"></i>
                {{ __('Back to Teachers') }}
            </a>
        </div>

        @if ($errors->any())
            <div class="rounded-2xl border border-rose-200 dark:border-rose-500/30 bg-rose-50 dark:bg-rose-500/10 px-5 py-4 text-sm font-semibold text-rose-700 dark:text-rose-300">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" autocomplete="off" action="{{ $isEdit ? route('admin.teachers.update', $teacher) : route('admin.teachers.store') }}" class="space-y-6">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <!-- Section 1: Basic Info -->
            <div class="premium-card bg-white dark:bg-slate-900 p-5 sm:p-6">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white mb-5 flex items-center gap-2">
                    <i data-lucide="user" class="w-4 h-4 text-indigo-500"></i>
                    {{ __('Basic Information') }}
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label for="name" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">{{ __('Name') }}</label>
                        <input type="text" name="name" id="name" value="{{ old('name', $teacher->name) }}" maxlength="255" required
                            class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        @error('name')
                            <p class="mt-1 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">{{ __('Email') }}</label>
                        <input type="email" name="email" id="email" dir="ltr" value="{{ old('email', $teacher->email) }}" maxlength="255" required
                            class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        @error('email')
                            <p class="mt-1 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="phone" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">{{ __('Phone') }}</label>
                        <input type="text" name="phone" id="phone" dir="ltr" value="{{ old('phone', $teacher->phone) }}" maxlength="30"
                            class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        @error('phone')
                            <p class="mt-1 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="address" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">{{ __('Address') }}</label>
                        <input type="text" name="address" id="address" value="{{ old('address', $teacher->address) }}" maxlength="255"
                            class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        @error('address')
                            <p class="mt-1 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="status" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">{{ __('Status') }}</label>
                        <select name="status" id="status"
                            class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                            @foreach (['active' => __('Active'), 'inactive' => __('Inactive'), 'suspended' => __('Suspended')] as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', $teacher->status ?: 'active') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('status')
                            <p class="mt-1 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Section 2: Plan & Subscription -->
            <div class="premium-card bg-white dark:bg-slate-900 p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <i data-lucide="credit-card" class="w-4 h-4 text-emerald-500"></i>
                        {{ __('Plan & Manual Subscription') }}
                    </h2>

                    @if($isEdit && $subExpiry)
                        @php
                            $expBadge = $daysLeft < 0
                                ? 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-500/10 dark:text-rose-300 dark:border-rose-500/20'
                                : ($daysLeft <= 7
                                    ? 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:border-amber-500/20'
                                    : 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-300 dark:border-emerald-500/20');
                        @endphp
                        <span class="inline-flex items-center gap-1.5 rounded-xl border px-3 py-1 text-xs font-bold {{ $expBadge }}">
                            <i data-lucide="calendar" class="w-3.5 h-3.5"></i>
                            {{ __('Current Expiry:') }} <span dir="ltr" class="inline-block">{{ $subExpiry->format('Y-m-d') }}</span>
                            @if($daysLeft >= 0)
                                ({{ $daysLeft }} {{ __('days left') }})
                            @else
                                ({{ __('Expired') }})
                            @endif
                        </span>
                    @endif
                </div>

                @if($isEdit)
                    <div class="mb-5 rounded-xl border border-amber-200 dark:border-amber-500/20 bg-amber-50 dark:bg-amber-500/10 px-4 py-3 text-xs font-semibold text-amber-800 dark:text-amber-300">
                        {{ __('Leave Duration and Amount empty to keep the current subscription intact. Filling Duration creates a new manual paid subscription starting today.') }}
                    </div>
                @else
                    <div class="mb-5 rounded-xl border border-indigo-100 dark:border-indigo-500/20 bg-indigo-50 dark:bg-indigo-500/10 px-4 py-3 text-xs font-semibold text-indigo-800 dark:text-indigo-300">
                        {{ __('Selecting a plan will create a manual paid subscription automatically (amount can be 0 for free access).') }}
                    </div>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label for="plan_id" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">{{ __('Plan') }}</label>
                        <select name="plan_id" id="plan_id"
                            class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="">{{ __('No plan') }}</option>
                            @foreach ($plans as $plan)
                                <option value="{{ $plan->id }}" @selected((string) old('plan_id', $teacher->plan_id) === (string) $plan->id)>
                                    {{ $plan->name }}@if($plan->status !== 'active') ({{ __('Inactive') }})@endif
                                </option>
                            @endforeach
                        </select>
                        @error('plan_id')
                            <p class="mt-1 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="max_students_override" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">{{ __('Max Students Override (Optional)') }}</label>
                        <input type="number" name="max_students_override" id="max_students_override" dir="ltr"
                            value="{{ old('max_students_override', $teacher->max_students_override) }}" min="0" max="100000"
                            placeholder="{{ __('Leave empty to use plan limit') }}"
                            class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        <p class="mt-1 text-[11px] text-slate-400">{{ __('Overrides the selected plan limit for this teacher.') }}</p>
                        @error('max_students_override')
                            <p class="mt-1 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="subscription_duration_days" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">{{ __('Subscription Duration (Days)') }}</label>
                        <input type="number" name="subscription_duration_days" id="subscription_duration_days" dir="ltr"
                            value="{{ old('subscription_duration_days', $isEdit ? '' : 30) }}" min="1" max="3650"
                            placeholder="{{ $isEdit ? __('Leave empty to keep current subscription') : '30' }}"
                            class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        <p class="mt-1 text-[11px] text-slate-400">{{ $isEdit ? __('Only fill when renewing or extending manually.') : __('Days from today. Default: 30.') }}</p>
                        @error('subscription_duration_days')
                            <p class="mt-1 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="subscription_amount" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">{{ __('Subscription Amount (EGP)') }}</label>
                        <input type="number" name="subscription_amount" id="subscription_amount" dir="ltr"
                            value="{{ old('subscription_amount', $isEdit ? '' : 0) }}" min="0" max="1000000"
                            placeholder="{{ $isEdit ? (isset($subscription) ? (string) $subscription->amount : '0') : '0' }}"
                            class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        <p class="mt-1 text-[11px] text-slate-400">{{ __('Recorded amount for this manual subscription. Can be 0.') }}</p>
                        @error('subscription_amount')
                            <p class="mt-1 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Section 3: Password -->
            <div class="premium-card bg-white dark:bg-slate-900 p-5 sm:p-6">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white mb-5 flex items-center gap-2">
                    <i data-lucide="lock" class="w-4 h-4 text-indigo-500"></i>
                    {{ __('Account Password') }}
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label for="password" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                            {{ $isEdit ? __('New Password (Optional)') : __('Password') }}
                        </label>
                        <input type="password" name="password" id="password" autocomplete="new-password" minlength="8"
                            placeholder="{{ $isEdit ? __('Leave empty to keep current password') : '' }}"
                            class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                            {{ $isEdit ? '' : 'required' }}>
                        @error('password')
                            <p class="mt-1 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">{{ __('Confirm Password') }}</label>
                        <input type="password" name="password_confirmation" id="password_confirmation" autocomplete="new-password" minlength="8"
                            class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                            {{ $isEdit ? '' : 'required' }}>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-wrap items-center gap-3">
                <button type="submit"
                    class="px-6 py-3 bg-indigo-600 text-white font-semibold text-sm rounded-xl hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 shadow-lg shadow-indigo-500/20 transition-premium">
                    {{ $isEdit ? __('Update Teacher') : __('Create Teacher') }}
                </button>
                <a href="{{ route('admin.teachers.index') }}"
                    class="px-6 py-3 border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 font-semibold text-sm rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 transition-premium">
                    {{ __('Cancel') }}
                </a>
            </div>
        </form>
    </div>
@endsection
