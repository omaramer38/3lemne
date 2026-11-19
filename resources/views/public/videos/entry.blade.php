@extends('layouts.public-quiz')

@section('content')
    <div class="mx-auto max-w-2xl space-y-6">
        <div class="rounded-3xl border border-white/10 bg-white/5 p-8 shadow-2xl backdrop-blur">
            <p class="text-sm uppercase tracking-[0.3em] text-red-400">{{ __('Exclusive Video') }}</p>
            <h1 class="mt-3 text-4xl font-bold">{{ $material->name }}</h1>
            <p class="mt-3 text-slate-300">{{ __('Enter your mobile number to verify your identity and confirm your subscription before watching the video.') }}</p>

            <div class="mt-6 grid gap-4 md:grid-cols-2">
                <div class="rounded-2xl border border-white/10 bg-slate-900/60 p-4">
                    <p class="text-xs text-slate-400">{{ __('Subject') }}</p>
                    <p class="mt-2 font-semibold">{{ $material->subject->name }}</p>
                </div>
                <div class="rounded-2xl border border-white/10 bg-slate-900/60 p-4">
                    <p class="text-xs text-slate-400">{{ __('Uploaded') }}</p>
                    <p class="mt-2 font-semibold">{{ $material->created_at->format('d M Y') }}</p>
                </div>
            </div>

            @if (session('info'))
                <div class="mt-6 rounded-2xl border border-sky-400/30 bg-sky-500/10 px-4 py-3 text-sky-100">
                    {{ session('info') }}
                </div>
            @endif

            <form action="{{ route('public.videos.verify', $material->public_token) }}" method="POST" class="mt-8 space-y-4">
                @csrf

                <div>
                    <label for="phone" class="mb-2 block text-sm font-medium text-slate-200">{{ __('Student Mobile Number') }}</label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone') }}"
                        class="w-full rounded-2xl border border-white/10 bg-slate-900/70 px-4 py-3 text-white outline-none ring-0 placeholder:text-slate-500 focus:border-red-400"
                        placeholder="01xxxxxxxxx" required>
                    @error('phone')
                        <p class="mt-2 text-sm text-rose-300">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit"
                    class="w-full rounded-2xl bg-red-600 px-4 py-3 font-semibold text-white transition hover:bg-red-500">
                    {{ __('Watch Video') }}
                </button>
            </form>
        </div>
    </div>
@endsection
