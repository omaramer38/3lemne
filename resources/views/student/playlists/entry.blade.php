@extends('layouts.public-quiz')

@section('portal_label', app()->getLocale() === 'ar' ? 'بوابة الدروس' : __('Video Portal'))
@section('page_title', $playlist->name)

@section('content')
@php
    $isAr = app()->getLocale() === 'ar';
    $itemsCount = $playlist->active_materials_count ?? $playlist->materials->count();
@endphp
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="rounded-2xl sm:rounded-[2rem] border border-slate-200 bg-white p-6 sm:p-8 shadow-xl dark:border-white/10 dark:bg-white/5 dark:shadow-2xl dark:backdrop-blur">
            <div class="flex flex-col gap-5 sm:gap-6 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <p class="text-xs font-black uppercase tracking-[0.2em] text-emerald-600 dark:text-emerald-300">{{ $isAr ? 'قائمة دروس الطالب' : __('Student Playlist') }}</p>
                    <h1 class="mt-2 text-2xl sm:text-4xl font-bold text-slate-900 dark:text-white break-words">{{ $playlist->name }}</h1>
                    <p class="mt-2 sm:mt-3 max-w-2xl text-sm sm:text-base text-slate-600 dark:text-slate-300">
                        {{ $isAr ? 'اكتب رقم موبايل الطالب، ولو الاشتراك أو دفع البلاي ليست مسجل عند المدرس هتظهر لك الفيديوهات فوراً.' : __('Enter the student phone number to access this playlist.') }}
                    </p>
                </div>

                <div class="shrink-0 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 dark:border-white/10 dark:bg-slate-900/50 dark:text-slate-200">
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-slate-500 dark:text-slate-400">{{ $isAr ? 'المادة' : __('Subject') }}</p>
                    <p class="mt-1.5 font-semibold">{{ $playlist->subject?->name }}</p>
                </div>
            </div>

            @if($playlist->description)
                <div class="mt-6 rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600 dark:border-white/10 dark:bg-slate-950/40 dark:text-slate-200">
                    {{ $playlist->description }}
                </div>
            @endif

            <div class="mt-6 grid gap-3 sm:gap-4 sm:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-white/10 dark:bg-slate-900/60">
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $isAr ? 'الصلاحية' : __('Access') }}</p>
                    <p class="mt-1.5 font-semibold text-slate-900 dark:text-white">{{ ucfirst($playlist->access_scope) }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-white/10 dark:bg-slate-900/60">
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $isAr ? 'الدفع' : __('Payment') }}</p>
                    <p class="mt-1.5 font-semibold text-slate-900 dark:text-white">
                        {{ $playlist->requires_payment ? ($isAr ? 'دفع خاص بالقائمة' : 'Playlist payment required') : ($isAr ? 'اشتراك شهري مطلوب' : 'Monthly subscription required') }}
                    </p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-white/10 dark:bg-slate-900/60">
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $isAr ? 'المحتويات' : __('Materials') }}</p>
                    <p class="mt-1.5 font-semibold text-slate-900 dark:text-white">{{ $itemsCount }} {{ $isAr ? 'عنصر' : __('items') }}</p>
                </div>
            </div>

            @if (session('status'))
                <div class="mt-6 rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-400/30 dark:bg-amber-500/10 dark:text-amber-100">
                    {{ session('status') }}
                </div>
            @endif

            <form action="{{ route('student.playlists.verify', $playlist) }}" method="POST" class="mt-8 space-y-4">
                @csrf

                <div>
                    <label for="phone" class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ $isAr ? 'رقم موبايل الطالب' : __('Student Phone Number') }}</label>
                    <input
                        type="text"
                        id="phone"
                        name="phone"
                        value="{{ old('phone') }}"
                        dir="ltr"
                        class="w-full rounded-2xl border border-slate-300 bg-white px-4 py-3 text-slate-900 outline-none placeholder:text-slate-400 focus:border-emerald-500 dark:border-white/10 dark:bg-slate-900/70 dark:text-white dark:placeholder:text-slate-500 dark:focus:border-emerald-400"
                        placeholder="01xxxxxxxxx"
                        required
                    >
                    @error('phone')
                        <p class="mt-2 text-sm text-rose-600 dark:text-rose-300">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="w-full rounded-2xl bg-emerald-600 px-4 py-3 font-semibold text-white transition hover:bg-emerald-500">
                    {{ $isAr ? 'دخول إلى البلاي ليست' : __('Open Playlist') }}
                </button>
            </form>
        </div>
    </div>
@endsection
