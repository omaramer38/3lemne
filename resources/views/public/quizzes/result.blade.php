@extends('layouts.public-quiz')


@section('page_title', $quiz->title)

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">
        @if (!empty($isProcessing))
            <div class="rounded-3xl border border-indigo-200 bg-white p-8 text-center shadow-xl dark:border-white/10 dark:bg-white/5 dark:backdrop-blur">
                <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-100 text-indigo-600 dark:bg-indigo-500/20 dark:text-indigo-300">
                    <svg class="h-7 w-7 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                </div>
                <h1 class="text-2xl font-black text-slate-900 dark:text-white">{{ __('جاري تسجيل إجاباتك...') }}</h1>
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
                    {{ __('تم استلام إجاباتك بنجاح في قائمة الانتظار بسبب ضغط الامتحان، وستظهر نتيجتك تلقائياً خلال ثوانٍ.') }}
                </p>
            </div>
            <script>setTimeout(() => window.location.reload(), 5000);</script>
        @else
        <div class="rounded-3xl border border-white/10 bg-white/5 p-8 text-center backdrop-blur">
            <p class="text-sm uppercase tracking-[0.3em] text-sky-300">{{ __('Quiz Result') }}</p>
            <h1 class="mt-3 text-4xl font-bold">{{ $quiz->title }}</h1>
            <p class="mt-3 text-slate-300">{{ $attempt->student->full_name }}</p>

            @if (session('success') || session('info'))
                <div class="mx-auto mt-6 max-w-2xl rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-slate-100">
                    {{ session('success') ?? session('info') }}
                </div>
            @endif

            @if ($attempt->essay_grading_status === 'pending')
                <div class="mx-auto mt-6 max-w-2xl rounded-2xl border border-amber-500/30 bg-amber-500/10 p-4 text-amber-200">
                    <div class="flex items-center gap-3 justify-center">
                        <svg class="h-5 w-5 animate-spin text-amber-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span class="font-semibold">{{ __('جاري تصحيح الأسئلة المقالية بواسطة الذكاء الاصطناعي... يرجى تحديث الصفحة بعد قليل لمشاهدة نتيجتك النهائية.') }}</span>
                    </div>
                </div>
            @endif

            <div class="mt-8 grid gap-4 md:grid-cols-4">
                <div class="rounded-2xl border border-white/10 bg-slate-900/60 p-4">
                    <p class="text-xs text-slate-400">{{ __('Score') }}</p>
                    <p class="mt-2 text-3xl font-bold text-emerald-300">{{ number_format($attempt->score, 1) }} / {{ number_format($quiz->total_score, 1) }}</p>
                </div>
                <div class="rounded-2xl border border-white/10 bg-slate-900/60 p-4">
                    <p class="text-xs text-slate-400">{{ __('Correct') }}</p>
                    <p class="mt-2 text-3xl font-bold">{{ $attempt->getCorrectAnswersCount() }}/{{ $quiz->questions->count() }}</p>
                </div>
                <div class="rounded-2xl border border-white/10 bg-slate-900/60 p-4">
                    <p class="text-xs text-slate-400">{{ __('Status') }}</p>
                    <p class="mt-2 text-xl font-bold capitalize">{{ __($attempt->status === 'absent' ? 'Did Not Enter' : ($attempt->status === 'timed_out' ? 'Timed Out' : 'Submitted')) }}</p>
                </div>
                <div class="rounded-2xl border border-white/10 bg-slate-900/60 p-4">
                    <p class="text-xs text-slate-400">{{ __('Submitted') }}</p>
                    <p class="mt-2 font-bold">{{ optional($attempt->submitted_at)->format('d M Y H:i') ?: '-' }}</p>
                </div>
            </div>
        </div>

        <div class="space-y-4">
            @foreach ($quiz->questions as $index => $question)
                    @php
                        $questionResponses = $attempt->responses->where('quiz_question_id', $question->id);
                        $selectedOptionIds = $questionResponses->pluck('quiz_option_id')->all();
                    @endphp
                    <section class="rounded-3xl border border-white/10 bg-slate-900/70 p-6">
                        <div class="flex items-center justify-between">
                            <p class="text-sm uppercase tracking-[0.2em] text-slate-400">{{ __('Question') }} {{ $index + 1 }}</p>
                            <p class="text-xs font-medium text-slate-500 bg-white/5 px-2 py-1 rounded-lg">{{ __('Points:') }} {{ number_format($question->points, 1) }}</p>
                        </div>
                        <h2 class="mt-2 text-xl font-semibold">{{ $question->question_text }}</h2>

                        @if ($question->image_path)
                            <div class="mt-4 overflow-hidden rounded-2xl border border-white/10 bg-black/20 p-3">
                                <img src="{{ url('img/' . $question->image_path) }}" alt="Question image"
                                    class="max-h-80 w-full object-contain">
                            </div>
                        @endif

                        @if ($question->isEssay())
                            @php
                                $essayResp = $questionResponses->first();
                            @endphp
                            <div class="mt-4 space-y-4">
                                <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                                    <p class="text-xs font-semibold text-slate-400 mb-1">{{ __('إجابتك:') }}</p>
                                    <p class="text-slate-100 whitespace-pre-line">{{ $essayResp?->text_response ?: __('لم يتم إدخال إجابة') }}</p>
                                </div>

                                @if ($question->model_answer)
                                    <div class="rounded-2xl border border-sky-400/20 bg-sky-500/5 p-4">
                                        <p class="text-xs font-semibold text-sky-300 mb-1">{{ __('الإجابة النموذجية:') }}</p>
                                        <p class="text-slate-200 whitespace-pre-line">{{ $question->model_answer }}</p>
                                    </div>
                                @endif

                                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-white/10 bg-slate-800/50 p-4">
                                    <div>
                                        <p class="text-xs text-slate-400">{{ __('الدرجة المستحقة:') }}</p>
                                        <p class="text-lg font-bold {{ ($essayResp?->score ?? 0) > 0 ? 'text-emerald-300' : 'text-slate-300' }}">
                                            {{ number_format($essayResp?->score ?? 0, 1) }} / {{ number_format($question->points, 1) }}
                                        </p>
                                    </div>

                                    @if ($essayResp?->is_manually_graded)
                                        <span class="rounded-xl bg-purple-500/20 px-3 py-1 text-xs font-semibold text-purple-300 border border-purple-500/30">
                                            ✓ {{ __('تمت مراجعتها واعتمادها من قِبل المعلم') }}
                                        </span>
                                    @elseif ($attempt->essay_grading_status === 'completed')
                                        <span class="rounded-xl bg-emerald-500/20 px-3 py-1 text-xs font-semibold text-emerald-300 border border-emerald-500/30">
                                            🤖 {{ __('تم التصحيح بالذكاء الاصطناعي') }}
                                        </span>
                                    @else
                                        <span class="rounded-xl bg-amber-500/20 px-3 py-1 text-xs font-semibold text-amber-300 border border-amber-500/30">
                                            ⏳ {{ __('قيد التصحيح...') }}
                                        </span>
                                    @endif
                                </div>

                                @if ($essayResp?->ai_feedback)
                                    <div class="rounded-2xl border border-emerald-500/20 bg-emerald-500/5 p-4">
                                        <p class="text-xs font-semibold text-emerald-400 mb-1">🤖 {{ __('ملاحظات وتقييم الإجابة:') }}</p>
                                        <p class="text-sm text-slate-200">{{ $essayResp->ai_feedback }}</p>
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="mt-4 space-y-3">
                                @foreach ($question->options as $option)
                                    @php
                                        $isSelected = in_array($option->id, $selectedOptionIds);
                                        $isCorrect = $option->is_correct;
                                    @endphp
                                    <div class="rounded-2xl border px-4 py-4 {{ $isCorrect ? 'border-emerald-400/50 bg-emerald-500/10' : 'border-white/10 bg-white/5' }} {{ $isSelected && !$isCorrect ? 'border-rose-400/50 bg-rose-500/10' : '' }}">
                                        <div class="flex items-center justify-between gap-4">
                                            <span>{{ $option->option_text }}</span>
                                            <div class="text-sm">
                                                @if ($isSelected && $isCorrect)
                                                    <span class="text-emerald-300">✓ {{ __('Correct') }}</span>
                                                @elseif ($isCorrect)
                                                    <span class="text-emerald-300">{{ __('Correct') }}</span>
                                                @elseif ($isSelected)
                                                    <span class="text-rose-300">{{ __('Your answer') }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </section>
                @endforeach
            </div>
            @endif
    </div>
@endsection
