@extends('layouts.app')

@section('content')
    <div class="space-y-6 max-w-5xl mx-auto">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-800">{{ $quiz->title }} - {{ __('Results') }}</h1>
                <p class="text-gray-500 mt-2">{{ __('Student scores and statistics') }}</p>
            </div>
            <div class="flex items-center gap-4">
                <nav class="flex gap-1 bg-gray-100 p-1 rounded-xl">
                    <a href="{{ route('quizzes.results', [$subject, $quiz]) }}" 
                       class="px-4 py-2 rounded-lg text-sm font-medium transition {{ Route::is('quizzes.results') ? 'bg-white text-blue-600 shadow-sm' : 'text-gray-500 hover:text-gray-700' }}">
                        {{ __('Student Results') }}
                    </a>
                    <a href="{{ route('quizzes.analysis', [$subject, $quiz]) }}" 
                       class="px-4 py-2 rounded-lg text-sm font-medium transition {{ Route::is('quizzes.analysis') ? 'bg-white text-blue-600 shadow-sm' : 'text-gray-500 hover:text-gray-700' }}">
                        {{ __('Question Analysis') }}
                    </a>
                </nav>
                <a href="{{ route('quizzes.show', [$subject, $quiz]) }}" class="text-blue-600 hover:text-blue-700">
                    <i data-lucide="arrow-left" class="w-5 h-5"></i>
                </a>
            </div>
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
        @elseif (session('success'))
            <div class="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-bold text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200">
                <i data-lucide="check-circle-2" class="h-5 w-5 shrink-0 text-emerald-600"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="flex items-center gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-bold text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-200">
                <i data-lucide="alert-circle" class="h-5 w-5 shrink-0 text-rose-600"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <!-- Statistics Cards -->
        @php
            $completedAttempts = $attempts->filter(fn($a) => $a->is_completed);
            $avgScore = $completedAttempts->avg('score') ?? 0;
            $highestScore = $completedAttempts->max('score') ?? 0;
            $lowestScore = $completedAttempts->min('score') ?? 0;
        @endphp

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-white rounded-lg p-4 border border-gray-200">
                <p class="text-sm text-gray-600">{{ __('Total Attempts') }}</p>
                <p class="text-2xl font-bold text-blue-600 mt-1">{{ $attempts->count() }}</p>
            </div>
            <div class="bg-white rounded-lg p-4 border border-gray-200">
                <p class="text-sm text-gray-600">{{ __('Average Score') }}</p>
                <p class="text-2xl font-bold text-green-600 mt-1">{{ number_format($avgScore, 1) }} / {{ number_format($quiz->total_score, 1) }}</p>
            </div>
            <div class="bg-white rounded-lg p-4 border border-gray-200">
                <p class="text-sm text-gray-600">{{ __('Highest Score') }}</p>
                <p class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($highestScore, 1) }} / {{ number_format($quiz->total_score, 1) }}</p>
            </div>
            <div class="bg-white rounded-lg p-4 border border-gray-200">
                <p class="text-sm text-gray-600">{{ __('Lowest Score') }}</p>
                <p class="text-2xl font-bold text-orange-600 mt-1">{{ number_format($lowestScore, 1) }} / {{ number_format($quiz->total_score, 1) }}</p>
            </div>
        </div>

        <form method="GET" action="{{ route('quizzes.results', [$subject, $quiz]) }}"
            class="premium-card bg-white p-8 shadow-sm border border-slate-100">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-6">
                <div class="xl:col-span-2">
                    <label for="search" class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3 block">{{ __('Student Search') }}</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i data-lucide="search" class="w-5 h-5 text-slate-400 group-focus-within:text-indigo-500 transition-premium"></i>
                        </div>
                        <input type="text" id="search" name="search" value="{{ request('search') }}"
                            placeholder="{{ __('Name, Phone...') }}"
                            class="w-full bg-slate-50 border-none rounded-2xl pl-12 pr-6 py-4 text-base font-medium focus:ring-4 focus:ring-indigo-500/10 transition-premium">
                    </div>
                </div>
                <div>
                    <label for="group_id" class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3 block">{{ __('Group') }}</label>
                    <select id="group_id" name="group_id"
                        class="w-full bg-slate-50 border-none rounded-2xl px-4 py-4 text-base font-medium focus:ring-4 focus:ring-indigo-500/10 transition-premium">
                        <option value="">{{ __('All Groups') }}</option>
                        @foreach ($availableGroups as $group)
                            <option value="{{ $group->id }}" {{ (string) request('group_id') === (string) $group->id ? 'selected' : '' }}>
                                {{ $group->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3 block">{{ __('Quiz Status') }}</label>
                    <select id="status" name="status"
                        class="w-full bg-slate-50 border-none rounded-2xl px-6 py-4 text-base font-medium focus:ring-4 focus:ring-indigo-500/10 transition-premium">
                        <option value="all" {{ request('status', 'all') === 'all' ? 'selected' : '' }}>{{ __('All') }}</option>
                        <option value="entered" {{ request('status') === 'entered' ? 'selected' : '' }}>{{ __('Entered Quiz') }}</option>
                        <option value="missed" {{ request('status') === 'missed' ? 'selected' : '' }}>{{ __('Did Not Enter') }}</option>
                        <option value="submitted" {{ request('status') === 'submitted' ? 'selected' : '' }}>{{ __('Submitted') }}</option>
                        <option value="timed_out" {{ request('status') === 'timed_out' ? 'selected' : '' }}>{{ __('Timed Out') }}</option>
                    </select>
                </div>
                <div>
                    <label for="score_above" class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3 block">{{ __('Min Score') }}</label>
                    <input type="number" id="score_above" name="score_above" min="0" max="100" value="{{ request('score_above') }}"
                        placeholder="e.g. 50"
                        class="w-full bg-slate-50 border-none rounded-2xl px-4 py-4 text-base font-medium focus:ring-4 focus:ring-indigo-500/10 transition-premium">
                </div>
                <div>
                    <label for="score_below" class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3 block">{{ __('Max Score') }}</label>
                    <input type="number" id="score_below" name="score_below" min="0" max="100" value="{{ request('score_below') }}"
                        placeholder="e.g. 90"
                        class="w-full bg-slate-50 border-none rounded-2xl px-4 py-4 text-base font-medium focus:ring-4 focus:ring-indigo-500/10 transition-premium">
                </div>
            </div>
            <div class="mt-8 pt-8 border-t border-slate-50 flex flex-col sm:flex-row items-center justify-between gap-4">
                <p class="text-xs font-bold text-slate-400 tracking-wide">{{ __('Filtering') }} {{ $attempts->total() }} {{ __('recorded results') }}</p>
                <div class="flex items-center gap-4 w-full sm:w-auto">
                    <a href="{{ route('quizzes.results', [$subject, $quiz]) }}"
                        class="flex-1 sm:flex-none text-center px-6 py-4 text-xs font-black uppercase tracking-[0.2em] text-slate-500 hover:text-indigo-600 transition-premium">
                        {{ __('Reset') }}
                    </a>
                    <button type="submit"
                        class="flex-1 sm:flex-none px-10 py-4 bg-slate-900 text-white rounded-2xl text-xs font-black uppercase tracking-[0.2em] hover:bg-indigo-600 transition-premium shadow-xl shadow-slate-200 dark:shadow-none">
                        {{ __('Apply Filters') }}
                    </button>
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
                                    class="w-full h-11 rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm font-medium text-slate-800 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                    @foreach($certificateTemplates as $tpl)
                                        <option value="{{ $tpl->id }}">{{ $tpl->title }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="cert_min_mode" class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1.5">{{ __('المعيار') }}</label>
                                <select id="cert_min_mode" name="min_mode"
                                    class="w-full h-11 rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm font-medium text-slate-800 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                    <option value="percent">{{ __('نسبة مئوية (%)') }}</option>
                                    <option value="score">{{ __('درجة خام من') }} {{ number_format($quiz->total_score, 1) }}</option>
                                </select>
                            </div>
                            <div>
                                <label for="cert_min_value" class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1.5">{{ __('الحد الأدنى') }}</label>
                                <input id="cert_min_value" type="number" name="min_value" step="0.5" min="0" value="90" required
                                    class="w-full h-11 rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm font-bold text-slate-800 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label for="cert_score_format" class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1.5">{{ __('عرض الدرجة بالشهادة') }}</label>
                                <select id="cert_score_format" name="score_format"
                                    class="w-full h-11 rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm font-medium text-slate-800 focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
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

        <!-- Results Table -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-3 text-start text-sm font-medium text-gray-700">{{ __('Student Name') }}</th>
                        <th class="px-6 py-3 text-start text-sm font-medium text-gray-700">{{ __('Group') }}</th>
                        <th class="px-6 py-3 text-start text-sm font-medium text-gray-700">{{ __('Status') }}</th>
                        <th class="px-6 py-3 text-start text-sm font-medium text-gray-700">{{ __('Submission Type') }}</th>
                        <th class="px-6 py-3 text-start text-sm font-medium text-gray-700">{{ __('Started At') }}</th>
                        <th class="px-6 py-3 text-start text-sm font-medium text-gray-700">{{ __('Submitted At') }}</th>
                        <th class="px-6 py-3 text-start text-sm font-medium text-gray-700">{{ __('Duration') }}</th>
                        <th class="px-6 py-3 text-end text-sm font-medium text-gray-700">{{ __('Score') }}</th>
                        <th class="px-6 py-3 text-center text-sm font-medium text-gray-700">{{ __('Correct Answers') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($attempts as $attempt)
                        @php
                            $totalQuestions = $quiz->questions_count ?? 0;
                            $correctCount = $attempt->getCorrectAnswersCount();
                            $hasCertificate = isset($issuedStudentIdsSet[$attempt->student_id]);
                            $durationSeconds = $attempt->submitted_at ? $attempt->started_at->diffInSeconds($attempt->submitted_at) : null;
                            $durationDisplay = $durationSeconds !== null ? round($durationSeconds / 60, 1) : '-';
                            $groupName = optional($attempt->student->subjects->firstWhere('id', $subject->id))->pivot?->group_id
                                ? optional($availableGroups->firstWhere('id', optional($attempt->student->subjects->firstWhere('id', $subject->id))->pivot?->group_id))->name
                                : __('No Group');
                            $submissionType = match ($attempt->status) {
                                'submitted' => __('Submitted before time ended'),
                                'timed_out' => __('Auto-submitted when time ended'),
                                'absent' => __('Did Not Enter'),
                                default => str_replace('_', ' ', ucfirst($attempt->status)),
                            };
                        @endphp
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4">
                                <div>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <p class="font-medium text-gray-900">{{ $attempt->student->full_name }}</p>
                                        @if ($hasCertificate)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[10px] font-bold text-emerald-700">
                                                <i data-lucide="award" class="w-3 h-3"></i>
                                                {{ __('شهادة صادرة') }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-sm text-gray-500">{{ $attempt->student->phone ?? optional($attempt->user)->email ?? '-' }}</p>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $groupName }}
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <span class="rounded-full px-3 py-1 font-medium {{ $attempt->status === 'absent' ? 'bg-red-100 text-red-700' : ($attempt->status === 'timed_out' ? 'bg-orange-100 text-orange-700' : 'bg-green-100 text-green-700') }}">
                                    {{ __($attempt->status === 'absent' ? 'Did Not Enter' : ($attempt->status === 'timed_out' ? 'Timed Out' : 'Submitted')) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $submissionType }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $attempt->started_at->format('d/m/Y H:i') }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $attempt->submitted_at?->format('d/m/Y H:i') ?? '-' }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                @php
                                    $durationSeconds = $attempt->submitted_at ? $attempt->started_at->diffInSeconds($attempt->submitted_at) : null;
                                    $durationDisplay = $durationSeconds !== null ? round($durationSeconds / 60, 1) : '-';
                                @endphp
                                {{ $durationDisplay }} min
                            </td>
                            <td class="px-6 py-4 text-end">
                                <div class="flex items-center justify-end gap-2">
                                    <div class="text-end">
                                        <p class="text-lg font-bold text-gray-900">
                                            {{ number_format($attempt->score, 1) }} / {{ number_format($quiz->total_score, 1) }}
                                        </p>
                                        @php
                                            $percentage = $quiz->total_score > 0 ? min(($attempt->score / $quiz->total_score) * 100, 100) : 0;
                                        @endphp
                                        @if ($percentage >= 80)
                                            <span class="text-xs text-green-700">{{ __('Excellent') }}</span>
                                        @elseif ($percentage >= 60)
                                            <span class="text-xs text-blue-700">{{ __('Good') }}</span>
                                        @elseif ($percentage >= 40)
                                            <span class="text-xs text-yellow-700">{{ __('Fair') }}</span>
                                        @else
                                            <span class="text-xs text-red-700">{{ __('Poor') }}</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <p class="text-sm font-medium text-gray-900">{{ $correctCount }}/{{ $totalQuestions }}</p>
                                    @if($attempt->is_completed)
                                        <a href="{{ route('quizzes.attempts.show', [$subject, $quiz, $attempt]) }}" 
                                           class="p-1 hover:bg-gray-100 rounded text-blue-600 transition" title="View Details">
                                            <i data-lucide="eye" class="w-4 h-4"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-8 text-center text-gray-500">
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

    <script src="https://cdn.jsdelivr.net/npm/lucide@latest"></script>
    <script>
        lucide.createIcons();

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

            function updateEligibility() {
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
                    hintEl.textContent = '({{ __('لا يوجد طلاب وصلوا للحد الأدنى حالياً') }})';
                    btn.disabled = true;
                    btnLabel.textContent = '{{ __('إصدار الشهادات') }}';
                } else if (toIssue === 0) {
                    hintEl.textContent = '({{ __('كل الطلاب المؤهلين معاهم الشهادة بالفعل') }})';
                    btn.disabled = true;
                    btnLabel.textContent = '{{ __('تم الإصدار للجميع') }}';
                } else {
                    const scoreLabel = mode === 'percent'
                        ? `${minVal}% (${minRawScore.toFixed(1)}/${totalScore.toFixed(1)})`
                        : `${minVal}/${totalScore.toFixed(1)}`;
                    hintEl.textContent = `({{ __('الشرط:') }} ≥ ${scoreLabel})`;
                    btn.disabled = false;
                    btnLabel.textContent = `{{ __('إصدار') }} ${toIssue} {{ __('شهادة الآن') }}`;
                }
            }

            templateSelect.addEventListener('change', updateEligibility);
            modeSelect.addEventListener('change', updateEligibility);
            valueInput.addEventListener('input', updateEligibility);
            updateEligibility();
        })();
    </script>
@endsection
