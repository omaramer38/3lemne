@extends('layouts.public-quiz')

@section('content')
    <div class="mx-auto max-w-2xl space-y-6">
        <div class="rounded-3xl border border-white/10 bg-white/5 p-8 shadow-2xl backdrop-blur">
            <p class="text-sm uppercase tracking-[0.3em] text-sky-300">{{ __('Public Quiz Link') }}</p>
            <h1 class="mt-3 text-4xl font-bold">{{ $quiz->title }}</h1>
            <p class="mt-3 text-slate-300">{{ $quiz->description ?: __('Enter your mobile number to verify and continue to the quiz.') }}</p>

            <div class="mt-6 grid gap-4 md:grid-cols-3">
                <div class="rounded-2xl border border-white/10 bg-slate-900/60 p-4">
                    <p class="text-xs text-slate-400">{{ __('Subject') }}</p>
                    <p class="mt-2 font-semibold">{{ $quiz->subject->name }}</p>
                </div>
                <div class="rounded-2xl border border-white/10 bg-slate-900/60 p-4">
                    <p class="text-xs text-slate-400">{{ __('Starts') }}</p>
                    <p class="mt-2 font-semibold">{{ $quiz->start_time->format('d M Y H:i') }}</p>
                </div>
                <div class="rounded-2xl border border-white/10 bg-slate-900/60 p-4">
                    <p class="text-xs text-slate-400">{{ __('Duration') }}</p>
                    <p class="mt-2 font-semibold">{{ $quiz->duration_minutes }} {{ __('minutes') }}</p>
                </div>
            </div>

            @if (session('info'))
                <div class="mt-6 rounded-2xl border border-sky-400/30 bg-sky-500/10 px-4 py-3 text-sky-100">
                    {{ session('info') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mt-6 rounded-2xl border border-rose-400/30 bg-rose-500/10 px-4 py-3 text-rose-100">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('public.quizzes.verify', $quiz->public_token) }}" method="POST" class="mt-8 space-y-4">
                @csrf

                <div>
                    <label for="phone" class="mb-2 block text-sm font-medium text-slate-200">{{ __('Student Mobile Number') }}</label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone') }}"
                        class="w-full rounded-2xl border border-white/10 bg-slate-900/70 px-4 py-3 text-white outline-none ring-0 placeholder:text-slate-500 focus:border-sky-400"
                        placeholder="01xxxxxxxxx" required>
                    @error('phone')
                        <p class="mt-2 text-sm text-rose-300">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit"
                    class="w-full rounded-2xl bg-sky-500 px-4 py-3 font-semibold text-slate-950 transition hover:bg-sky-400">
                    {{ __('Enter Quiz') }}
                </button>
            </form>
        </div>
    </div>
@endsection
