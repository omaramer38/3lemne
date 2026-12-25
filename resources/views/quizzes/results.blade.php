@extends('layouts.app')

@section('content')
    @php
        $isAr = app()->getLocale() === 'ar';
        $maxScoreBound = max(100, (float) $quiz->total_score);
        $groupsMap = $availableGroupsById ?? $availableGroups->keyBy('id');
    @endphp

    <div class="space-y-6 max-w-6xl mx-auto pb-12">
        <!-- Header Card -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <a href="{{ route('quizzes.show', [$subject, $quiz]) }}"
                   class="inline-flex items-center gap-1.5 text-xs font-bold text-indigo-600 hover:text-indigo-700 mb-2">
                    <i data-lucide="{{ $isAr ? 'arrow-right' : 'arrow-left' }}" class="w-4 h-4"></i>
                    <span>{{ $isAr ? 'العودة للاختبار' : __('Back to Quiz') }}</span>
                </a>
                <h1 class="text-2xl sm:text-3xl font-black text-slate-900">{{ $quiz->title }}</h1>
                <p class="text-sm text-slate-500 mt-1">{{ __('Student scores and statistics') }}</p>
            </div>
            <nav class="inline-flex gap-1 bg-slate-100 p-1 rounded-xl border border-slate-200 self-start md:self-center">
                <a href="{{ route('quizzes.results', [$subject, $quiz]) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs sm:text-sm font-bold transition {{ Route::is('quizzes.results') ? 'bg-white text-indigo-600 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                    <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
                    <span>{{ __('Student Results') }}</span>
                </a>
                <a href="{{ route('quizzes.analysis', [$subject, $quiz]) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs sm:text-sm font-bold transition {{ Route::is('quizzes.analysis') ? 'bg-white text-indigo-600 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                    <i data-lucide="pie-chart" class="w-4 h-4"></i>
                    <span>{{ __('Question Analysis') }}</span>
                </a>
            </nav>
        </div>

        {{-- Flash Feedback / Issued Certificates Summary --}}
        @if (session('issued_certificates_summary'))
            @php $certSummary = session('issued_certificates_summary'); @endphp
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 sm:p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4 dark:border-emerald-500/30 dark:bg-emerald-500/10">
                <div class="flex items-start gap-3">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-sm">
                        <i data-lucide="award" class="w-6 h-6"></i>
                    </div>
                    <div>
                        <h3 class="text-sm sm:text-base font-black text-emerald-900 dark:text-emerald-100">
                            {{ __('تم إصدار') }} {{ $certSummary['issued_count'] }} {{ __('شهادة بنجاح') }} 🎉
                        </h3>
                        <p class="text-xs text-emerald-800/80 dark:text-emerald-200/80 mt-0.5">
                            {{ __('القالب:') }} <strong>{{ $certSummary['template_title'] }}</strong>
                            @if (($certSummary['skipped_count'] ?? 0) > 0)
                                · {{ __('تم تخطي') }} <strong>{{ $certSummary['skipped_count'] }}</strong> {{ __('طالب معاهم الشهادة بالفعل') }}
                            @endif
                            · {{ __('الشهادات ظهرت الآن في صفحة الشهادات وبروفايل كل طالب.') }}
                        </p>
                    </div>
                </div>
                <a href="{{ route('certificates.index') }}"
                   class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-xs sm:text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700">
                    <i data-lucide="external-link" class="w-4 h-4"></i>
                    <span>{{ __('عرض صفحة الشهادات') }}</span>
                </a>
            </div>
        @endif

        <!-- Statistics Cards (Computed across ALL matching non-absent attempts via SQL) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-slate-500">{{ __('Total Attempts') }}</p>
                    <p class="text-3xl font-black text-slate-900 mt-2">{{ $quizStats->total_attempts }}</p>
                </div>
                <div class="p-3 rounded-2xl bg-blue-50 text-blue-600 shrink-0">
                    <i data-lucide="users" class="w-5 h-5"></i>
                </div>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-slate-500">{{ __('Average Score') }}</p>
                    <p class="text-2xl font-black text-indigo-600 mt-2 inline-block" dir="ltr">
                        {{ number_format($quizStats->avg_score, 1) }} / {{ number_format((float) $quiz->total_score, 1) }}
                    </p>
                </div>
                <div class="p-3 rounded-2xl bg-indigo-50 text-indigo-600 shrink-0">
                    <i data-lucide="trending-up" class="w-5 h-5"></i>
                </div>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-slate-500">{{ __('Highest Score') }}</p>
                    <p class="text-2xl font-black text-emerald-600 mt-2 inline-block" dir="ltr">
                        {{ number_format($quizStats->highest_score, 1) }} / {{ number_format((float) $quiz->total_score, 1) }}
                    </p>
                </div>
                <div class="p-3 rounded-2xl bg-emerald-50 text-emerald-600 shrink-0">
                    <i data-lucide="trophy" class="w-5 h-5"></i>
                </div>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-slate-500">{{ __('Lowest Score') }}</p>
                    <p class="text-2xl font-black text-amber-600 mt-2 inline-block" dir="ltr">
                        {{ number_format($quizStats->lowest_score, 1) }} / {{ number_format((float) $quiz->total_score, 1) }}
                    </p>
                </div>
                <div class="p-3 rounded-2xl bg-amber-50 text-amber-600 shrink-0">
                    <i data-lucide="arrow-down-circle" class="w-5 h-5"></i>
                </div>
            </div>
        </div>

        <!-- Compact Single-Row Filter Bar (scoped CSS grid — immune to stale Vite build) -->
        <style>
            .quiz-results-filters {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 10px;
                align-items: end;
            }
            .quiz-results-filters .qr-search,
            .quiz-results-filters .qr-actions {
                grid-column: 1 / -1;
            }
            .quiz-results-filters .qr-ctrl,
            #issueCertificatesForm .qr-ctrl {
                height: 44px !important;
                min-height: 44px !important;
                width: 100%;
                box-sizing: border-box;
                padding-top: 0 !important;
                padding-bottom: 0 !important;
                line-height: 1.4 !important;
            }
            .quiz-results-filters select.qr-ctrl,
            #issueCertificatesForm select.qr-ctrl {
                padding-inline-start: 12px !important;
                padding-inline-end: 30px !important;
            }
            @media (min-width: 900px) {
                .quiz-results-filters {
                    grid-template-columns: minmax(180px, 2fr) minmax(130px, 1.15fr) minmax(130px, 1.15fr) 74px 74px auto;
                }
                .quiz-results-filters .qr-search,
                .quiz-results-filters .qr-actions {
                    grid-column: auto;
                }
            }
        </style>
        <form method="GET" action="{{ route('quizzes.results', [$subject, $quiz]) }}"
              class="bg-white rounded-2xl px-4 py-3 shadow-sm border border-slate-200">
            <div class="quiz-results-filters">
                <div class="qr-search min-w-0">
                    <label for="search" class="text-xs font-bold text-slate-500 mb-1 block">{{ __('Student Search') }}</label>
                    <input type="text" id="search" name="search" value="{{ request('search') }}" autocomplete="off"
                           placeholder="{{ __('Name, Phone...') }}"
                           class="qr-ctrl bg-slate-50 border border-slate-200 rounded-xl px-3 text-xs font-medium focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                </div>
                <div class="min-w-0">
                    <label for="group_id" class="text-xs font-bold text-slate-500 mb-1 block">{{ __('Group') }}</label>
                    <select id="group_id" name="group_id"
                            class="qr-ctrl bg-slate-50 border border-slate-200 rounded-xl px-2.5 text-xs font-medium focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                        <option value="">{{ __('All Groups') }}</option>
                        @foreach ($availableGroups as $group)
                            <option value="{{ $group->id }}" {{ (string) request('group_id') === (string) $group->id ? 'selected' : '' }}>
                                {{ $group->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="min-w-0">
                    <label for="status" class="text-xs font-bold text-slate-500 mb-1 block">{{ __('Quiz Status') }}</label>
                    <select id="status" name="status"
                            class="qr-ctrl bg-slate-50 border border-slate-200 rounded-xl px-2.5 text-xs font-medium focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                        <option value="all" {{ request('status', 'all') === 'all' ? 'selected' : '' }}>{{ __('All') }}</option>
                        <option value="entered" {{ request('status') === 'entered' ? 'selected' : '' }}>{{ __('Entered Quiz') }}</option>
                        <option value="missed" {{ request('status') === 'missed' ? 'selected' : '' }}>{{ __('Did Not Enter') }}</option>
                        <option value="submitted" {{ request('status') === 'submitted' ? 'selected' : '' }}>{{ __('Submitted') }}</option>
                        <option value="timed_out" {{ request('status') === 'timed_out' ? 'selected' : '' }}>{{ __('Timed Out') }}</option>
                    </select>
                </div>
                <div class="min-w-0">
                    <label for="score_above" class="text-xs font-bold text-slate-500 mb-1 block truncate">{{ $isAr ? 'من' : 'Min' }}</label>
                    <input type="number" id="score_above" name="score_above" min="0" max="{{ $maxScoreBound }}" step="0.5"
                           value="{{ request('score_above') }}" placeholder="0" dir="ltr"
                           class="qr-ctrl bg-slate-50 border border-slate-200 rounded-xl px-2 text-xs font-medium focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 text-center">
                </div>
                <div class="min-w-0">
                    <label for="score_below" class="text-xs font-bold text-slate-500 mb-1 block truncate">{{ $isAr ? 'إلى' : 'Max' }}</label>
                    <input type="number" id="score_below" name="score_below" min="0" max="{{ $maxScoreBound }}" step="0.5"
                           value="{{ request('score_below') }}" placeholder="{{ number_format((float) $quiz->total_score, 0) }}" dir="ltr"
                           class="qr-ctrl bg-slate-50 border border-slate-200 rounded-xl px-2 text-xs font-medium focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 text-center">
                </div>
                <div class="qr-actions flex items-center gap-2">
                    <button type="submit" style="height: 44px;background-color:#4f46e5;color:#ffffff;"
                            class="px-5 bg-indigo-600 text-white rounded-xl text-xs font-bold hover:bg-indigo-700 transition whitespace-nowrap inline-flex items-center justify-center">
                        {{ $isAr ? 'تصفية' : __('Filter') }}
                    </button>
                    <a href="{{ route('quizzes.results', [$subject, $quiz]) }}" style="height: 44px;"
                       class="px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700 transition whitespace-nowrap inline-flex items-center justify-center">
                        {{ $isAr ? 'إعادة' : __('Reset') }}
                    </a>
                </div>
            </div>
        </form>

        {{-- Bulk Issue Certificates for Top Scorers --}}
        <div class="bg-white rounded-3xl border border-amber-200/80 shadow-sm overflow-hidden dark:bg-slate-900 dark:border-amber-500/20">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-amber-100 bg-gradient-to-l from-amber-50/90 to-white px-6 py-4 dark:border-amber-500/15 dark:from-amber-500/10 dark:to-slate-900">
                <div class="flex items-center gap-3">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-amber-100 text-amber-600 dark:bg-amber-500/20 dark:text-amber-300">
                        <i data-lucide="award" class="w-6 h-6"></i>
                    </div>
                    <div>
                        <h2 class="text-base sm:text-lg font-black text-slate-900 dark:text-white">
                            {{ __('إصدار شهادات للمتفوقين في هذا الكويز') }}
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            {{ __('حدد القالب والحد الأدنى للدرجة أو النسبة وشوف عدد الطلاب المؤهلين لحظياً قبل الإصدار.') }}
                        </p>
                    </div>
                </div>
                <a href="{{ route('certificates.index') }}"
                   class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 transition hover:border-indigo-300 hover:text-indigo-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    <i data-lucide="layers" class="w-3.5 h-3.5"></i>
                    <span>{{ __('صفحة الشهادات') }}</span>
                </a>
            </div>

            <div class="p-5 sm:p-6">
                @if(isset($certificateTemplates) && $certificateTemplates->isNotEmpty())
                    <form id="issueCertificatesForm" method="POST" action="{{ route('quizzes.issue-certificates', [$subject, $quiz]) }}" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            <div>
                                <label for="cert_template_id" class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1.5">{{ __('قالب الشهادة') }}</label>
                                <select id="cert_template_id" name="certificate_template_id" required
                                        class="qr-ctrl w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm font-medium text-slate-800 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                    @foreach($certificateTemplates as $tpl)
                                        <option value="{{ $tpl->id }}">{{ $tpl->title }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="cert_min_mode" class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1.5">{{ __('المعيار') }}</label>
                                <select id="cert_min_mode" name="min_mode"
                                        class="qr-ctrl w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm font-medium text-slate-800 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                    <option value="percent">{{ __('نسبة مئوية (%)') }}</option>
                                    <option value="score">{{ __('درجة خام من') }} {{ number_format((float) $quiz->total_score, 1) }}</option>
                                </select>
                            </div>
                            <div>
                                <label for="cert_min_value" class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1.5">{{ __('الحد الأدنى') }}</label>
                                <input id="cert_min_value" type="number" name="min_value" step="0.5" min="0" max="100" value="90" required dir="ltr"
                                       class="qr-ctrl w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm font-bold text-slate-800 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-start">
                            </div>
                            <div>
                                <label for="cert_score_format" class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1.5">{{ __('عرض الدرجة بالشهادة') }}</label>
                                <select id="cert_score_format" name="score_format"
                                        class="qr-ctrl w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm font-medium text-slate-800 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                    <option value="both">{{ __('الدرجة + النسبة') }}</option>
                                    <option value="fraction">{{ __('الدرجة فقط') }}</option>
                                    <option value="percent">{{ __('النسبة % فقط') }}</option>
                                    <option value="none">{{ __('بدون درجة') }}</option>
                                </select>
                            </div>
                        </div>

                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 rounded-2xl bg-slate-50 border border-slate-100 px-4 py-3 dark:bg-slate-800/60 dark:border-slate-700">
                            <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs sm:text-sm">
                                <span class="inline-flex items-center gap-1.5 font-bold text-slate-700 dark:text-slate-200">
                                    <span class="h-2.5 w-2.5 rounded-full bg-indigo-500"></span>
                                    {{ __('المؤهلين:') }}
                                    <strong id="certEligibleCount" class="text-indigo-600 dark:text-indigo-400">0</strong>
                                </span>
                                <span class="inline-flex items-center gap-1.5 font-bold text-slate-700 dark:text-slate-200">
                                    <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                                    {{ __('شهادات جديدة:') }}
                                    <strong id="certNewCount" class="text-emerald-600 dark:text-emerald-400">0</strong>
                                </span>
                                <span class="inline-flex items-center gap-1.5 font-bold text-slate-700 dark:text-slate-200">
                                    <span class="h-2.5 w-2.5 rounded-full bg-amber-400"></span>
                                    {{ __('معاهم بالفعل:') }}
                                    <strong id="certExistingCount" class="text-amber-600 dark:text-amber-400">0</strong>
                                </span>
                                <span id="certPreviewHint" class="text-xs text-slate-500 dark:text-slate-400"></span>
                            </div>

                            <button id="issueCertificatesBtn" type="submit"
                                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-6 py-2.5 text-sm font-black text-white shadow-sm transition hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed">
                                <i data-lucide="award" class="w-4 h-4"></i>
                                <span id="issueCertificatesBtnLabel">{{ __('إصدار الشهادات') }}</span>
                            </button>
                        </div>
                    </form>
                @else
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 px-4 py-3 text-xs sm:text-sm font-semibold text-slate-600 dark:text-slate-300">
                        <span>{{ __('لم تقم برفع أي قالب شهادة لهذه المادة بعد.') }}</span>
                        <a href="{{ route('certificates.index') }}" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-700">{{ __('إضافة قالب شهادة') }}</a>
                    </div>
                @endif
            </div>
        </div>

        <!-- Results Table (Zero N+1, Per-Teacher Isolation, Compact Columns) -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-x-auto">
            <table class="w-full text-start border-collapse">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr class="whitespace-nowrap">
                        <th class="px-4 py-3 text-start text-xs font-bold text-gray-600">{{ __('Student Name') }}</th>
                        <th class="px-3 py-3 text-start text-xs font-bold text-gray-600">{{ __('Group') }}</th>
                        <th class="px-3 py-3 text-center text-xs font-bold text-gray-600">{{ __('Status') }}</th>
                        <th class="px-3 py-3 text-start text-xs font-bold text-gray-600">{{ __('Started At') }}</th>
                        <th class="px-3 py-3 text-center text-xs font-bold text-gray-600">{{ __('Duration') }}</th>
                        <th class="px-3 py-3 text-center text-xs font-bold text-gray-600">{{ __('Score') }}</th>
                        <th class="px-4 py-3 text-center text-xs font-bold text-gray-600">{{ __('Correct Answers') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($attempts as $attempt)
                        @php
                            $subjectPivot = optional($attempt->student?->subjects?->firstWhere('id', $subject->id))->pivot;
                            $displayName = $subjectPivot?->student_name
                                ?: ($attempt->student?->full_name ?? ($isAr ? 'طالب محذوف' : __('Deleted Student')));
                            $groupName = $subjectPivot?->group_id
                                ? (optional($groupsMap->get($subjectPivot->group_id))->name ?? __('No Group'))
                                : __('No Group');
                            $totalQuestions = $quiz->questions_count ?? 0;
                            $correctCount = $correctCountsByAttempt[$attempt->id] ?? 0;
                            $hasCertificate = isset($issuedStudentIdsSet[$attempt->student_id]);
                            $durationSeconds = ($attempt->submitted_at && $attempt->started_at)
                                ? $attempt->started_at->diffInSeconds($attempt->submitted_at)
                                : null;
                            $durationDisplay = $durationSeconds !== null ? round($durationSeconds / 60, 1) : null;
                            $percentage = $quiz->total_score > 0 ? min(((float) $attempt->score / (float) $quiz->total_score) * 100, 100) : 0;
                        @endphp
                        <tr class="hover:bg-gray-50/70 transition">
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <p class="font-bold text-sm text-gray-900">{{ $displayName }}</p>
                                    @if ($hasCertificate)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-xs font-bold text-emerald-700">
                                            <i data-lucide="award" class="w-3 h-3"></i>
                                            {{ __('شهادة صادرة') }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-gray-500" dir="ltr">{{ $attempt->student?->phone ?? '—' }}</p>
                            </td>
                            <td class="px-3 py-3 text-xs text-gray-600 whitespace-nowrap">
                                {{ $groupName }}
                            </td>
                            <td class="px-3 py-3 text-xs text-center whitespace-nowrap">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 font-bold {{ $attempt->status === 'absent' ? 'bg-red-100 text-red-700' : ($attempt->status === 'timed_out' ? 'bg-orange-100 text-orange-700' : 'bg-green-100 text-green-700') }}">
                                    {{ __($attempt->status === 'absent' ? 'Did Not Enter' : ($attempt->status === 'timed_out' ? 'Timed Out' : 'Submitted')) }}
                                </span>
                            </td>
                            <td class="px-3 py-3 text-xs text-gray-600 whitespace-nowrap" dir="ltr">
                                {{ $attempt->started_at?->format('d/m/Y H:i') ?? '—' }}
                            </td>
                            <td class="px-3 py-3 text-xs text-gray-600 text-center whitespace-nowrap">
                                @if ($durationDisplay !== null)
                                    {{ $durationDisplay }} {{ $isAr ? 'دقيقة' : 'min' }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-3 py-3 text-center whitespace-nowrap">
                                @if ($attempt->status === 'absent')
                                    <span class="text-gray-400 text-xs">—</span>
                                @else
                                    <p class="text-sm font-black text-gray-900 inline-block" dir="ltr">
                                        {{ number_format((float) $attempt->score, 1) }} / {{ number_format((float) $quiz->total_score, 1) }}
                                    </p>
                                    <div>
                                        @if ($percentage >= 80)
                                            <span class="text-xs font-semibold text-green-700">{{ __('Excellent') }}</span>
                                        @elseif ($percentage >= 60)
                                            <span class="text-xs font-semibold text-blue-700">{{ __('Good') }}</span>
                                        @elseif ($percentage >= 40)
                                            <span class="text-xs font-semibold text-yellow-700">{{ __('Fair') }}</span>
                                        @else
                                            <span class="text-xs font-semibold text-red-700">{{ __('Poor') }}</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                <div class="inline-flex items-center justify-center gap-2">
                                    <span class="text-sm font-bold text-gray-900" dir="ltr">{{ $correctCount }}/{{ $totalQuestions }}</span>
                                    @if($attempt->is_completed)
                                        <a href="{{ route('quizzes.attempts.show', [$subject, $quiz, $attempt]) }}"
                                           class="p-1.5 hover:bg-blue-50 rounded-lg text-blue-600 transition"
                                           title="{{ $isAr ? 'عرض التفاصيل' : 'View Details' }}">
                                            <i data-lucide="eye" class="w-4 h-4"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                                {{ __('No attempts matched the selected filters') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if ($attempts->hasPages())
            <div class="flex justify-center">
                {{ $attempts->links() }}
            </div>
        @endif
    </div>

    <script>
        (function () {
            const templateSelect = document.getElementById('cert_template_id');
            const modeSelect = document.getElementById('cert_min_mode');
            const valueInput = document.getElementById('cert_min_value');
            const eligibleEl = document.getElementById('certEligibleCount');
            const newEl = document.getElementById('certNewCount');
            const existingEl = document.getElementById('certExistingCount');
            const hintEl = document.getElementById('certPreviewHint');
            const btn = document.getElementById('issueCertificatesBtn');
            const btnLabel = document.getElementById('issueCertificatesBtnLabel');

            if (!templateSelect || !modeSelect || !valueInput || !btn) return;

            const totalScore = @json((float) ($quiz->total_score ?? 0));
            const snapshot = @json($quizScoreSnapshot ?? []);
            const issuedByTemplate = @json($issuedCertsByTemplate ?? (object) []);
            const labels = {
                noneEligible: @json(__('لا يوجد طلاب وصلوا للحد الأدنى حالياً')),
                issueBtn: @json(__('إصدار الشهادات')),
                allIssued: @json(__('كل الطلاب المؤهلين معاهم الشهادة بالفعل')),
                allIssuedBtn: @json(__('تم الإصدار للجميع')),
                conditionPrefix: @json(__('الشرط:')),
                issueWord: @json(__('إصدار')),
                certNow: @json(__('شهادة الآن')),
            };

            function syncMinValueMax() {
                valueInput.max = modeSelect.value === 'percent' ? '100' : String(totalScore || 100);
            }

            function updateEligibility() {
                syncMinValueMax();
                const tplId = String(templateSelect.value || '');
                const mode = modeSelect.value;
                const minVal = parseFloat(valueInput.value || '0') || 0;
                const minRawScore = mode === 'percent'
                    ? (totalScore > 0 ? (minVal / 100) * totalScore : 0)
                    : minVal;

                const alreadySet = new Set((issuedByTemplate[tplId] || []).map(Number));
                let eligible = 0;
                let existing = 0;
                let toIssue = 0;

                for (const row of snapshot) {
                    if (Number(row.score) >= minRawScore) {
                        eligible++;
                        if (alreadySet.has(Number(row.student_id))) {
                            existing++;
                        } else {
                            toIssue++;
                        }
                    }
                }

                eligibleEl.textContent = eligible;
                existingEl.textContent = existing;
                newEl.textContent = toIssue;

                if (eligible === 0) {
                    hintEl.textContent = `(${labels.noneEligible})`;
                    btn.disabled = true;
                    btnLabel.textContent = labels.issueBtn;
                } else if (toIssue === 0) {
                    hintEl.textContent = `(${labels.allIssued})`;
                    btn.disabled = true;
                    btnLabel.textContent = labels.allIssuedBtn;
                } else {
                    const scoreLabel = mode === 'percent'
                        ? `${minVal}% (${minRawScore.toFixed(1)}/${totalScore.toFixed(1)})`
                        : `${minVal}/${totalScore.toFixed(1)}`;
                    hintEl.textContent = `(${labels.conditionPrefix} ≥ ${scoreLabel})`;
                    btn.disabled = false;
                    btnLabel.textContent = `${labels.issueWord} ${toIssue} ${labels.certNow}`;
                }
            }

            templateSelect.addEventListener('change', updateEligibility);
            modeSelect.addEventListener('change', updateEligibility);
            valueInput.addEventListener('input', updateEligibility);
            updateEligibility();
        })();
    </script>
@endsection
