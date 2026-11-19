@extends('layouts.public-quiz')

@section('content')
    <div class="space-y-6">
        <div class="rounded-3xl border border-white/10 bg-white/5 p-6 backdrop-blur">
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div>
                    <p class="text-sm uppercase tracking-[0.3em] text-sky-300">{{ $quiz->subject->name }}</p>
                    <h1 class="mt-2 text-3xl font-bold">{{ $quiz->title }}</h1>
                    <p class="mt-2 text-slate-300">{{ $attempt->student->full_name }}</p>
                </div>

                <div class="rounded-2xl border border-amber-400/30 bg-amber-500/10 px-5 py-4 text-center">
                    <p class="text-xs uppercase tracking-[0.2em] text-amber-200">{{ __('Time Left') }}</p>
                    <p id="timer" class="mt-2 text-3xl font-bold text-amber-100"></p>
                </div>
            </div>
        </div>

        <form id="quizForm" action="{{ route('public.quizzes.submit', [$quiz->public_token, $attempt->access_token]) }}"
            method="POST" class="space-y-5">
            @csrf

            @foreach ($questions as $index => $question)
                <section class="rounded-3xl border border-white/10 bg-slate-900/70 p-6">
                    <p class="text-sm uppercase tracking-[0.2em] text-slate-400">{{ __('Question') }} {{ $index + 1 }}</p>
                    <h2 class="mt-3 text-xl font-semibold">{{ $question->question_text }}</h2>

                    @if ($question->image_path)
                        <div class="mt-4 overflow-hidden rounded-2xl border border-white/10 bg-black/20 p-3">
                            <img src="{{ url('img/' . $question->image_path) }}" alt="Question image"
                                class="max-h-80 w-full object-contain">
                        </div>
                    @endif

                    @if ($question->isEssay())
                        <div class="mt-5">
                            <label class="block text-sm font-medium text-slate-300 mb-2">{{ __('إجابتك المقالية') }} ({{ $question->points }} {{ __('درجات') }}):</label>
                            <textarea name="text_responses[{{ $question->id }}]" rows="5"
                                placeholder="{{ __('اكتب إجابتك هنا بتفصيل ووضوح...') }}"
                                class="w-full rounded-2xl border border-white/10 bg-white/5 p-4 text-white placeholder-slate-500 focus:border-sky-400 focus:outline-none focus:ring-1 focus:ring-sky-400"></textarea>
                        </div>
                    @else
                        <div class="mt-5 space-y-3">
                            @php
                                $isMultiple = $question->options->where('is_correct', true)->count() > 1;
                            @endphp
                            @foreach ($question->options as $option)
                                <label class="flex cursor-pointer items-center gap-3 rounded-2xl border border-white/10 bg-white/5 px-4 py-4 transition hover:border-sky-400/50 hover:bg-sky-500/10">
                                    @if($isMultiple)
                                        @php
                                            $currentResponse = $responses[$question->id] ?? [];
                                            $checkedArr = is_array($currentResponse) ? $currentResponse : [$currentResponse];
                                        @endphp
                                        <input type="checkbox" name="responses[{{ $question->id }}][]" value="{{ $option->id }}"
                                            {{ in_array($option->id, $checkedArr) ? 'checked' : '' }}
                                            class="premium-checkbox-blue">
                                    @else
                                        <input type="radio" name="responses[{{ $question->id }}]" value="{{ $option->id }}"
                                            {{ ($responses[$question->id] ?? null) == $option->id ? 'checked' : '' }}
                                            class="premium-radio-blue">
                                    @endif
                                    <span>{{ $option->option_text }}</span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endforeach

            <button type="submit"
                class="w-full rounded-2xl bg-emerald-400 px-4 py-4 font-semibold text-slate-950 transition hover:bg-emerald-300">
                {{ __('Submit Answers') }}
            </button>
        </form>
    </div>

    <script>
        let remaining = {{ $secondsRemaining }};
        const timer = document.getElementById('timer');

        function renderTimer() {
            const minutes = String(Math.floor(remaining / 60)).padStart(2, '0');
            const seconds = String(remaining % 60).padStart(2, '0');
            timer.textContent = `${minutes}:${seconds}`;

            if (remaining <= 0) {
                document.getElementById('quizForm').submit();
                return;
            }

            remaining -= 1;
            setTimeout(renderTimer, 1000);
        }

        renderTimer();
    </script>
@endsection
