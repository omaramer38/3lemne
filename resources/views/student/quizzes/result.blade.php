@extends('layouts.app')

@section('content')
@php
    $t = fn (string $en, string $ar) => app()->getLocale() === 'ar' ? $ar : $en;
@endphp
    <div class="mx-auto max-w-4xl space-y-6 pb-20">
        {{-- Floating Back Button (always visible while scrolling, even on 200-question quizzes) --}}
        <a href="{{ route('student.quizzes.list', $subject) }}"
           class="fixed bottom-5 end-5 z-30 inline-flex items-center gap-2 rounded-full bg-indigo-600 px-5 py-3 text-xs font-black text-white shadow-xl shadow-indigo-600/35 transition hover:bg-indigo-700 sm:text-sm">
            <i data-lucide="{{ app()->getLocale() === 'ar' ? 'arrow-right' : 'arrow-left' }}" class="h-4 w-4"></i>
            <span>{{ $t('Back to Quizzes', 'العودة للكويزات') }}</span>
        </a>

        {{-- Header with Score --}}
        <div class="surface-card rounded-2xl border border-slate-200 p-6 sm:p-8 dark:border-slate-700">
            <div class="text-center">
                <p class="app-muted mb-2 text-base font-bold sm:text-lg">{{ $t('Your Score', 'درجتك') }}</p>
                <p class="app-title mb-2 text-4xl font-black sm:text-6xl" dir="ltr">
                    {{ number_format($attempt->score, 1) }} / {{ number_format($quiz->total_score, 1) }}
                </p>
                @php
                    $percentage = $quiz->total_score > 0 ? min(($attempt->score / $quiz->total_score) * 100, 100) : 0;
                @endphp
                @if ($percentage >= 80)
                    <p class="text-lg font-bold text-emerald-600 sm:text-xl">{{ $t('Excellent Work! 🎉', 'ممتاز جدًا! 🎉') }}</p>
                @elseif ($percentage >= 60)
                    <p class="text-lg font-bold text-blue-600 sm:text-xl">{{ $t('Good Job! 👍', 'أحسنت! 👍') }}</p>
                @elseif ($percentage >= 40)
                    <p class="text-lg font-bold text-amber-600 sm:text-xl">{{ $t('Fair Attempt 📚', 'محاولة جيدة 📚') }}</p>
                @else
                    <p class="text-lg font-bold text-rose-600 sm:text-xl">{{ $t('Keep Practicing 📖', 'استمر في المراجعة 📖') }}</p>
                @endif

                <div class="mt-6 grid grid-cols-1 gap-3 sm:mt-8 sm:grid-cols-3 sm:gap-4">
                    <div class="surface-card-muted rounded-xl p-4">
                        <p class="app-muted text-xs font-semibold sm:text-sm">{{ $t('Correct Answers', 'الإجابات الصحيحة') }}</p>
                        <p class="mt-1 text-2xl font-black text-emerald-600" dir="ltr">
                            {{ $attempt->getCorrectAnswersCount() }}/{{ $quiz->questions()->count() }}
                        </p>
                    </div>
                    <div class="surface-card-muted rounded-xl p-4">
                        <p class="app-muted text-xs font-semibold sm:text-sm">{{ $t('Submitted At', 'وقت التسليم') }}</p>
                        <p class="app-title mt-1 text-sm font-bold" dir="ltr">
                            {{ $attempt->submitted_at->format('d/m/Y H:i') }}
                        </p>
                    </div>
                    <div class="surface-card-muted rounded-xl p-4">
                        <p class="app-muted text-xs font-semibold sm:text-sm">{{ $t('Duration', 'المدة المستغرقة') }}</p>
                        <p class="app-title mt-1 text-2xl font-black">
                            @php
                                $durationSeconds = $attempt->started_at->diffInSeconds($attempt->submitted_at);
                            @endphp
                            {{ round($durationSeconds / 60, 1) }} {{ $t('min', 'دقيقة') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Questions Review --}}
        <div class="space-y-4">
            <h2 class="app-title text-xl font-black sm:text-2xl">{{ $t('Answer Review', 'مراجعة الإجابات') }}</h2>

            @php
                $scoringResults = $attempt->questionScoringResults()->keyBy('question_id');
            @endphp

            @forelse ($quiz->questions as $index => $question)
                @php
                    $questionResponses = $attempt->responses->where('quiz_question_id', $question->id);
                    $selectedOptionIds = $questionResponses->pluck('quiz_option_id')->all();
                    $questionScore = $scoringResults->get($question->id);
                    $isQuestionCorrect = (bool) ($questionScore?->is_correct ?? false);
                @endphp
                <div class="surface-card space-y-4 rounded-2xl border border-slate-200 p-5 sm:p-6 dark:border-slate-700">
                    {{-- Question --}}
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="app-title text-base font-bold sm:text-lg">
                                Q{{ $index + 1 }}: {{ $question->question_text }}
                            </p>
                        </div>
                        <div class="shrink-0 text-end">
                            <p class="app-muted mb-1 text-xs" dir="ltr">{{ number_format($question->points, 1) }} {{ $t('pts', 'درجة') }}</p>
                            @if ($isQuestionCorrect)
                                <div class="flex items-center gap-1.5 text-emerald-600">
                                    <i data-lucide="check-circle" class="h-5 w-5"></i>
                                    <p class="text-sm font-bold">{{ $t('Correct', 'صحيح') }}</p>
                                </div>
                            @elseif (empty($selectedOptionIds))
                                <div class="flex items-center gap-1.5 text-slate-400">
                                    <i data-lucide="minus-circle" class="h-5 w-5"></i>
                                    <p class="text-sm font-bold">{{ $t('Skipped', 'متروك') }}</p>
                                </div>
                            @else
                                <div class="flex items-center gap-1.5 text-rose-600">
                                    <i data-lucide="x-circle" class="h-5 w-5"></i>
                                    <p class="text-sm font-bold">{{ $t('Incorrect', 'خطأ') }}</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Options --}}
                    <div class="space-y-2">
                        @foreach ($question->options as $optionIndex => $option)
                            @php
                                $studentSelected = in_array($option->id, $selectedOptionIds);
                                $isCorrectOption = $option->is_correct;
                            @endphp

                            @if ($isCorrectOption && !$studentSelected)
                                <div class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-500/30 dark:bg-emerald-500/10">
                                    <i data-lucide="check-circle" class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600"></i>
                                    <div class="flex-1">
                                        <p class="text-slate-700 dark:text-slate-200">{{ $option->option_text }}</p>
                                        <p class="mt-1 text-xs font-semibold text-emerald-700 dark:text-emerald-300">✓ {{ $t('Correct Answer', 'الإجابة الصحيحة') }}</p>
                                    </div>
                                </div>
                            @elseif ($studentSelected && $isCorrectOption)
                                <div class="flex items-start gap-3 rounded-xl border border-emerald-300 bg-emerald-50 p-4 ring-2 ring-emerald-300 dark:border-emerald-500/40 dark:bg-emerald-500/15">
                                    <i data-lucide="check-circle" class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600"></i>
                                    <div class="flex-1">
                                        <p class="font-medium text-slate-700 dark:text-slate-100">{{ $option->option_text }}</p>
                                        <p class="mt-1 text-xs font-semibold text-emerald-700 dark:text-emerald-300">✓ {{ $t('Your Answer (Correct)', 'إجابتك (صحيحة)') }}</p>
                                    </div>
                                </div>
                            @elseif ($studentSelected && !$isCorrectOption)
                                <div class="flex items-start gap-3 rounded-xl border border-rose-300 bg-rose-50 p-4 ring-2 ring-rose-300 dark:border-rose-500/40 dark:bg-rose-500/15">
                                    <i data-lucide="x-circle" class="mt-0.5 h-5 w-5 shrink-0 text-rose-600"></i>
                                    <div class="flex-1">
                                        <p class="font-medium text-slate-700 dark:text-slate-100">{{ $option->option_text }}</p>
                                        <p class="mt-1 text-xs font-semibold text-rose-700 dark:text-rose-300">✗ {{ $t('Your Answer (Incorrect)', 'إجابتك (خطأ)') }}</p>
                                    </div>
                                </div>
                            @else
                                <div class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/50">
                                    <i data-lucide="circle" class="mt-0.5 h-5 w-5 shrink-0 text-slate-400"></i>
                                    <p class="app-muted">{{ $option->option_text }}</p>
                                </div>
                            @endif
                        @endforeach

                        @if (empty($selectedOptionIds))
                            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                                <p class="text-sm font-semibold">ⓘ {{ $t("You didn't answer this question", 'لم تقم بالإجابة على هذا السؤال') }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="surface-card-muted rounded-2xl border border-slate-200 p-8 text-center dark:border-slate-700">
                    <p class="app-muted">{{ $t('No questions to review', 'لا توجد أسئلة للمراجعة') }}</p>
                </div>
            @endforelse
        </div>
    </div>
@endsection
