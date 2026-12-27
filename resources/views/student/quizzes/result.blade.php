@extends('layouts.app')

@section('content')
@php
    $isAr = app()->getLocale() === 'ar';
    $t = fn (string $en, string $ar) => $isAr ? $ar : $en;
    $isAbsent = $attempt->status === 'absent';
    $totalScore = (float) ($quiz->total_score ?? 0);
    if ($totalScore <= 0) {
        $totalScore = (float) $quiz->questions->sum('points');
    }
    $attemptScore = (float) ($attempt->score ?? 0);
    $percentage = $totalScore > 0 ? min(100, (int) round(($attemptScore / $totalScore) * 100)) : 0;
    $durationSeconds = ($attempt->started_at && $attempt->submitted_at)
        ? max(0, $attempt->started_at->diffInSeconds($attempt->submitted_at))
        : null;
    $durationText = null;
    if ($durationSeconds !== null) {
        $mins = intdiv($durationSeconds, 60);
        $secs = $durationSeconds % 60;
        $durationText = $mins > 0
            ? ($isAr ? "{$mins} د {$secs} ث" : "{$mins}m {$secs}s")
            : ($isAr ? "{$secs} ثانية" : "{$secs}s");
    }
    $responsesByQuestion = $attempt->responses->groupBy('quiz_question_id');
    [$backUrl, $backLabel] = match (request('from')) {
        'dashboard-grades' => [route('student.dashboard') . '#grades', $t('Back to Grades', 'العودة لدرجاتي')],
        'dashboard-quizzes' => [route('student.dashboard') . '#quizzes', $t('Back to My Quizzes', 'العودة لكويزاتي')],
        'profile' => [route('student.profile'), $t('Back to Profile', 'العودة لبروفايلي')],
        'subject' => [route('student.subjects.show', $subject), $t('Back to Subject', 'العودة للمادة')],
        default => [route('student.quizzes.list', $subject), $t('Back to Quizzes', 'العودة للكويزات')],
    };
@endphp
<div class="mx-auto max-w-4xl space-y-6 pb-20 px-4">
    {{-- Header with Score --}}
    <div class="surface-card rounded-2xl border border-slate-200 p-6 sm:p-8 dark:border-slate-700">
        <div class="flex items-center justify-between gap-3 mb-4">
            <a href="{{ $backUrl }}"
               class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                <i data-lucide="{{ $isAr ? 'arrow-right' : 'arrow-left' }}" class="h-4 w-4"></i>
                <span>{{ $backLabel }}</span>
            </a>
            <span class="text-sm font-bold text-indigo-700 dark:text-indigo-300 truncate">{{ $quiz->title }}</span>
        </div>

        <div class="text-center">
            @if($isAbsent)
                <div class="inline-flex items-center gap-1.5 rounded-full bg-rose-100 dark:bg-rose-500/20 px-4 py-1.5 text-sm font-bold text-rose-700 dark:text-rose-300 mb-3">
                    <i data-lucide="x-circle" class="h-4 w-4"></i>
                    <span>{{ $t('Absent — Did Not Attempt', 'غائب — لم تحضر الاختبار') }}</span>
                </div>
            @endif

            <p class="app-muted mb-2 text-base font-bold sm:text-lg">{{ $t('Your Score', 'درجتك') }}</p>
            <div class="flex flex-wrap items-center justify-center gap-3 mb-2">
                <p class="app-title text-4xl font-black sm:text-6xl" dir="ltr">
                    {{ number_format($attemptScore, 1) }} / {{ number_format($totalScore, 1) }}
                </p>
                @if($totalScore > 0)
                    <span class="rounded-full px-3 py-1 text-sm font-black {{ $percentage >= 80 ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' : ($percentage >= 50 ? 'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300' : 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300') }}" dir="ltr">
                        {{ $percentage }}%
                    </span>
                @endif
            </div>

            @if(! $isAbsent)
                @if ($percentage >= 80)
                    <p class="text-lg font-bold text-emerald-600 sm:text-xl">{{ $t('Excellent Work! 🎉', 'ممتاز جدًا! 🎉') }}</p>
                @elseif ($percentage >= 60)
                    <p class="text-lg font-bold text-indigo-600 sm:text-xl">{{ $t('Good Job! 👍', 'أحسنت! 👍') }}</p>
                @elseif ($percentage >= 40)
                    <p class="text-lg font-bold text-amber-600 sm:text-xl">{{ $t('Fair Attempt 📚', 'محاولة جيدة 📚') }}</p>
                @else
                    <p class="text-lg font-bold text-rose-600 sm:text-xl">{{ $t('Keep Practicing 📖', 'استمر في المراجعة 📖') }}</p>
                @endif
            @endif

            <div class="mt-6 grid grid-cols-1 gap-3 sm:mt-8 sm:grid-cols-3 sm:gap-4">
                <div class="surface-card-muted rounded-xl p-4">
                    <p class="app-muted text-xs font-semibold sm:text-sm">{{ $t('Correct Answers', 'الإجابات الصحيحة') }}</p>
                    <p class="mt-1 text-2xl font-black text-emerald-600" dir="ltr">
                        {{ $correctCount }} / {{ $totalQuestions }}
                    </p>
                </div>
                <div class="surface-card-muted rounded-xl p-4">
                    <p class="app-muted text-xs font-semibold sm:text-sm">{{ $t('Submitted At', 'وقت التسليم') }}</p>
                    <p class="app-title mt-1 text-sm font-bold" dir="ltr">
                        {{ $attempt->submitted_at?->format('d/m/Y h:i A') ?? '—' }}
                    </p>
                </div>
                <div class="surface-card-muted rounded-xl p-4">
                    <p class="app-muted text-xs font-semibold sm:text-sm">{{ $t('Duration', 'المدة المستغرقة') }}</p>
                    <p class="app-title mt-1 text-xl font-black">
                        {{ $durationText ?? '—' }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Anti-Cheat Notice when quiz window is still open --}}
    @if(! $canRevealAnswers)
        <div class="rounded-2xl border border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10 p-4 flex items-start gap-3">
            <i data-lucide="shield-alert" class="w-5 h-5 text-amber-600 dark:text-amber-300 shrink-0 mt-0.5"></i>
            <div class="text-sm text-amber-800 dark:text-amber-200">
                <p class="font-bold">{{ $t('Correct answers are hidden until the quiz ends', 'الإجابات الصحيحة مخفية حتى انتهاء وقت الاختبار') }}</p>
                <p class="text-xs mt-0.5 opacity-90">
                    @php $unlockAt = $revealAfter ?? $timing?->end_time; @endphp
                    @if($unlockAt)
                        {{ $t('You can review model answers after', 'يمكنك مراجعة الإجابات النموذجية بعد') }}
                        <strong dir="ltr">{{ $unlockAt->format('d/m/Y h:i A') }}</strong>.
                    @else
                        {{ $t('To protect exam integrity, model answers appear after the deadline.', 'لضمان نزاهة الاختبار، ستظهر الإجابات النموذجية بعد انتهاء الموعد.') }}
                    @endif
                </p>
            </div>
        </div>
    @endif

    {{-- Pending AI Essay Grading Banner --}}
    @if($attempt->essay_grading_status === 'pending')
        <div class="rounded-2xl border border-indigo-200 dark:border-indigo-500/30 bg-indigo-50 dark:bg-indigo-500/10 p-4 flex items-start gap-3">
            <i data-lucide="sparkles" class="w-5 h-5 text-indigo-600 dark:text-indigo-300 shrink-0 mt-0.5"></i>
            <p class="text-sm text-indigo-800 dark:text-indigo-200 font-semibold">
                {{ $t('Essay questions are currently being graded. Your final score will update automatically once finished.', 'جاري تصحيح الأسئلة المقالية الآن. ستتحدث درجتك النهائية تلقائياً فور الانتهاء.') }}
            </p>
        </div>
    @endif

    {{-- Questions Review --}}
    <div class="space-y-4">
        <h2 class="app-title text-xl font-black sm:text-2xl">{{ $t('Answer Review', 'مراجعة الإجابات') }}</h2>

        @forelse ($quiz->questions as $index => $question)
            @php
                $questionResponses = $responsesByQuestion->get($question->id) ?? collect();
                $selectedOptionIds = $questionResponses->pluck('quiz_option_id')->filter()->map(fn ($id) => (int) $id)->all();
                $essayResponse = $questionResponses->first();
                $questionScore = $scoringResults->get($question->id);
                $isQuestionCorrect = (bool) ($questionScore?->is_correct ?? false);
                $isPartial = (bool) ($questionScore?->is_partially_correct ?? false);
                $earnedPoints = (float) ($questionScore?->earned_points ?? 0);
                $maxPoints = (float) ($question->points ?? 0);
                $isEssay = $question->type === 'essay';
                $hasEssayAnswer = $isEssay && $essayResponse && trim((string) $essayResponse->text_response) !== '';
                $isSkipped = $isEssay ? ! $hasEssayAnswer : empty($selectedOptionIds);
            @endphp
            <div class="surface-card space-y-4 rounded-2xl border border-slate-200 p-5 sm:p-6 dark:border-slate-700">
                {{-- Question Header --}}
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2 mb-2">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold">
                                {{ $isAr ? 'سؤال ' . ($index + 1) : 'Q' . ($index + 1) }}
                            </span>
                            @if($isEssay)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-indigo-50 dark:bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 text-[11px] font-bold">
                                    {{ $t('Essay', 'مقالي') }}
                                </span>
                            @endif
                        </div>
                        <p class="app-title text-base font-bold sm:text-lg text-start">
                            {{ $question->question_text }}
                        </p>
                        @if($question->image_path)
                            <div class="mt-3">
                                <img src="{{ url('img/' . $question->image_path) }}"
                                     alt="{{ $t('Question image', 'صورة السؤال') }}"
                                     loading="lazy"
                                     class="max-h-64 rounded-xl border border-slate-200 dark:border-slate-700 object-contain">
                            </div>
                        @endif
                    </div>

                    <div class="shrink-0 text-end">
                        @if(! $canRevealAnswers && ! $isAbsent)
                            <p class="text-xs font-bold mb-1 app-muted" dir="ltr">
                                {{ number_format($maxPoints, 1) }} {{ $t('pts', 'درجة') }}
                            </p>
                            @if($isSkipped)
                                <div class="flex items-center justify-end gap-1 text-slate-400">
                                    <i data-lucide="minus-circle" class="h-4 w-4"></i>
                                    <p class="text-xs font-bold">{{ $t('Skipped', 'متروك') }}</p>
                                </div>
                            @else
                                <div class="flex items-center justify-end gap-1 text-indigo-600 dark:text-indigo-300">
                                    <i data-lucide="check" class="h-4 w-4"></i>
                                    <p class="text-xs font-bold">{{ $t('Recorded', 'تم التسجيل') }}</p>
                                </div>
                            @endif
                        @elseif($isAbsent)
                            <div class="flex items-center justify-end gap-1 text-rose-500">
                                <i data-lucide="x-circle" class="h-4 w-4"></i>
                                <p class="text-xs font-bold">{{ $t('Absent', 'غائب') }}</p>
                            </div>
                        @else
                            <p class="text-xs font-bold mb-1 {{ $isQuestionCorrect ? 'text-emerald-600' : ($isPartial ? 'text-amber-600' : 'app-muted') }}" dir="ltr">
                                {{ number_format($earnedPoints, 1) }} / {{ number_format($maxPoints, 1) }}
                            </p>
                            @if ($isQuestionCorrect)
                                <div class="flex items-center justify-end gap-1 text-emerald-600">
                                    <i data-lucide="check-circle" class="h-4 w-4"></i>
                                    <p class="text-xs font-bold">{{ $t('Correct', 'صحيح') }}</p>
                                </div>
                            @elseif ($isPartial)
                                <div class="flex items-center justify-end gap-1 text-amber-600">
                                    <i data-lucide="alert-circle" class="h-4 w-4"></i>
                                    <p class="text-xs font-bold">{{ $t('Partial', 'صحيح جزئياً') }}</p>
                                </div>
                            @elseif ($isSkipped)
                                <div class="flex items-center justify-end gap-1 text-slate-400">
                                    <i data-lucide="minus-circle" class="h-4 w-4"></i>
                                    <p class="text-xs font-bold">{{ $t('Skipped', 'متروك') }}</p>
                                </div>
                            @elseif ($isEssay && $attempt->essay_grading_status === 'pending')
                                <div class="flex items-center justify-end gap-1 text-indigo-600">
                                    <i data-lucide="clock" class="h-4 w-4"></i>
                                    <p class="text-xs font-bold">{{ $t('Grading', 'قيد التصحيح') }}</p>
                                </div>
                            @else
                                <div class="flex items-center justify-end gap-1 text-rose-600">
                                    <i data-lucide="x-circle" class="h-4 w-4"></i>
                                    <p class="text-xs font-bold">{{ $t('Incorrect', 'خطأ') }}</p>
                                </div>
                            @endif
                        @endif
                    </div>
                </div>

                @if($isEssay)
                    <div class="space-y-3">
                        @if(! $isAbsent || $hasEssayAnswer)
                            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 p-4">
                                <p class="text-xs font-bold app-muted mb-1">{{ $t('Your Answer', 'إجابتك:') }}</p>
                                <p class="text-sm app-title whitespace-pre-line">{{ $hasEssayAnswer ? $essayResponse->text_response : $t("You didn't answer this question", 'لم تقم بالإجابة على هذا السؤال') }}</p>
                            </div>
                        @endif

                        @if($canRevealAnswers && $essayResponse && $essayResponse->ai_feedback)
                            <div class="rounded-xl border border-indigo-200 dark:border-indigo-500/30 bg-indigo-50/60 dark:bg-indigo-500/10 p-4">
                                <p class="text-xs font-bold text-indigo-700 dark:text-indigo-300 mb-1">
                                    {{ $essayResponse->is_manually_graded ? $t('Teacher Feedback', 'ملاحظات المعلم:') : $t('Grading Feedback', 'ملاحظات التصحيح:') }}
                                </p>
                                <p class="text-sm app-title whitespace-pre-line">{{ $essayResponse->ai_feedback }}</p>
                            </div>
                        @endif

                        @if($canRevealAnswers && $question->model_answer)
                            <div class="rounded-xl border border-emerald-200 dark:border-emerald-500/30 bg-emerald-50/70 dark:bg-emerald-500/10 p-4">
                                <p class="text-xs font-bold text-emerald-700 dark:text-emerald-300 mb-1">{{ $t('Model Answer', 'الإجابة النموذجية:') }}</p>
                                <p class="text-sm app-title whitespace-pre-line">{{ $question->model_answer }}</p>
                            </div>
                        @endif
                    </div>
                @else
                    {{-- Multiple Choice Options --}}
                    <div class="space-y-2">
                        @foreach ($question->options as $option)
                            @php
                                $studentSelected = in_array((int) $option->id, $selectedOptionIds, true);
                                $isCorrectOption = (bool) $option->is_correct;
                            @endphp

                            @if (! $canRevealAnswers)
                                @if ($studentSelected)
                                    <div class="flex items-start gap-3 rounded-xl border border-indigo-200 bg-indigo-50 p-4 ring-1 ring-indigo-200 dark:border-indigo-500/40 dark:bg-indigo-500/15">
                                        <i data-lucide="check-circle" class="mt-0.5 h-5 w-5 shrink-0 text-indigo-600"></i>
                                        <div class="flex-1">
                                            <p class="font-medium text-slate-700 dark:text-slate-100">{{ $option->option_text }}</p>
                                            <p class="mt-1 text-xs font-semibold text-indigo-700 dark:text-indigo-300">{{ $t('Your Recorded Answer', 'إجابتك المسجّلة') }}</p>
                                        </div>
                                    </div>
                                @else
                                    <div class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/50">
                                        <i data-lucide="circle" class="mt-0.5 h-5 w-5 shrink-0 text-slate-400"></i>
                                        <p class="app-muted">{{ $option->option_text }}</p>
                                    </div>
                                @endif
                            @elseif ($isCorrectOption && ! $studentSelected)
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
                            @elseif ($studentSelected && ! $isCorrectOption)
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

                        @if ($isSkipped && ! $isAbsent)
                            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                                <p class="text-sm font-semibold">ⓘ {{ $t("You didn't answer this question", 'لم تقم بالإجابة على هذا السؤال') }}</p>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        @empty
            <div class="surface-card-muted rounded-2xl border border-slate-200 p-8 text-center dark:border-slate-700">
                <p class="app-muted">{{ $t('No questions to review', 'لا توجد أسئلة للمراجعة') }}</p>
            </div>
        @endforelse
    </div>
</div>
@endsection
