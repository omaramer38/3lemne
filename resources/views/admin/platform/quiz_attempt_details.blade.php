@extends('layouts.admin')

@section('content')
    @php
        $formattedMaxScore = $maxScore > 0 ? rtrim(rtrim(number_format($maxScore, 2, '.', ''), '0'), '.') : '—';
        $hasScore = $attempt->score !== null;
        $scoreValue = $hasScore ? (float) $attempt->score : null;
        $percentage = ($hasScore && $maxScore > 0) ? round(($scoreValue / $maxScore) * 100, 1) : null;
        $isPassed = $hasScore && $maxScore > 0 && $scoreValue >= ($maxScore / 2);

        $solvingTimeText = '—';
        if ($attempt->started_at && $attempt->submitted_at) {
            $seconds = max(0, $attempt->started_at->diffInSeconds($attempt->submitted_at));
            $minutes = (int) round($seconds / 60);
            $solvingTimeText = $minutes < 1 ? __('Less than a minute') : ($minutes . ' ' . __('min'));
        }
    @endphp

    <div class="space-y-6 animate-in fade-in duration-500">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-start gap-3.5 min-w-0">
                <a href="{{ route('admin.platform.quizzes.show', $quiz) }}"
                    class="p-3 rounded-2xl app-soft hover:text-indigo-600 transition-premium shrink-0"
                    style="background: var(--surface-card, #ffffff); border: 1px solid var(--border-primary);"
                    title="{{ __('Back') }}" aria-label="{{ __('Back') }}">
                    <i data-lucide="arrow-right" class="w-5 h-5"></i>
                </a>
                <div class="min-w-0">
                    <h1 class="app-title text-2xl sm:text-3xl font-black tracking-tight">{{ __('Student Answer Details') }}</h1>
                    <p class="app-muted text-xs sm:text-sm font-medium mt-1">
                        <span>{{ __('Student:') }}</span>
                        <span class="font-bold text-indigo-600 dark:text-indigo-400">{{ $attempt->student?->full_name ?? __('Deleted Student') }}</span>
                        <span> · </span>
                        <span>{{ __('Quiz:') }} <strong class="app-title">{{ $quiz->title }}</strong></span>
                    </p>
                </div>
            </div>
        </div>

        <!-- Summary Stats -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div class="premium-card p-5 text-center">
                <p class="app-soft text-[11px] font-bold mb-2">{{ __('Final Score') }}</p>
                @if($hasScore)
                    <div class="flex items-baseline justify-center gap-1.5" dir="ltr">
                        <span class="text-3xl font-black {{ $isPassed ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                            {{ number_format($scoreValue, 2) }}
                        </span>
                        <span class="text-sm app-soft font-bold">/ {{ $formattedMaxScore }}</span>
                    </div>
                @else
                    <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-bold bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                        {{ __('Pending Grading') }}
                    </span>
                @endif
            </div>

            <div class="premium-card p-5 text-center">
                <p class="app-soft text-[11px] font-bold mb-2">{{ __('Percentage') }}</p>
                <p class="app-title text-3xl font-black" dir="ltr">
                    {{ $percentage !== null ? $percentage . '%' : '—' }}
                </p>
            </div>

            <div class="premium-card p-5 text-center">
                <p class="app-soft text-[11px] font-bold mb-2">{{ __('Correct Answers') }}</p>
                <div class="flex items-baseline justify-center gap-1.5" dir="ltr">
                    <span class="text-3xl font-black text-emerald-600 dark:text-emerald-400">{{ $correctAnswersCount }}</span>
                    <span class="text-sm app-soft font-bold">/ {{ $questions->count() }}</span>
                </div>
            </div>

            <div class="premium-card p-5 text-center">
                <p class="app-soft text-[11px] font-bold mb-2">{{ __('Solving Time') }}</p>
                <p class="text-2xl font-black text-blue-600 dark:text-blue-400">
                    {{ $solvingTimeText }}
                </p>
            </div>
        </div>

        <!-- Questions List -->
        <div class="space-y-5">
            @foreach($questions as $index => $question)
                @php
                    $questionResponses = $responsesByQuestion->get($question->id, collect());
                    $scoring = $scoringByQuestion->get($question->id);
                    $isEssay = ($question->type ?? 'multiple_choice') === 'essay';

                    $selectedOptionIds = $questionResponses
                        ->pluck('quiz_option_id')
                        ->filter()
                        ->map(fn ($id) => (int) $id)
                        ->all();

                    $essayResponse = $isEssay ? $questionResponses->first() : null;
                    $hasEssayText = $essayResponse && trim((string) ($essayResponse->text_response ?? '')) !== '';
                    $skipped = $isEssay ? !$hasEssayText : empty($selectedOptionIds);
                    $isCorrect = (bool) ($scoring?->is_correct ?? false);
                    $earnedPoints = (float) ($scoring?->earned_points ?? 0);
                    $maxPoints = (float) ($question->points ?? 0);
                    $isPendingEssay = $isEssay && $hasEssayText && $essayResponse->score === null;
                    $isPartialEssay = $isEssay && $hasEssayText && $essayResponse->score !== null && $earnedPoints > 0 && $earnedPoints < $maxPoints;

                    if ($skipped) {
                        $badgeClass = 'bg-amber-100 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300';
                        $badgeText = __('Skipped');
                        $indexBg = 'bg-amber-500';
                    } elseif ($isPendingEssay) {
                        $badgeClass = 'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300';
                        $badgeText = __('Pending Grading');
                        $indexBg = 'bg-indigo-500';
                    } elseif ($isPartialEssay) {
                        $badgeClass = 'bg-amber-100 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300';
                        $badgeText = __('Partial Credit');
                        $indexBg = 'bg-amber-500';
                    } elseif ($isCorrect) {
                        $badgeClass = 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400';
                        $badgeText = __('Correct Answer');
                        $indexBg = 'bg-emerald-500';
                    } else {
                        $badgeClass = 'bg-rose-100 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400';
                        $badgeText = __('Incorrect Answer');
                        $indexBg = 'bg-rose-500';
                    }
                @endphp

                <div class="premium-card overflow-hidden">
                    <div class="p-5 sm:p-7 space-y-5">
                        <div class="flex items-start gap-3.5">
                            <span class="shrink-0 w-9 h-9 {{ $indexBg }} text-white rounded-xl flex items-center justify-center font-black text-sm shadow-sm">
                                {{ $index + 1 }}
                            </span>
                            <div class="flex-1 min-w-0 space-y-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="app-title text-base sm:text-lg font-bold leading-relaxed">
                                        {{ $question->question_text }}
                                    </h3>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $badgeClass }}">
                                        {{ $badgeText }}
                                    </span>
                                    @if($maxPoints > 0)
                                        <span class="app-soft text-xs font-bold" dir="ltr">
                                            ({{ $isPendingEssay ? '—' : rtrim(rtrim(number_format($earnedPoints, 2, '.', ''), '0'), '.') }} / {{ rtrim(rtrim(number_format($maxPoints, 2, '.', ''), '0'), '.') }})
                                        </span>
                                    @endif
                                </div>

                                @if($question->image_path)
                                    <div class="rounded-2xl overflow-hidden max-w-md shadow-sm" style="border: 1px solid var(--border-primary);">
                                        <img src="{{ url('img/' . ltrim($question->image_path, '/')) }}" alt="Question Image" class="w-full h-auto">
                                    </div>
                                @endif
                            </div>
                        </div>

                        @if($isEssay)
                            <div class="rounded-2xl p-4 space-y-2" style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
                                <p class="app-soft text-[11px] font-bold">{{ __('Student Choice') }}</p>
                                @if($hasEssayText)
                                    <p class="app-title text-sm font-medium whitespace-pre-line leading-relaxed">{{ $essayResponse->text_response }}</p>
                                @else
                                    <p class="app-soft text-xs font-bold italic">{{ __('No essay answer submitted.') }}</p>
                                @endif
                            </div>
                            @if(!empty($essayResponse?->ai_feedback))
                                <div class="rounded-2xl p-4 bg-indigo-50/70 dark:bg-indigo-500/10" style="border: 1px solid color-mix(in srgb, #6366f1 20%, transparent);">
                                    <p class="text-[11px] font-bold text-indigo-600 dark:text-indigo-300 mb-1">{{ __('AI Feedback') }}</p>
                                    <p class="app-muted text-xs sm:text-sm leading-relaxed">{{ $essayResponse->ai_feedback }}</p>
                                </div>
                            @endif
                        @else
                            <div class="grid gap-2.5">
                                @foreach($question->options as $option)
                                    @php
                                        $isStudentChoice = in_array((int) $option->id, $selectedOptionIds, true);
                                        $isCorrectOption = (bool) $option->is_correct;

                                        $optionClass = 'app-muted';
                                        $optionStyle = 'background: var(--surface-muted); border: 1px solid var(--border-primary);';
                                        if ($isStudentChoice && $isCorrectOption) {
                                            $optionClass = 'text-emerald-800 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-500/10';
                                            $optionStyle = 'border: 1px solid #34d399;';
                                        } elseif ($isStudentChoice && !$isCorrectOption) {
                                            $optionClass = 'text-rose-800 dark:text-rose-300 bg-rose-50 dark:bg-rose-500/10';
                                            $optionStyle = 'border: 1px solid #fb7185;';
                                        } elseif ($isCorrectOption) {
                                            $optionClass = 'text-emerald-700 dark:text-emerald-400 bg-emerald-50/60 dark:bg-emerald-500/5';
                                            $optionStyle = 'border: 1px dashed #34d399;';
                                        }
                                    @endphp
                                    <div class="flex items-center justify-between gap-3 p-3.5 rounded-2xl {{ $optionClass }}" style="{{ $optionStyle }}">
                                        <div class="flex items-center gap-3 min-w-0">
                                            @if($isStudentChoice)
                                                <div class="w-6 h-6 shrink-0 rounded-full {{ $isCorrectOption ? 'bg-emerald-500' : 'bg-rose-500' }} text-white flex items-center justify-center shadow-sm">
                                                    <i data-lucide="{{ $isCorrectOption ? 'check' : 'x' }}" class="w-4 h-4"></i>
                                                </div>
                                            @elseif($isCorrectOption)
                                                <div class="w-6 h-6 shrink-0 rounded-full bg-emerald-100 dark:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                                                    <i data-lucide="check" class="w-4 h-4"></i>
                                                </div>
                                            @else
                                                <div class="w-6 h-6 shrink-0 rounded-full bg-slate-200 dark:bg-slate-700 app-soft flex items-center justify-center text-[10px] font-black">
                                                    {{ chr(64 + $loop->iteration) }}
                                                </div>
                                            @endif
                                            <span class="font-bold text-sm">{{ $option->option_text }}</span>
                                        </div>

                                        @if($isStudentChoice)
                                            <span class="text-[10px] font-bold shrink-0 opacity-80">{{ __('Student Choice') }}</span>
                                        @elseif($isCorrectOption)
                                            <span class="text-[10px] font-bold shrink-0 opacity-80">{{ __('Correct Answer') }}</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection
