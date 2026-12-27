@extends('layouts.app')

@section('content')
@php
    $studentQuizzesJson = $quizAttempts->map(function($attempt, $index) {
        $score = $attempt->score;
        $total = (float)($attempt->quiz?->total_score ?? 0);
        $pct   = ($score !== null && $total > 0) ? round(($score / $total) * 100, 1) : null;
        return [
            'id'      => $attempt->id,
            'number'  => $index + 1,
            'title'   => $attempt->quiz?->title ?? '—',
            'subject' => $attempt->quiz?->subject?->name ?? '—',
            'score'   => $score !== null ? (float)$score : null,
            'total'   => $total,
            'pct'     => $pct,
            'date'    => $attempt->submitted_at?->format('d M Y') ?? '—',
            'url'     => ($attempt->quiz && $attempt->quiz->subject) ? route('quizzes.result', [$attempt->quiz->subject, $attempt->quiz, $attempt]) . '?from=profile' : null,
        ];
    })->values();

    $studentSubmissionsJson = $submissions->map(function($sub, $index) {
        $score = $sub->score;
        $total = (float)($sub->assignment?->total_points ?? 0);
        $pct   = ($score !== null && $total > 0) ? round(($score / $total) * 100, 1) : null;
        $statusMap = [
            'submitted' => ['label' => __('مسلّم'), 'class' => 'bg-blue-100 dark:bg-blue-500/15 text-blue-700 dark:text-blue-300'],
            'graded'    => ['label' => __('متصحح'), 'class' => 'bg-emerald-100 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'],
            'late'      => ['label' => __('متأخر'),  'class' => 'bg-amber-100 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300'],
            'missed'    => ['label' => __('فاته'),   'class' => 'bg-red-100 dark:bg-red-500/15 text-red-600 dark:text-red-300'],
            'pending'   => ['label' => __('معلق'),   'class' => 'bg-gray-100 dark:bg-slate-700 text-gray-500 dark:text-gray-400'],
        ];
        $s = $statusMap[$sub->status] ?? $statusMap['pending'];
        return [
            'id'          => $sub->id,
            'number'      => $index + 1,
            'title'       => $sub->assignment?->title ?? '—',
            'subject'     => $sub->assignment?->subject?->name ?? '—',
            'status'      => $sub->status,
            'statusLabel' => $s['label'],
            'statusClass' => $s['class'],
            'score'       => $score !== null ? (float)$score : null,
            'total'       => $total,
            'pct'         => $pct,
            'date'        => $sub->submitted_at?->format('d M Y') ?? '—',
            'url'         => ($sub->assignment && $sub->assignment->subject) ? route('student.assignments.show', [$sub->assignment->subject, $sub->assignment]) . '?from=profile' : null,
        ];
    })->values();
@endphp

<div class="max-w-5xl mx-auto px-4 py-6 pb-40">

    {{-- Header --}}
    <div class="flex items-center justify-between gap-4 mb-6 flex-wrap">
        <div class="flex items-center gap-3">
            <a href="{{ route('student.dashboard') }}"
               class="w-10 h-10 rounded-2xl bg-white dark:bg-slate-800 border border-gray-100 dark:border-slate-700 flex items-center justify-center text-gray-500 hover:bg-gray-50 transition shadow-sm">
                <i data-lucide="{{ app()->getLocale() === 'ar' ? 'arrow-right' : 'arrow-left' }}" class="w-4 h-4"></i>
            </a>
            <div>
                <h1 class="text-2xl font-black app-title leading-tight">{{ __('ملفي الأكاديمي') }}</h1>
                <p class="app-muted text-xs mt-0.5">{{ $student->full_name }} • {{ __('متابعة الدرجات والتحصيل') }}</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('student.profile.export-pdf', ['lang' => 'ar']) }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-indigo-600 text-white text-xs font-bold hover:bg-indigo-700 transition shadow-sm">
                <i data-lucide="download" class="w-4 h-4"></i>
                <span>{{ __('تقرير عربي PDF') }}</span>
            </a>
            <a href="{{ route('student.profile.export-pdf', ['lang' => 'en']) }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl border border-indigo-200 bg-indigo-50 text-indigo-700 text-xs font-bold hover:bg-indigo-100 transition dark:border-indigo-500/30 dark:bg-indigo-500/10 dark:text-indigo-300">
                <i data-lucide="download" class="w-4 h-4"></i>
                <span>English PDF</span>
            </a>
        </div>
    </div>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5 mb-6">
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 p-4 text-center shadow-sm">
            <p class="text-2xl font-black text-blue-600">{{ $totalQuizzesTaken }}</p>
            <p class="text-[11px] font-bold app-muted uppercase tracking-wide mt-1">{{ __('كويزات تم دخولها') }}</p>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 p-4 text-center shadow-sm">
            <p class="text-2xl font-black text-emerald-600">
                <span dir="ltr" class="inline-block">{{ $overallQuizAvg !== null ? $overallQuizAvg . '%' : '—' }}</span>
            </p>
            <p class="text-[11px] font-bold app-muted uppercase tracking-wide mt-1">{{ __('متوسط الكويزات') }}</p>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 p-4 text-center shadow-sm">
            <p class="text-2xl font-black text-indigo-600">{{ $totalAssignmentsSubmitted }}</p>
            <p class="text-[11px] font-bold app-muted uppercase tracking-wide mt-1">{{ __('واجبات تم تسليمها') }}</p>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 p-4 text-center shadow-sm">
            <p class="text-2xl font-black text-violet-600">
                <span dir="ltr" class="inline-block">{{ $overallAssignmentAvg !== null ? $overallAssignmentAvg . '%' : '—' }}</span>
            </p>
            <p class="text-[11px] font-bold app-muted uppercase tracking-wide mt-1">{{ __('متوسط الواجبات') }}</p>
        </div>
    </div>

    {{-- Overall Academic Evaluation Card (Live on Page) --}}
    @php
        if ($overallWeightedPct === null) {
            $evalTier = __('قيد التقييم');
            $evalColor = 'border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200';
            $evalNote = __('لا توجد اختبارات أو واجبات مصححة كافية للتقييم حتى الآن.');
        } elseif ($overallWeightedPct >= 85) {
            $evalTier = __('مستوى ممتاز');
            $evalColor = 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200';
            $evalNote = __('أداء أكاديمي متميز والتزام مستمر في الاختبارات والواجبات.');
        } elseif ($overallWeightedPct >= 75) {
            $evalTier = __('مستوى جيد جدًا');
            $evalColor = 'border-blue-200 bg-blue-50 text-blue-800 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-200';
            $evalNote = __('تقدم أكاديمي قوي مع فرصة ممتازة للوصول لأعلى الدرجات.');
        } elseif ($overallWeightedPct >= 60) {
            $evalTier = __('مستوى جيد — يحتاج متابعة');
            $evalColor = 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200';
            $evalNote = __('أداء مقبول؛ يُنصح بالمراجعة المستمرة واستكمال أي واجبات أو اختبارات فائتة.');
        } else {
            $evalTier = __('يحتاج متابعة أكاديمية عاجلة');
            $evalColor = 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-200';
            $evalNote = __('يُوصى بمتابعة مكثفة بين ولي الأمر والمدرس لتحسين الدرجات والالتزام.');
        }
    @endphp
    <div class="mb-6 rounded-2xl border p-5 {{ $evalColor }}">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider opacity-75">{{ __('التقييم الأكاديمي العام') }}</p>
                <h2 class="mt-1 text-xl font-black">{{ $evalTier }}</h2>
                <p class="mt-1 text-xs font-medium opacity-90">{{ $evalNote }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                @if(isset($completionRate) && $completionRate !== null)
                    <div class="rounded-2xl bg-white/70 px-5 py-3 text-center dark:bg-slate-900/50">
                        <p class="text-2xl font-black" dir="ltr">{{ $completionRate }}%</p>
                        <p class="text-[10px] font-bold opacity-75">{{ __('نسبة الالتزام') }}</p>
                    </div>
                @endif
                <div class="rounded-2xl bg-white/70 px-5 py-3 text-center dark:bg-slate-900/50">
                    <p class="text-2xl font-black" dir="ltr">{{ $overallWeightedPct !== null ? $overallWeightedPct . '%' : '—' }}</p>
                    <p class="text-[10px] font-bold opacity-75">{{ __('المعدل العام') }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Per-Subject & Teacher Summary --}}
    @if($subjectSummaries->isNotEmpty())
        <div class="mb-6 bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 p-5 shadow-sm">
            <h2 class="text-base font-black app-title flex items-center gap-2 mb-4">
                <i data-lucide="layers" class="w-5 h-5 text-indigo-500"></i>
                <span>{{ __('تقييم الأداء حسب المادة والمدرس') }}</span>
            </h2>
            <div class="overflow-x-auto">
                <table class="min-w-[560px] w-full text-right text-sm">
                    <thead>
                        <tr>
                            <th class="px-3 py-2 text-xs font-bold">{{ __('المادة') }}</th>
                            <th class="px-3 py-2 text-xs font-bold">{{ __('المدرس') }}</th>
                            <th class="px-3 py-2 text-xs font-bold">{{ __('الاختبارات (تم / فائت)') }}</th>
                            <th class="px-3 py-2 text-xs font-bold">{{ __('متوسط الاختبارات') }}</th>
                            <th class="px-3 py-2 text-xs font-bold">{{ __('الواجبات') }}</th>
                            <th class="px-3 py-2 text-xs font-bold">{{ __('معدل المادة') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                        @foreach($subjectSummaries as $row)
                            <tr>
                                <td class="px-3 py-3 font-bold app-title">{{ $row['subject_name'] }}</td>
                                <td class="px-3 py-3 text-xs app-muted">
                                    <span class="inline-flex items-center gap-1">
                                        <span>{{ app()->getLocale() === 'ar' ? 'أ.' : __('Mr./Ms.') }}</span>
                                        <bdi dir="auto">{{ $row['teacher_name'] }}</bdi>
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-xs">
                                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 font-bold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">{{ $row['quizzes_taken'] }}</span>
                                    @if($row['quizzes_missed'] > 0)
                                        <span class="rounded-full bg-rose-100 px-2 py-0.5 font-bold text-rose-700 dark:bg-rose-500/15 dark:text-rose-300">{{ $row['quizzes_missed'] }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 font-bold app-title">
                                    <span dir="ltr" class="inline-block">{{ $row['quiz_avg_pct'] !== null ? $row['quiz_avg_pct'] . '%' : '—' }}</span>
                                </td>
                                <td class="px-3 py-3 text-xs app-muted">
                                    {{ $row['assignments_count'] }}
                                    @if($row['assign_avg_pct'] !== null)
                                        <span dir="ltr" class="inline-block ms-1">({{ $row['assign_avg_pct'] }}%)</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 font-black text-indigo-600 dark:text-indigo-400">
                                    <span dir="ltr" class="inline-block">{{ ($row['overall_pct'] ?? null) !== null ? $row['overall_pct'] . '%' : '—' }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if(!empty($smartNotes))
                <div class="mt-5 pt-4 border-t border-slate-100 dark:border-slate-700 space-y-2">
                    <p class="text-xs font-black app-title flex items-center gap-1.5">
                        <i data-lucide="sparkles" class="w-4 h-4 text-indigo-500"></i>
                        <span>{{ app()->getLocale() === 'ar' ? 'تحليل وملاحظات مخصصة لك' : __('Personalized Study Notes') }}</span>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach($smartNotes as $note)
                            @php
                                $noteClasses = match ($note['type']) {
                                    'positive' => 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200',
                                    'warning' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200',
                                    'alert' => 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-200',
                                    default => 'border-indigo-200 bg-indigo-50 text-indigo-800 dark:border-indigo-500/30 dark:bg-indigo-500/10 dark:text-indigo-200',
                                };
                            @endphp
                            <div class="rounded-xl border px-3.5 py-2.5 text-xs font-semibold {{ $noteClasses }}">
                                {{ $note['text'] }}
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- Unit-by-Unit Mastery Evaluation --}}
    @if($unitEvaluations->isNotEmpty())
        <div class="mb-6 bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 p-5 shadow-sm">
            <h2 class="text-base font-black app-title flex items-center gap-2 mb-4">
                <i data-lucide="target" class="w-5 h-5 text-emerald-500"></i>
                <span>{{ __('التقييم التفصيلي على كل وحدة دراسية') }}</span>
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                @foreach($unitEvaluations as $unit)
                    @php
                        $uPct = $unit['pct'];
                        $uBar = $uPct >= 80 ? 'bg-emerald-500' : ($uPct >= 60 ? 'bg-amber-500' : 'bg-rose-500');
                        $uBadge = $uPct >= 80 ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : ($uPct >= 60 ? 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300' : 'bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300');
                        $uText = $uPct >= 80 ? __('ممتاز') : ($uPct >= 60 ? __('جيد') : __('يحتاج مراجعة'));
                    @endphp
                    <div class="rounded-2xl border border-slate-100 dark:border-slate-700 p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="font-bold text-sm app-title">{{ $unit['unit_name'] }}</p>
                                <p class="text-xs app-muted">{{ $unit['subject_name'] }} · {{ $unit['correct_count'] }}/{{ $unit['total_answered'] }} {{ __('إجابة صحيحة') }}</p>
                            </div>
                            <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $uBadge }}">{{ $uText }} ({{ $uPct }}%)</span>
                        </div>
                        <div class="mt-3 h-2 w-full rounded-full bg-slate-100 dark:bg-slate-700 overflow-hidden">
                            <div class="h-full rounded-full {{ $uBar }}" style="width: {{ min($uPct, 100) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Certificates Issued by Teachers --}}
    @if($certificates->isNotEmpty())
        <div class="mb-6 bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-black app-title flex items-center gap-2">
                    <i data-lucide="award" class="w-5 h-5 text-amber-500"></i>
                    <span>{{ __('شهاداتي وتكريماتي') }} ({{ $certificates->count() }})</span>
                </h2>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                @foreach($certificates as $cert)
                    <div class="rounded-2xl border border-amber-200/70 bg-amber-50/40 dark:border-amber-500/20 dark:bg-amber-500/5 p-4 flex flex-col justify-between gap-3">
                        <div>
                            <p class="font-black text-sm app-title">{{ $cert->title }}</p>
                            <p class="text-xs app-muted mt-1">
                                {{ __('المدرس:') }} <strong>أ. {{ $cert->teacher?->name ?? '—' }}</strong>
                            </p>
                            @if($cert->subject)
                                <p class="text-xs app-muted">{{ __('المادة:') }} <strong>{{ $cert->subject->name }}</strong></p>
                            @endif
                            @if($cert->score_text)
                                <p class="text-xs font-bold text-indigo-600 dark:text-indigo-400 mt-1">{{ __('التقدير / الدرجة:') }} {{ $cert->score_text }}</p>
                            @endif
                        </div>
                        <div class="flex items-center justify-between gap-2 pt-2 border-t border-amber-200/50 dark:border-amber-500/10">
                            <span class="text-[10px] app-muted">{{ $cert->issued_at?->format('Y-m-d') }}</span>
                            <a href="{{ route('certificates.download', $cert) }}" class="inline-flex items-center gap-1 rounded-xl bg-indigo-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-indigo-700 transition">
                                <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                <span>{{ __('تحميل PDF') }}</span>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Untaken / Upcoming / Missed Quizzes --}}
    @if($untakenQuizzes->isNotEmpty())
        <div class="mb-6 bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 p-5 shadow-sm">
            <h2 class="text-base font-black app-title flex items-center gap-2 mb-3">
                <i data-lucide="clock" class="w-5 h-5 text-rose-500"></i>
                <span>{{ __('كويزات لم تدخلها بعد / قادمة') }} ({{ $untakenQuizzes->count() }})</span>
            </h2>
            <div class="divide-y divide-gray-100 dark:divide-slate-700">
                @foreach($untakenQuizzes as $quiz)
                    @php $ended = $quiz->end_time && $quiz->end_time->isPast(); @endphp
                    <div class="py-3 flex flex-wrap items-center justify-between gap-2 text-sm">
                        <div>
                            <p class="font-bold app-title">{{ $quiz->title }}</p>
                            <p class="text-xs app-muted">
                                {{ $quiz->subject?->name ?? '—' }} · {{ __('أ.') }} {{ $quiz->subject?->teacher?->name ?? '—' }}
                                @if($quiz->start_time)
                                    · <span dir="ltr">{{ $quiz->start_time->format('d/m h:i A') }}</span>
                                @endif
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            @if($ended)
                                <span class="rounded-full bg-rose-100 dark:bg-rose-500/15 px-2.5 py-1 text-[11px] font-bold text-rose-600 dark:text-rose-300">{{ __('فاته (انتهى)') }}</span>
                            @else
                                <span class="rounded-full bg-amber-100 dark:bg-amber-500/15 px-2.5 py-1 text-[11px] font-bold text-amber-700 dark:text-amber-300">{{ __('قادم / متاح') }}</span>
                                <a href="{{ route('student.quizzes.list', $quiz->subject_id) }}" class="rounded-xl bg-indigo-600 px-3 py-1 text-xs font-bold text-white hover:bg-indigo-700">{{ __('فتح') }}</a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Tabs --}}
    <div x-data="{
        tab: 'quizzes',
        setTab(t) {
            this.tab = t;
            this.$nextTick(() => {
                if (typeof lucide !== 'undefined') lucide.createIcons();
            });
        }
    }">
        <div class="flex gap-1.5 bg-slate-100/90 dark:bg-slate-800/80 rounded-2xl p-1.5 mb-6 overflow-x-auto border border-slate-200/80 dark:border-slate-700/60">
            @foreach([
                ['id' => 'quizzes',     'label' => __('الكويزات ودرجاتها'), 'icon' => 'clipboard-list'],
                ['id' => 'assignments', 'label' => __('الواجبات والتسليم'), 'icon' => 'file-text'],
                ['id' => 'analytics',   'label' => __('التحليل والمستوى'),  'icon' => 'bar-chart-2'],
                ['id' => 'info',        'label' => __('البيانات الشخصية'),  'icon' => 'user'],
                ['id' => 'password',    'label' => __('كلمة السر'),          'icon' => 'key'],
            ] as $t)
                <button
                    @click="setTab('{{ $t['id'] }}')"
                    :class="tab === '{{ $t['id'] }}' ? 'bg-white dark:bg-slate-700 shadow-sm text-indigo-600 dark:text-indigo-400 font-extrabold ring-1 ring-black/5' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-semibold hover:bg-white/60'"
                    class="flex-shrink-0 inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-sm transition whitespace-nowrap">
                    <i data-lucide="{{ $t['icon'] }}" class="w-4 h-4"></i>
                    {{ $t['label'] }}
                </button>
            @endforeach
        </div>

        {{-- Tab: Quizzes --}}
        <div x-show="tab === 'quizzes'" x-cloak>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 shadow-sm overflow-hidden"
                 x-data="{
                    search: '',
                    filter: 'all',
                    page: 1,
                    perPage: 8,
                    items: {{ Js::from($studentQuizzesJson) }},
                    get filteredItems() {
                        return this.items.filter(item => {
                            const matchSearch = !this.search || item.title.toLowerCase().includes(this.search.toLowerCase()) || item.subject.toLowerCase().includes(this.search.toLowerCase());
                            let matchFilter = true;
                            if (this.filter === 'passed') matchFilter = item.pct >= 50;
                            if (this.filter === 'excellent') matchFilter = item.pct >= 85;
                            if (this.filter === 'needs_work') matchFilter = item.pct < 50 && item.pct !== null;
                            return matchSearch && matchFilter;
                        });
                    },
                    get totalPages() {
                        if (this.perPage === 'all') return 1;
                        return Math.max(1, Math.ceil(this.filteredItems.length / Number(this.perPage)));
                    },
                    get paginatedItems() {
                        if (this.perPage === 'all') return this.filteredItems;
                        const start = (this.page - 1) * Number(this.perPage);
                        return this.filteredItems.slice(start, start + Number(this.perPage));
                    },
                    setFilter(f) {
                        this.filter = f;
                        this.page = 1;
                        this.reinitIcons();
                    },
                    setPage(p) {
                        this.page = p;
                        this.reinitIcons();
                    },
                    reinitIcons() {
                        this.$nextTick(() => {
                            if (typeof lucide !== 'undefined') lucide.createIcons();
                        });
                    }
                 }">

                {{-- Toolbar: Two-tier layout --}}
                <div class="p-4 border-b border-gray-100 dark:border-slate-700/80 bg-slate-50/80 dark:bg-slate-800/60 space-y-3">
                    {{-- Row 1: Search Input + Per-Page / Counter --}}
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 px-3.5 py-2 rounded-xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-700/90 focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/20 transition w-full sm:w-80 shadow-sm">
                            <i data-lucide="search" class="w-4 h-4 text-gray-400 shrink-0"></i>
                            <input type="text"
                                   x-model="search"
                                   @input="page = 1"
                                   placeholder="{{ __('بحث باسم الكويز أو المادة...') }}"
                                   class="w-full bg-transparent border-0 p-0 text-xs app-title placeholder:text-gray-400 focus:outline-none focus:ring-0">
                            <button type="button" x-show="search" @click="search = ''; page = 1" class="text-gray-400 hover:text-gray-600 p-0.5" style="display: none;">
                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>

                        <div class="flex items-center gap-2.5 justify-between sm:justify-end">
                            <span class="text-xs text-gray-500 dark:text-gray-400 font-medium hidden sm:inline" x-text="`عرض ${paginatedItems.length} من أصل ${filteredItems.length}`"></span>
                            <div class="flex items-center gap-1.5 bg-white dark:bg-slate-700 border border-gray-200 dark:border-slate-600 rounded-xl px-2.5 py-1.5 shadow-sm text-xs">
                                <span class="text-gray-400 text-[11px] font-bold">{{ __('عرض:') }}</span>
                                <select x-model="perPage" @change="page = 1" class="bg-transparent border-0 text-xs font-bold text-gray-700 dark:text-gray-200 focus:outline-none cursor-pointer">
                                    <option value="6">6 {{ __('بالصفحة') }}</option>
                                    <option value="8">8 {{ __('بالصفحة') }}</option>
                                    <option value="12">12 {{ __('بالصفحة') }}</option>
                                    <option value="all">{{ __('عرض الكل') }}</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- Row 2: Filter Pills --}}
                    <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pt-0.5">
                        <button type="button" @click="setFilter('all')"
                                :class="filter === 'all' ? 'bg-indigo-600 text-white shadow-sm ring-2 ring-indigo-600/20' : 'bg-white dark:bg-slate-700 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-slate-600 hover:bg-gray-100'"
                                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-bold transition shrink-0">
                            <span>{{ __('الكل') }}</span>
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold"
                                  :class="filter === 'all' ? 'bg-white/20 text-white' : 'bg-gray-100 dark:bg-slate-600 text-gray-600 dark:text-gray-300'"
                                  x-text="items.length"></span>
                        </button>
                        <button type="button" @click="setFilter('excellent')"
                                :class="filter === 'excellent' ? 'bg-emerald-600 text-white shadow-sm ring-2 ring-emerald-600/20' : 'bg-white dark:bg-slate-700 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-500/30 hover:bg-emerald-50'"
                                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-bold transition shrink-0">
                            <span>{{ __('ممتاز (≥85%)') }}</span>
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold"
                                  :class="filter === 'excellent' ? 'bg-white/20 text-white' : 'bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300'"
                                  x-text="items.filter(i => i.pct >= 85).length"></span>
                        </button>
                        <button type="button" @click="setFilter('passed')"
                                :class="filter === 'passed' ? 'bg-blue-600 text-white shadow-sm ring-2 ring-blue-600/20' : 'bg-white dark:bg-slate-700 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-blue-500/30 hover:bg-blue-50'"
                                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-bold transition shrink-0">
                            <span>{{ __('ناجح (≥50%)') }}</span>
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold"
                                  :class="filter === 'passed' ? 'bg-white/20 text-white' : 'bg-blue-100 dark:bg-blue-500/20 text-blue-700 dark:text-blue-300'"
                                  x-text="items.filter(i => i.pct >= 50 && i.pct < 85).length"></span>
                        </button>
                        <button type="button" @click="setFilter('needs_work')"
                                :class="filter === 'needs_work' ? 'bg-red-600 text-white shadow-sm ring-2 ring-red-600/20' : 'bg-white dark:bg-slate-700 text-red-700 dark:text-red-400 border border-red-200 dark:border-red-500/30 hover:bg-red-50'"
                                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-bold transition shrink-0">
                            <span>{{ __('يحتاج تحسين (<50%)') }}</span>
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold"
                                  :class="filter === 'needs_work' ? 'bg-white/20 text-white' : 'bg-red-100 dark:bg-red-500/20 text-red-700 dark:text-red-300'"
                                  x-text="items.filter(i => i.pct !== null && i.pct < 50).length"></span>
                        </button>
                    </div>
                </div>

                {{-- Rows --}}
                <div class="divide-y divide-gray-100 dark:divide-slate-700/60">
                    <template x-if="paginatedItems.length === 0">
                        <div class="px-5 py-12 text-center app-muted text-sm italic">
                            <i data-lucide="clipboard-x" class="w-8 h-8 mx-auto mb-2 opacity-50"></i>
                            {{ __('لا توجد كويزات تطابق الفلتر.') }}
                        </div>
                    </template>

                    <template x-for="item in paginatedItems" :key="item.id">
                        <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-gray-50/70 dark:hover:bg-slate-700/40 transition">
                            <div class="flex items-center gap-3 min-w-0 flex-1">
                                <span class="w-7 h-7 rounded-lg bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-xs font-bold shrink-0"
                                      x-text="item.number"></span>
                                <div class="min-w-0 flex-1">
                                    <p class="font-bold app-title text-sm truncate" x-text="item.title"></p>
                                    <p class="text-[11px] app-muted mt-0.5">
                                        <span class="text-indigo-600 dark:text-indigo-400 font-semibold" x-text="item.subject"></span>
                                        <span class="mx-1 opacity-50">•</span>
                                        <span x-text="item.date"></span>
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-4 shrink-0 justify-between sm:justify-end">
                                <div class="flex items-center gap-2">
                                    <div class="w-20 hidden md:block" x-show="item.score !== null">
                                        <div class="h-1.5 bg-gray-100 dark:bg-slate-700 rounded-full overflow-hidden">
                                            <div class="h-full rounded-full transition-all"
                                                 :class="item.pct >= 70 ? 'bg-emerald-500' : (item.pct >= 50 ? 'bg-amber-500' : 'bg-red-500')"
                                                 :style="'width:' + Math.min(item.pct, 100) + '%'"></div>
                                        </div>
                                    </div>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold"
                                          :class="item.pct >= 70 ? 'bg-emerald-100 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : (item.pct >= 50 ? 'bg-amber-100 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300' : 'bg-red-100 dark:bg-red-500/15 text-red-600 dark:text-red-300')">
                                        <span x-text="item.score"></span> / <span x-text="item.total"></span>
                                        <span class="text-[10px] opacity-80">(<span x-text="item.pct"></span>%)</span>
                                    </span>
                                </div>

                                <template x-if="item.url">
                                    <a :href="item.url"
                                       class="px-3 py-1.5 rounded-xl bg-blue-50 dark:bg-blue-500/10 text-blue-600 dark:text-blue-400 hover:bg-blue-100 text-xs font-bold transition inline-flex items-center gap-1">
                                        <span>{{ __('عرض النتيجة') }}</span>
                                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                    </a>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Pagination Footer --}}
                <div class="px-5 py-3 border-t border-gray-100 dark:border-slate-700/80 bg-gray-50/30 dark:bg-slate-800/30 flex items-center justify-between text-xs"
                     x-show="totalPages > 1">
                    <span class="app-muted">{{ __('صفحة') }} <span class="font-bold text-slate-800 dark:text-slate-200" x-text="page"></span> {{ __('من') }} <span class="font-bold text-slate-800 dark:text-slate-200" x-text="totalPages"></span></span>
                    <div class="flex items-center gap-1">
                        <button type="button" @click="setPage(page - 1)" :disabled="page === 1" class="px-2.5 py-1 rounded-lg border border-gray-200 dark:border-slate-600 hover:bg-gray-100 dark:hover:bg-slate-700 disabled:opacity-30">{{ __('السابق') }}</button>
                        <button type="button" @click="setPage(page + 1)" :disabled="page === totalPages" class="px-2.5 py-1 rounded-lg border border-gray-200 dark:border-slate-600 hover:bg-gray-100 dark:hover:bg-slate-700 disabled:opacity-30">{{ __('التالي') }}</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Tab: Assignments --}}
        <div x-show="tab === 'assignments'" x-cloak>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 shadow-sm overflow-hidden"
                 x-data="{
                    search: '',
                    filter: 'all',
                    page: 1,
                    perPage: 8,
                    items: {{ Js::from($studentSubmissionsJson) }},
                    get filteredItems() {
                        return this.items.filter(item => {
                            const matchSearch = !this.search || item.title.toLowerCase().includes(this.search.toLowerCase()) || item.subject.toLowerCase().includes(this.search.toLowerCase());
                            const matchFilter = this.filter === 'all' || item.status === this.filter;
                            return matchSearch && matchFilter;
                        });
                    },
                    get totalPages() {
                        if (this.perPage === 'all') return 1;
                        return Math.max(1, Math.ceil(this.filteredItems.length / Number(this.perPage)));
                    },
                    get paginatedItems() {
                        if (this.perPage === 'all') return this.filteredItems;
                        const start = (this.page - 1) * Number(this.perPage);
                        return this.filteredItems.slice(start, start + Number(this.perPage));
                    },
                    setFilter(f) {
                        this.filter = f;
                        this.page = 1;
                        this.reinitIcons();
                    },
                    setPage(p) {
                        this.page = p;
                        this.reinitIcons();
                    },
                    reinitIcons() {
                        this.$nextTick(() => {
                            if (typeof lucide !== 'undefined') lucide.createIcons();
                        });
                    }
                 }">

                {{-- Toolbar: Two-tier layout --}}
                <div class="p-4 border-b border-gray-100 dark:border-slate-700/80 bg-slate-50/80 dark:bg-slate-800/60 space-y-3">
                    {{-- Row 1: Search Input + Per-Page / Counter --}}
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 px-3.5 py-2 rounded-xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-700/90 focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/20 transition w-full sm:w-80 shadow-sm">
                            <i data-lucide="search" class="w-4 h-4 text-gray-400 shrink-0"></i>
                            <input type="text"
                                   x-model="search"
                                   @input="page = 1"
                                   placeholder="{{ __('بحث باسم الواجب...') }}"
                                   class="w-full bg-transparent border-0 p-0 text-xs app-title placeholder:text-gray-400 focus:outline-none focus:ring-0">
                            <button type="button" x-show="search" @click="search = ''; page = 1" class="text-gray-400 hover:text-gray-600 p-0.5" style="display: none;">
                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>

                        <div class="flex items-center gap-2.5 justify-between sm:justify-end">
                            <span class="text-xs text-gray-500 dark:text-gray-400 font-medium hidden sm:inline" x-text="`عرض ${paginatedItems.length} من أصل ${filteredItems.length}`"></span>
                            <div class="flex items-center gap-1.5 bg-white dark:bg-slate-700 border border-gray-200 dark:border-slate-600 rounded-xl px-2.5 py-1.5 shadow-sm text-xs">
                                <span class="text-gray-400 text-[11px] font-bold">{{ __('عرض:') }}</span>
                                <select x-model="perPage" @change="page = 1" class="bg-transparent border-0 text-xs font-bold text-gray-700 dark:text-gray-200 focus:outline-none cursor-pointer">
                                    <option value="6">6 {{ __('بالصفحة') }}</option>
                                    <option value="8">8 {{ __('بالصفحة') }}</option>
                                    <option value="12">12 {{ __('بالصفحة') }}</option>
                                    <option value="all">{{ __('عرض الكل') }}</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- Row 2: Filter Pills --}}
                    <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pt-0.5">
                        <button type="button" @click="setFilter('all')"
                                :class="filter === 'all' ? 'bg-indigo-600 text-white shadow-sm ring-2 ring-indigo-600/20' : 'bg-white dark:bg-slate-700 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-slate-600 hover:bg-gray-100'"
                                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-bold transition shrink-0">
                            <span>{{ __('الكل') }}</span>
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold"
                                  :class="filter === 'all' ? 'bg-white/20 text-white' : 'bg-gray-100 dark:bg-slate-600 text-gray-600 dark:text-gray-300'"
                                  x-text="items.length"></span>
                        </button>
                        <button type="button" @click="setFilter('graded')"
                                :class="filter === 'graded' ? 'bg-emerald-600 text-white shadow-sm ring-2 ring-emerald-600/20' : 'bg-white dark:bg-slate-700 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-500/30 hover:bg-emerald-50'"
                                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-bold transition shrink-0">
                            <span>{{ __('متصحح') }}</span>
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold"
                                  :class="filter === 'graded' ? 'bg-white/20 text-white' : 'bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300'"
                                  x-text="items.filter(i => i.status === 'graded').length"></span>
                        </button>
                        <button type="button" @click="setFilter('submitted')"
                                :class="filter === 'submitted' ? 'bg-blue-600 text-white shadow-sm ring-2 ring-blue-600/20' : 'bg-white dark:bg-slate-700 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-blue-500/30 hover:bg-blue-50'"
                                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-bold transition shrink-0">
                            <span>{{ __('مسلّم') }}</span>
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold"
                                  :class="filter === 'submitted' ? 'bg-white/20 text-white' : 'bg-blue-100 dark:bg-blue-500/20 text-blue-700 dark:text-blue-300'"
                                  x-text="items.filter(i => i.status === 'submitted').length"></span>
                        </button>
                    </div>
                </div>

                <div class="divide-y divide-gray-100 dark:divide-slate-700/60">
                    <template x-if="paginatedItems.length === 0">
                        <div class="px-5 py-12 text-center app-muted text-sm italic">
                            <i data-lucide="file-x" class="w-8 h-8 mx-auto mb-2 opacity-50"></i>
                            {{ __('لا توجد واجبات مطابقة.') }}
                        </div>
                    </template>

                    <template x-for="item in paginatedItems" :key="item.id">
                        <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-gray-50/70 dark:hover:bg-slate-700/40 transition">
                            <div class="flex items-center gap-3 min-w-0 flex-1">
                                <span class="w-7 h-7 rounded-lg bg-gray-100 dark:bg-slate-700 flex items-center justify-center text-xs font-bold text-gray-500 shrink-0"
                                      x-text="item.number"></span>
                                <div class="min-w-0 flex-1">
                                    <p class="font-bold app-title text-sm truncate" x-text="item.title"></p>
                                    <p class="text-[11px] app-muted mt-0.5">
                                        <span class="text-indigo-600 dark:text-indigo-400 font-semibold" x-text="item.subject"></span>
                                        <span class="mx-1 opacity-50">•</span>
                                        <span>{{ __('تاريخ التسليم:') }}</span>
                                        <span x-text="item.date"></span>
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-3 shrink-0">
                                <span class="inline-flex px-2.5 py-1 rounded-lg text-xs font-bold"
                                      :class="item.statusClass"
                                      x-text="item.statusLabel"></span>

                                <template x-if="item.score !== null">
                                    <span class="text-xs font-bold text-indigo-600">
                                        <span x-text="item.score"></span> / <span x-text="item.total"></span>
                                    </span>
                                </template>

                                <template x-if="item.url">
                                    <a :href="item.url" class="p-2 rounded-xl text-blue-600 hover:bg-blue-50 dark:hover:bg-slate-700 transition">
                                        <i data-lucide="external-link" class="w-4 h-4"></i>
                                    </a>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="px-5 py-3 border-t border-gray-100 dark:border-slate-700/80 bg-gray-50/30 dark:bg-slate-800/30 flex items-center justify-between text-xs"
                     x-show="totalPages > 1">
                    <span class="app-muted">{{ __('صفحة') }} <span class="font-bold text-slate-800 dark:text-slate-200" x-text="page"></span> {{ __('من') }} <span class="font-bold text-slate-800 dark:text-slate-200" x-text="totalPages"></span></span>
                    <div class="flex items-center gap-1">
                        <button type="button" @click="setPage(page - 1)" :disabled="page === 1" class="px-2.5 py-1 rounded-lg border border-gray-200 dark:border-slate-600 disabled:opacity-30">{{ __('السابق') }}</button>
                        <button type="button" @click="setPage(page + 1)" :disabled="page === totalPages" class="px-2.5 py-1 rounded-lg border border-gray-200 dark:border-slate-600 disabled:opacity-30">{{ __('التالي') }}</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Tab: Analytics --}}
        <div x-show="tab === 'analytics'" x-cloak>
            <div class="space-y-5">
                {{-- Quiz stats per subject --}}
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 p-5 shadow-sm">
                    <h2 class="font-bold app-title text-base mb-4 flex items-center gap-2">
                        <i data-lucide="award" class="w-4 h-4 text-emerald-600"></i>
                        {{ __('متوسط الكويزات لكل مادة') }}
                    </h2>
                    @if($quizStatsBySubject->isEmpty())
                        <p class="app-muted text-sm italic">{{ __('مفيش بيانات كافية.') }}</p>
                    @else
                        <div class="space-y-4">
                            @foreach($quizStatsBySubject as $stat)
                                @php
                                    $pct = $stat['avg_score'] ?? 0;
                                    $barColor = $pct >= 70 ? 'bg-emerald-500' : ($pct >= 50 ? 'bg-amber-500' : 'bg-red-500');
                                @endphp
                                <div class="bg-gray-50/60 dark:bg-slate-700/30 p-3.5 rounded-xl border border-gray-100 dark:border-slate-700">
                                    <div class="flex items-center justify-between text-sm mb-2">
                                        <span class="font-bold app-title">{{ $stat['subject_name'] }}</span>
                                        <span class="font-extrabold {{ $pct >= 70 ? 'text-emerald-600' : ($pct >= 50 ? 'text-amber-600' : 'text-red-600') }}">
                                            {{ $stat['avg_score'] !== null ? $stat['avg_score'] . '%' : '—' }}
                                            <span class="text-xs font-normal app-muted">({{ $stat['count'] }} {{ __('كويز') }})</span>
                                        </span>
                                    </div>
                                    <div class="h-2 bg-gray-200 dark:bg-slate-700 rounded-full overflow-hidden">
                                        <div class="h-full {{ $barColor }} rounded-full transition-all" style="width: {{ min($pct, 100) }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Assignment stats per subject --}}
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 p-5 shadow-sm">
                    <h2 class="font-bold app-title text-base mb-4 flex items-center gap-2">
                        <i data-lucide="file-check" class="w-4 h-4 text-indigo-600"></i>
                        {{ __('متوسط الواجبات لكل مادة') }}
                    </h2>
                    @if($assignmentStatsBySubject->isEmpty())
                        <p class="app-muted text-sm italic">{{ __('مفيش بيانات كافية.') }}</p>
                    @else
                        <div class="space-y-4">
                            @foreach($assignmentStatsBySubject as $stat)
                                @php
                                    $pct = $stat['avg_score'] ?? 0;
                                    $barColor = $pct >= 70 ? 'bg-emerald-500' : ($pct >= 50 ? 'bg-amber-500' : 'bg-red-500');
                                @endphp
                                <div class="bg-gray-50/60 dark:bg-slate-700/30 p-3.5 rounded-xl border border-gray-100 dark:border-slate-700">
                                    <div class="flex items-center justify-between text-sm mb-2">
                                        <span class="font-bold app-title">{{ $stat['subject_name'] }}</span>
                                        <span class="font-extrabold {{ $pct >= 70 ? 'text-emerald-600' : ($pct >= 50 ? 'text-amber-600' : 'text-red-600') }}">
                                            {{ $stat['avg_score'] }}%
                                            <span class="text-xs font-normal app-muted">({{ $stat['count'] }} {{ __('واجب') }})</span>
                                        </span>
                                    </div>
                                    <div class="h-2 bg-gray-200 dark:bg-slate-700 rounded-full overflow-hidden">
                                        <div class="h-full {{ $barColor }} rounded-full transition-all" style="width: {{ min($pct, 100) }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Tab: Personal Info --}}
        <div x-show="tab === 'info'" x-cloak>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 p-6 shadow-sm">
                <h2 class="font-bold app-title text-base mb-4">{{ __('البيانات الشخصية') }}</h2>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="text-xs font-bold app-muted uppercase tracking-wide mb-1">{{ __('الاسم الكامل') }}</dt>
                        <dd class="font-semibold app-title">{{ $student->full_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold app-muted uppercase tracking-wide mb-1">{{ __('رقم التليفون (اسم الدخول)') }}</dt>
                        <dd class="font-semibold app-title font-mono" dir="ltr">{{ $student->phone ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold app-muted uppercase tracking-wide mb-1">{{ __('رقم ولي الأمر') }}</dt>
                        <dd class="font-semibold app-title font-mono" dir="ltr">{{ $student->parents_phone ?? '—' }}</dd>
                    </div>
                </dl>

                <hr class="my-5 border-gray-100 dark:border-slate-700">

                <h3 class="font-bold app-title text-sm mb-3">{{ __('المواد والمدرسين المشترك معهم') }}</h3>
                <div class="flex flex-wrap gap-2">
                    @foreach($subjects as $subject)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-50 dark:bg-indigo-500/10 text-indigo-700 dark:text-indigo-300 rounded-xl text-sm font-semibold">
                            <i data-lucide="book-open" class="w-3.5 h-3.5"></i>
                            {{ $subject->name }}
                            <span class="text-indigo-400">·</span>
                            <span class="text-xs font-normal">{{ $subject->teacher?->name ?? '—' }}</span>
                        </span>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Tab: Change Password --}}
        <div x-show="tab === 'password'" x-cloak>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 p-6 shadow-sm max-w-md">
                <h2 class="font-bold app-title text-base mb-4">{{ __('تغيير كلمة السر') }}</h2>
                <form method="POST" action="{{ route('student.profile.password') }}">
                    @csrf
                    @method('PUT')

                    <div class="space-y-4">
                        <div>
                            <x-input-label for="current_password" :value="__('كلمة السر الحالية')" />
                            <x-text-input id="current_password" class="block mt-1 w-full" type="password" name="current_password" required />
                            <x-input-error :messages="$errors->get('current_password')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="password" :value="__('كلمة السر الجديدة')" />
                            <x-text-input id="password" class="block mt-1 w-full" type="password" name="password" required />
                            <x-input-error :messages="$errors->get('password')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="password_confirmation" :value="__('تأكيد كلمة السر الجديدة')" />
                            <x-text-input id="password_confirmation" class="block mt-1 w-full" type="password" name="password_confirmation" required />
                        </div>
                    </div>

                    <x-primary-button class="mt-5">{{ __('حفظ كلمة السر') }}</x-primary-button>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof lucide !== 'undefined') lucide.createIcons();
    });
</script>
@endpush
@endsection
