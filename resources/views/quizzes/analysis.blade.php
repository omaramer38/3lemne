@extends('layouts.app')

@section('content')
    @php $isAr = app()->getLocale() === 'ar'; @endphp

    <style>
        .qa-filter-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 10px;
            align-items: end;
        }
        .qa-filter-grid .qa-ctrl {
            height: 44px !important;
            min-height: 44px !important;
            width: 100%;
            box-sizing: border-box;
            padding-top: 0 !important;
            padding-bottom: 0 !important;
            line-height: 1.4 !important;
        }
        .qa-filter-grid select.qa-ctrl {
            padding-inline-start: 12px !important;
            padding-inline-end: 30px !important;
        }
        @media (min-width: 640px) {
            .qa-filter-grid {
                grid-template-columns: minmax(0, 1fr) auto;
            }
        }
        .qa-kpi-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }
        .qa-q-head {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        @media (min-width: 640px) {
            .qa-q-head {
                flex-direction: row;
                align-items: flex-start;
                justify-content: space-between;
            }
        }
        .qa-bar-track {
            height: 10px;
            width: 100%;
            background: #e2e8f0;
            border-radius: 9999px;
            overflow: hidden;
        }
        .qa-bar-fill {
            height: 100%;
            border-radius: 9999px;
            transition: width 0.35s ease;
        }
    </style>

    <div class="space-y-6 max-w-6xl mx-auto pb-12">
        <!-- Header Card (Matches Results page) -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="min-w-0">
                <a href="{{ route('quizzes.show', [$subject, $quiz]) }}"
                   class="inline-flex items-center gap-1.5 text-xs font-bold text-indigo-600 hover:text-indigo-700 mb-2">
                    <i data-lucide="{{ $isAr ? 'arrow-right' : 'arrow-left' }}" class="w-4 h-4"></i>
                    <span>{{ $isAr ? 'العودة للاختبار' : __('Back to Quiz') }}</span>
                </a>
                <h1 class="text-2xl sm:text-3xl font-black text-slate-900 truncate">{{ $quiz->title }}</h1>
                <p class="text-sm text-slate-500 mt-1">{{ __('Question performance and choice distribution') }}</p>
            </div>
            <nav class="inline-flex gap-1 bg-slate-100 p-1 rounded-xl border border-slate-200 self-start md:self-center shrink-0">
                <a href="{{ route('quizzes.results', [$subject, $quiz]) }}"
                   class="inline-flex items-center gap-1.5 px-3 sm:px-4 py-2 rounded-lg text-xs sm:text-sm font-bold transition {{ Route::is('quizzes.results') ? 'bg-white text-indigo-600 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                    <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
                    <span>{{ __('Student Results') }}</span>
                </a>
                <a href="{{ route('quizzes.analysis', [$subject, $quiz]) }}"
                   class="inline-flex items-center gap-1.5 px-3 sm:px-4 py-2 rounded-lg text-xs sm:text-sm font-bold transition {{ Route::is('quizzes.analysis') ? 'bg-white text-indigo-600 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                    <i data-lucide="pie-chart" class="w-4 h-4"></i>
                    <span>{{ __('Question Analysis') }}</span>
                </a>
            </nav>
        </div>

        <!-- Compact Filter Card -->
        <form method="GET" action="{{ route('quizzes.analysis', [$subject, $quiz]) }}"
              class="bg-white rounded-2xl border border-slate-200 px-4 py-3 shadow-sm">
            <div class="qa-filter-grid">
                <div class="min-w-0">
                    <label for="group_id" class="mb-1 block text-xs font-bold text-slate-500">{{ __('Filter by Group') }}</label>
                    <select id="group_id" name="group_id"
                            class="qa-ctrl rounded-xl border border-slate-200 bg-slate-50 text-xs font-medium text-slate-800 focus:bg-white focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        <option value="">{{ __('All Groups') }}</option>
                        @foreach ($availableGroups as $group)
                            <option value="{{ $group->id }}" @selected(($groupId ?? null) === $group->id)>
                                {{ $group->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" style="height: 44px;background-color:#4f46e5;color:#ffffff;"
                            class="flex-1 sm:flex-none rounded-xl bg-indigo-600 px-5 text-xs font-bold text-white hover:bg-indigo-700 transition whitespace-nowrap">
                        {{ __('Apply') }}
                    </button>
                    <a href="{{ route('quizzes.analysis', [$subject, $quiz]) }}" style="height: 44px;"
                       class="flex-1 sm:flex-none rounded-xl bg-slate-100 px-4 text-xs font-bold text-slate-700 hover:bg-slate-200 transition inline-flex items-center justify-center whitespace-nowrap">
                        {{ __('Reset') }}
                    </a>
                </div>
            </div>
        </form>

        <!-- Summary KPI Cards -->
        <div class="qa-kpi-grid">
            <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-slate-500">{{ __('Total Participants') }}</p>
                    <p class="text-2xl sm:text-3xl font-black text-blue-600 mt-1">{{ $totalParticipants }}</p>
                </div>
                <div class="p-2.5 sm:p-3 rounded-2xl bg-blue-50 text-blue-600 shrink-0">
                    <i data-lucide="users" class="w-5 h-5"></i>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-slate-500">{{ __('Total Questions') }}</p>
                    <p class="text-2xl sm:text-3xl font-black text-indigo-600 mt-1">{{ $questionsData->count() }}</p>
                </div>
                <div class="p-2.5 sm:p-3 rounded-2xl bg-indigo-50 text-indigo-600 shrink-0">
                    <i data-lucide="help-circle" class="w-5 h-5"></i>
                </div>
            </div>
        </div>

        <!-- Questions Analysis -->
        @if ($totalParticipants === 0)
            <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-10 text-center">
                <i data-lucide="pie-chart" class="w-10 h-10 mx-auto text-slate-300 mb-3"></i>
                <p class="text-sm sm:text-base font-bold text-slate-600">
                    {{ $isAr ? 'لا توجد محاولات مكتملة لتحليلها بعد.' : __('No completed attempts to analyze yet.') }}
                </p>
            </div>
        @else
            @php
                $denominator = max($totalParticipants, 1);
                $questionsWithMeta = $questionsData->values()->map(function ($q, $i) use ($denominator) {
                    $q->order_number = $i + 1;
                    $q->success_rate = min(($q->correct_count / $denominator) * 100, 100);
                    return $q;
                });
                $hardestQuestions = $questionsWithMeta
                    ->filter(fn ($q) => $q->incorrect_count > 0 || $q->unanswered_count > 0)
                    ->sortBy('success_rate')
                    ->take(3)
                    ->values();
            @endphp

            @if ($hardestQuestions->isNotEmpty())
                <div class="bg-white rounded-2xl border border-rose-200 shadow-sm p-4 sm:p-5 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="p-2 rounded-xl bg-rose-50 text-rose-600 shrink-0">
                                <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                            </span>
                            <div>
                                <h2 class="text-sm sm:text-base font-black text-slate-900">
                                    {{ $isAr ? 'أصعب الأسئلة (يُنصح بمراجعتها في الحصة القادمة)' : __('Hardest Questions (Recommended for Review)') }}
                                </h2>
                                <p class="text-xs text-slate-500">
                                    {{ $isAr ? 'اضغط على أي سؤال للانتقال مباشرة إلى تفاصيله.' : __('Click any question to jump to its breakdown.') }}
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        @foreach ($hardestQuestions as $hq)
                            <a href="#analysis-q-{{ $hq->id }}"
                               class="block rounded-xl border border-rose-100 bg-rose-50/50 hover:bg-rose-50 p-3 transition">
                                <div class="flex items-center justify-between gap-2 mb-1">
                                    <span class="text-xs font-black text-rose-700">{{ __('Question #') }}{{ $hq->order_number }}</span>
                                    <span class="text-xs font-black px-2 py-0.5 rounded-full bg-rose-100 text-rose-700" dir="ltr">
                                        {{ round($hq->success_rate, 0) }}%
                                    </span>
                                </div>
                                <p class="text-xs font-semibold text-slate-800 line-clamp-2">{{ $hq->text }}</p>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Sort Toolbar directly above the full questions list -->
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm sm:text-base font-black text-slate-800">
                    {{ $isAr ? 'تفاصيل جميع الأسئلة' : __('All Questions Breakdown') }}
                    <span class="text-xs font-bold text-slate-400">({{ $questionsWithMeta->count() }})</span>
                </h2>
                <button type="button" id="toggleAnalysisSortBtn"
                        onclick="toggleAnalysisSort()"
                        data-mode="default"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-xs font-bold text-slate-700 shadow-sm transition whitespace-nowrap">
                    <i data-lucide="arrow-up-down" class="w-3.5 h-3.5"></i>
                    <span id="toggleAnalysisSortLabel">{{ $isAr ? 'مرتب: ترتيب الاختبار (اضغط للأصعب أولاً)' : __('Order: Default (Click for Hardest First)') }}</span>
                </button>
            </div>

            <div id="analysisQuestionsList" class="space-y-5">
                @foreach ($questionsWithMeta as $data)
                    @php
                        $isEssay = ($data->type ?? 'multiple_choice') === 'essay';
                        $successRate = $data->success_rate;
                    @endphp
                    <div id="analysis-q-{{ $data->id }}"
                         data-order="{{ $data->order_number }}"
                         data-rate="{{ round($successRate, 4) }}"
                         class="analysis-q-card bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
                        <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50/70">
                            <div class="qa-q-head">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2 mb-1">
                                        <span class="text-xs font-black text-indigo-600">{{ __('Question #') }}{{ $data->order_number }}</span>
                                        <span class="text-xs font-bold px-2 py-0.5 rounded-full {{ $isEssay ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700' }}">
                                            {{ $isEssay ? ($isAr ? 'مقالي' : 'Essay') : ($isAr ? 'اختيار من متعدد' : 'MCQ') }}
                                        </span>
                                    </div>
                                    <h3 class="text-base sm:text-lg font-bold text-slate-900 leading-relaxed">{{ $data->text }}</h3>
                                </div>
                                <div class="flex items-center gap-2 text-center shrink-0">
                                    <div class="px-3 py-1.5 bg-emerald-50 text-emerald-700 rounded-xl border border-emerald-200">
                                        <p class="text-xs font-bold">{{ __('Correct') }}</p>
                                        <p class="text-lg font-black">{{ $data->correct_count }}</p>
                                    </div>
                                    <div class="px-3 py-1.5 bg-rose-50 text-rose-700 rounded-xl border border-rose-200">
                                        <p class="text-xs font-bold">{{ __('Incorrect') }}</p>
                                        <p class="text-lg font-black">{{ $data->incorrect_count }}</p>
                                    </div>
                                    <div class="px-3 py-1.5 bg-slate-100 text-slate-600 rounded-xl border border-slate-200">
                                        <p class="text-xs font-bold">{{ $isAr ? 'لم يُجب' : __('Skipped') }}</p>
                                        <p class="text-lg font-black">{{ $data->unanswered_count }}</p>
                                    </div>
                                </div>
                            </div>

                            @if($data->image_path)
                                <div class="mt-4">
                                    <img src="{{ url('img/' . $data->image_path) }}" alt="{{ __('Question image') }}"
                                         class="max-h-64 rounded-xl border border-slate-200 object-contain">
                                </div>
                            @endif
                        </div>

                        <div class="p-4 sm:p-5">
                            @if ($isEssay)
                                <div class="rounded-xl bg-purple-50 border border-purple-200 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                    <div>
                                        <p class="text-xs font-bold text-purple-800">{{ $isAr ? 'متوسط درجة الطلاب في هذا السؤال المقالي' : __('Average Essay Score') }}</p>
                                        @if (($data->pending_count ?? 0) > 0)
                                            <p class="text-xs text-purple-700 mt-0.5">{{ $data->pending_count }} {{ $isAr ? 'إجابة بانتظار التصحيح' : __('pending grading') }}</p>
                                        @endif
                                    </div>
                                    <p class="text-xl font-black text-purple-900" dir="ltr">
                                        {{ $data->avg_score !== null ? number_format($data->avg_score, 1) : '—' }} / {{ number_format((float) $data->points, 1) }}
                                    </p>
                                </div>
                            @else
                                <h4 class="text-xs font-bold text-slate-500 mb-3">{{ __('Choice Distribution') }}</h4>
                                <div class="space-y-3">
                                    @foreach ($data->options_stats as $option)
                                        @php
                                            $percentage = $data->total_responses > 0 ? ($option->count / $data->total_responses) * 100 : 0;
                                            $isCorrect = $option->is_correct;
                                        @endphp
                                        <div>
                                            <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                                                <div class="flex items-center gap-1.5 min-w-0">
                                                    @if($isCorrect)
                                                        <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                                                    @endif
                                                    <span class="text-sm font-semibold {{ $isCorrect ? 'text-emerald-700' : 'text-slate-700' }}">
                                                        {{ $option->text }}
                                                    </span>
                                                </div>
                                                <span class="text-xs font-bold text-slate-600 whitespace-nowrap" dir="ltr">
                                                    {{ round($percentage) }}% ({{ $option->count }})
                                                </span>
                                            </div>
                                            <div class="qa-bar-track">
                                                <div class="qa-bar-fill {{ $isCorrect ? 'bg-emerald-500' : 'bg-indigo-400' }}"
                                                     style="width: {{ min(100, max(0, $percentage)) }}%"></div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            <div class="mt-5 pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-bold text-slate-500">{{ __('Success Rate:') }}</span>
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-black {{ $successRate >= 70 ? 'bg-emerald-100 text-emerald-700' : ($successRate >= 40 ? 'bg-amber-100 text-amber-700' : 'bg-rose-100 text-rose-700') }}" dir="ltr">
                                        {{ round($successRate, 1) }}%
                                    </span>
                                </div>
                                <p class="text-xs text-slate-400">
                                    {{ __('Total responses:') }} {{ $data->total_responses }} / {{ $totalParticipants }}
                                </p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <script>
        function toggleAnalysisSort() {
            const list = document.getElementById('analysisQuestionsList');
            const btn = document.getElementById('toggleAnalysisSortBtn');
            const label = document.getElementById('toggleAnalysisSortLabel');
            if (!list || !btn || !label) return;

            const cards = Array.from(list.querySelectorAll('.analysis-q-card'));
            const nextMode = btn.dataset.mode === 'hardest' ? 'default' : 'hardest';
            btn.dataset.mode = nextMode;

            cards.sort((a, b) => {
                if (nextMode === 'hardest') {
                    const diff = parseFloat(a.dataset.rate) - parseFloat(b.dataset.rate);
                    return diff !== 0 ? diff : parseInt(a.dataset.order, 10) - parseInt(b.dataset.order, 10);
                }
                return parseInt(a.dataset.order, 10) - parseInt(b.dataset.order, 10);
            });

            cards.forEach(card => list.appendChild(card));

            if (nextMode === 'hardest') {
                btn.classList.remove('bg-white', 'border-slate-200', 'text-slate-700', 'hover:bg-slate-50');
                btn.classList.add('bg-indigo-600', 'border-indigo-600', 'text-white', 'hover:bg-indigo-700');
                label.textContent = @json($isAr ? 'مرتب: الأصعب أولاً (اضغط للترتيب الطبيعي)' : __('Order: Hardest First (Click for Default)'));
            } else {
                btn.classList.remove('bg-indigo-600', 'border-indigo-600', 'text-white', 'hover:bg-indigo-700');
                btn.classList.add('bg-white', 'border-slate-200', 'text-slate-700', 'hover:bg-slate-50');
                label.textContent = @json($isAr ? 'مرتب: ترتيب الاختبار (اضغط للأصعب أولاً)' : __('Order: Default (Click for Hardest First)'));
            }
        }
    </script>
@endsection
