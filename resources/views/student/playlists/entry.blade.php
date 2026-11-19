@extends('layouts.public-quiz')

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="rounded-[2rem] border border-white/10 bg-white/5 p-8 shadow-2xl backdrop-blur">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <p class="text-sm uppercase tracking-[0.3em] text-emerald-300">Student Playlist</p>
                    <h1 class="mt-3 text-4xl font-bold text-white">{{ $playlist->name }}</h1>
                    <p class="mt-3 max-w-2xl text-slate-300">اكتب رقم موبايل الطالب، ولو الاشتراك أو دفع البلاي ليست مسجل عند المدرس هتظهر لك الفيديوهات فوراً.</p>
                </div>

                <div class="rounded-2xl border border-white/10 bg-slate-900/50 px-4 py-3 text-sm text-slate-200">
                    <p class="text-xs uppercase tracking-[0.25em] text-slate-400">Subject</p>
                    <p class="mt-2 font-semibold">{{ $playlist->subject->name }}</p>
                </div>
            </div>

            @if($playlist->description)
                <div class="mt-6 rounded-2xl border border-white/10 bg-slate-950/40 p-4 text-slate-200">
                    {{ $playlist->description }}
                </div>
            @endif

            <div class="mt-6 grid gap-4 md:grid-cols-3">
                <div class="rounded-2xl border border-white/10 bg-slate-900/60 p-4">
                    <p class="text-xs text-slate-400">Access</p>
                    <p class="mt-2 font-semibold text-white">{{ ucfirst($playlist->access_scope) }}</p>
                </div>
                <div class="rounded-2xl border border-white/10 bg-slate-900/60 p-4">
                    <p class="text-xs text-slate-400">Payment</p>
                    <p class="mt-2 font-semibold text-white">{{ $playlist->requires_payment ? 'Playlist payment required' : 'Monthly subscription required' }}</p>
                </div>
                <div class="rounded-2xl border border-white/10 bg-slate-900/60 p-4">
                    <p class="text-xs text-slate-400">Materials</p>
                    <p class="mt-2 font-semibold text-white">{{ $playlist->materials->count() }} items</p>
                </div>
            </div>

            @if (session('status'))
                <div class="mt-6 rounded-2xl border border-amber-400/30 bg-amber-500/10 px-4 py-3 text-amber-100">
                    {{ session('status') }}
                </div>
            @endif

            <form action="{{ route('student.playlists.verify', $playlist) }}" method="POST" class="mt-8 space-y-4">
                @csrf

                <div>
                    <label for="phone" class="mb-2 block text-sm font-medium text-slate-200">رقم موبايل الطالب</label>
                    <input
                        type="text"
                        id="phone"
                        name="phone"
                        value="{{ old('phone') }}"
                        class="w-full rounded-2xl border border-white/10 bg-slate-900/70 px-4 py-3 text-white outline-none placeholder:text-slate-500 focus:border-emerald-400"
                        placeholder="01xxxxxxxxx"
                        required
                    >
                    @error('phone')
                        <p class="mt-2 text-sm text-rose-300">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="w-full rounded-2xl bg-emerald-600 px-4 py-3 font-semibold text-white transition hover:bg-emerald-500">
                    دخول إلى البلاي ليست
                </button>
            </form>
        </div>
    </div>
@endsection
