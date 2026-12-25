@extends('layouts.app')

@section('content')
@php
    $locale = app()->getLocale();
    $isRtl  = $locale === 'ar';
    $studentLoginUrl = route('student.login');
@endphp

<div class="mx-auto max-w-5xl space-y-6 pb-40">

    {{-- ═══════════ HEADER ═══════════ --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            @if(isset($subject))
                <a href="{{ route('subjects.show', $subject) }}"
                   class="w-9 h-9 flex items-center justify-center rounded-xl bg-gray-100 dark:bg-slate-700 text-gray-500 hover:bg-gray-200 transition shrink-0">
                    <i data-lucide="{{ $isRtl ? 'arrow-right' : 'arrow-left' }}" class="w-4 h-4"></i>
                </a>
            @endif
            <div>
                <h1 class="text-xl font-extrabold app-title leading-tight">{{ $student->full_name }}</h1>
                @if(isset($subject))
                    <p class="text-xs app-muted mt-0.5">{{ $subject->name }}</p>
                @endif
            </div>
        </div>

        {{-- Quick Status Badges + Student Login Link --}}
        <div class="flex items-center flex-wrap gap-2">
            @if(isset($stats))
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold
                    {{ $stats['paid_this_month'] ? 'bg-emerald-100 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : 'bg-red-100 dark:bg-red-500/15 text-red-700 dark:text-red-300' }}">
                    <i data-lucide="{{ $stats['paid_this_month'] ? 'check-circle' : 'x-circle' }}" class="w-3.5 h-3.5"></i>
                    {{ $stats['paid_this_month'] ? __('مدفوع الشهر') : __('غير مدفوع') }}
                </span>
                @if(isset($studentGroup))
                    <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-bold bg-purple-100 dark:bg-purple-500/15 text-purple-700 dark:text-purple-300">
                        <i data-lucide="users" class="w-3.5 h-3.5"></i>
                        {{ $studentGroup->name }}
                    </span>
                @endif
                <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-bold
                    {{ $stats['trend'] === 'up' ? 'bg-blue-100 text-blue-700' : ($stats['trend'] === 'down' ? 'bg-orange-100 text-orange-700' : 'bg-gray-100 text-gray-600') }}">
                    <i data-lucide="{{ $stats['trend'] === 'up' ? 'trending-up' : ($stats['trend'] === 'down' ? 'trending-down' : 'minus') }}" class="w-3.5 h-3.5"></i>
                    {{ __($stats['performance_label']) }}
                </span>
            @endif
            @isset($subject)
                <a href="{{ route('subject.students.report-pdf', [$subject, $student, 'lang' => 'ar']) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700 transition shadow-sm">
                    <i data-lucide="file-down" class="w-3.5 h-3.5"></i>
                    {{ __('تقرير ولي الأمر PDF') }}
                </a>
                <a href="{{ route('subject.students.report-pdf', [$subject, $student, 'lang' => 'en']) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 transition dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                    <i data-lucide="file-down" class="w-3.5 h-3.5"></i>
                    EN PDF
                </a>
            @endisset
            {{-- Student Login Link --}}
            @if($student->phone)
                <a href="{{ $studentLoginUrl }}"
                   target="_blank"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-indigo-600 text-white hover:bg-indigo-700 transition">
                    <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                    {{ __('لينك الطالب') }}
                </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 dark:border-emerald-500/20 bg-emerald-50 dark:bg-emerald-500/10 px-4 py-3 text-emerald-700 dark:text-emerald-300 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    {{-- ═══════════ KPI STRIP ═══════════ --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 p-4 shadow-sm">
            <p class="text-[11px] font-bold app-muted uppercase tracking-wide">{{ __('التليفون') }}</p>
            <p class="mt-1.5 text-base font-bold app-title" dir="ltr">{{ $student->phone ?? '—' }}</p>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 p-4 shadow-sm">
            <p class="text-[11px] font-bold app-muted uppercase tracking-wide">{{ __('ولي الأمر') }}</p>
            <p class="mt-1.5 text-base font-bold app-title" dir="ltr">{{ $student->parents_phone ?: '—' }}</p>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 p-4 shadow-sm">
            <p class="text-[11px] font-bold app-muted uppercase tracking-wide">{{ __('دفع الشهر') }}</p>
            <p class="mt-1.5 text-xl font-black {{ ($stats['paid_this_month'] ?? false) ? 'text-emerald-600' : 'text-red-600' }}">
                {{ $stats['paid_this_month_amount'] ?? 0 }} <span class="text-sm font-bold app-muted">{{ __('EGP') }}</span>
            </p>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 p-4 shadow-sm">
            <p class="text-[11px] font-bold app-muted uppercase tracking-wide">{{ __('متوسط الكويزات') }}</p>
            <p class="mt-1.5 text-xl font-black
                @if(isset($stats['average_score']) && $stats['average_score'] !== null)
                    {{ $stats['average_score'] >= 70 ? 'text-emerald-600' : ($stats['average_score'] >= 50 ? 'text-amber-600' : 'text-red-600') }}
                @else text-gray-400 @endif">
                {{ isset($stats['average_score']) && $stats['average_score'] !== null ? number_format($stats['average_score'], 1).'%' : '—' }}
            </p>
        </div>
    </div>

    {{-- ═══════════ STUDENT PORTAL ACCESS CARD (LIKE QUIZ LINK CARD) ═══════════ --}}
    <div class="rounded-2xl border border-sky-200 bg-sky-50/80 p-5 sm:p-6 dark:border-sky-500/20 dark:bg-sky-500/10 shadow-sm transition hover:shadow-md"
         x-data="{
            copiedLink: false,
            copiedMsg: false,
            link: '{{ $studentLoginUrl }}',
            phone: '{{ $student->phone ?? '' }}',
            name: '{{ addslashes($student->full_name) }}',
            copyLink() {
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(this.link);
                } else {
                    const input = this.$refs.linkInput;
                    input.select();
                    document.execCommand('copy');
                }
                this.copiedLink = true;
                setTimeout(() => this.copiedLink = false, 2500);
            },
            copyMessage() {
                const msg = `مرحباً ${this.name}،\nرابط دخولك لحسابك في منصة علمني لمتابعة كويزاتك وواجباتك ودرجاتك:\n${this.link}\nرقم الموبايل (اسم الدخول): ${this.phone}\n(كلمة المرور خاصة بك — تقدر تغيرها من داخل بروفايلك).`;
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(msg);
                } else {
                    const temp = document.createElement('textarea');
                    temp.value = msg;
                    document.body.appendChild(temp);
                    temp.select();
                    document.execCommand('copy');
                    document.body.removeChild(temp);
                }
                this.copiedMsg = true;
                setTimeout(() => this.copiedMsg = false, 2500);
            }
         }">
        {{-- Card Header: Title & Action Buttons --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-start sm:items-center gap-3.5 min-w-0">
                <div class="w-11 h-11 rounded-2xl bg-sky-600 text-white flex items-center justify-center shrink-0 shadow-md shadow-sky-600/20 me-1">
                    <i data-lucide="link" class="w-5 h-5"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="text-base font-extrabold text-sky-950 dark:text-sky-100 leading-snug">{{ __('رابط بوابة الطالب الخاصة بالمنصة') }}</h3>
                    <p class="text-xs text-sky-800/80 dark:text-sky-300/80 mt-1 leading-relaxed">
                        {{ __('ابعت اللينك ده للطالب عشان يدخل على حسابه بالموبايل ويشوف كل كويزاته وواجباته ودرجاته دايركت.') }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap shrink-0">
                <button type="button"
                        @click="copyLink()"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold bg-sky-600 hover:bg-sky-700 text-white transition shadow-sm">
                    <i :data-lucide="copiedLink ? 'check' : 'copy'" class="w-4 h-4"></i>
                    <span x-text="copiedLink ? '{{ __('تم نسخ الرابط!') }}' : '{{ __('نسخ الرابط') }}'"></span>
                </button>
                <button type="button"
                        @click="copyMessage()"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-sky-300 dark:border-sky-500/30 hover:bg-sky-100/60 dark:hover:bg-slate-700 transition shadow-sm">
                    <i :data-lucide="copiedMsg ? 'check' : 'message-circle'" class="w-4 h-4 text-sky-600 dark:text-sky-400"></i>
                    <span x-text="copiedMsg ? '{{ __('تم نسخ رسالة الواتساب!') }}' : '{{ __('نسخ بيانات الدخول (واتساب)') }}'"></span>
                </button>
            </div>
        </div>

        {{-- URL Full-Width Input Box --}}
        <div class="mt-4">
            <input type="text"
                   readonly
                   x-ref="linkInput"
                   :value="link"
                   class="w-full rounded-xl border border-sky-200 dark:border-sky-500/30 bg-white dark:bg-slate-800 px-4 py-3 text-xs font-semibold text-slate-800 dark:text-slate-100 shadow-inner select-all focus:outline-none tracking-wide"
                   dir="ltr">
        </div>

        {{-- Credentials & Direct Test Link Strip --}}
        <div class="mt-3.5 pt-1 flex items-center justify-between flex-wrap gap-2.5 text-xs">
            <div class="flex items-center gap-2.5 flex-wrap">
                <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-white dark:bg-slate-800 border border-sky-200 dark:border-sky-500/30 text-slate-700 dark:text-slate-200 shadow-xs">
                    <i data-lucide="phone" class="w-3.5 h-3.5 text-sky-600"></i>
                    <span>{{ __('رقم الدخول (الموبايل):') }}</span>
                    <strong class="font-bold text-sky-950 dark:text-sky-100 font-mono" dir="ltr">{{ $student->phone ?? '—' }}</strong>
                </span>

                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/80 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-400">
                    <i data-lucide="shield-check" class="w-3.5 h-3.5 text-emerald-500"></i>
                    <span>{{ __('كلمة المرور خاصة بالطالب ومحمية') }}</span>
                </span>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <a href="{{ $studentLoginUrl }}" target="_blank"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-sky-700 dark:text-sky-300 hover:text-sky-900 hover:bg-white/70 dark:hover:bg-slate-800/70 transition">
                    <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                    <span>{{ __('فتح صفحة دخول الطالب') }}</span>
                </a>
            </div>
        </div>
    </div>

    @if(!isset($subject))
        <div class="rounded-xl border border-yellow-200 bg-yellow-50 dark:bg-yellow-500/10 px-4 py-3 text-yellow-800 dark:text-yellow-300 text-sm">
            {{ __('This student is not linked to a specific subject view yet.') }}
        </div>
    @else

    {{-- ═══════════ TABS ═══════════ --}}
    <div x-data="{
        tab: new URLSearchParams(window.location.search).get('tab') || (window.location.hash ? window.location.hash.replace('#', '') : 'quizzes'),
        setTab(t) {
            this.tab = t;
            try {
                const url = new URL(window.location);
                url.searchParams.set('tab', t);
                window.history.replaceState({}, '', url);
            } catch(e) {}
            this.$nextTick(() => {
                if (typeof lucide !== 'undefined') lucide.createIcons();
            });
        },
        init() {
            this.$nextTick(() => {
                if (typeof lucide !== 'undefined') lucide.createIcons();
            });
        }
    }">
        {{-- Tab Bar --}}
        <div class="flex gap-1.5 bg-slate-100/90 dark:bg-slate-800/80 rounded-2xl p-1.5 mb-6 overflow-x-auto border border-slate-200/80 dark:border-slate-700/60">
            @foreach([
                ['id' => 'quizzes',      'label' => __('الكويزات'),          'icon' => 'clipboard-list'],
                ['id' => 'assignments',  'label' => __('الواجبات'),          'icon' => 'file-text'],
                ['id' => 'videos',       'label' => __('الفيديوهات'),        'icon' => 'play-circle'],
                ['id' => 'payments',     'label' => __('المدفوعات'),         'icon' => 'credit-card'],
                ['id' => 'certificates', 'label' => __('الشهادات'),          'icon' => 'award'],
                ['id' => 'edit',         'label' => __('تعديل البيانات'),    'icon' => 'settings'],
            ] as $t)
                <button
                    type="button"
                    @click="setTab('{{ $t['id'] }}')"
                    :class="tab === '{{ $t['id'] }}' ? 'bg-white dark:bg-slate-700 shadow-sm text-indigo-600 dark:text-indigo-400 font-extrabold ring-1 ring-black/5' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white font-semibold hover:bg-white/60'"
                    class="flex-shrink-0 inline-flex items-center gap-2.5 px-4 py-2.5 rounded-xl text-sm transition whitespace-nowrap">
                    <i data-lucide="{{ $t['icon'] }}" class="w-4 h-4"></i>
                    <span>{{ $t['label'] }}</span>
                </button>
            @endforeach
        </div>

        {{-- ─────────────────────────────────────────
             TAB: QUIZZES
        ───────────────────────────────────────── --}}
        <div x-show="tab === 'quizzes'" x-cloak>
            {{-- Quiz Performance KPI Overview --}}
            <div class="mb-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                    <div>
                        <h2 class="text-base font-extrabold app-title flex items-center gap-2.5">
                            <i data-lucide="award" class="w-5 h-5 text-indigo-600 shrink-0"></i>
                            <span>{{ __('أداء وسجل الاختبارات') }}</span>
                        </h2>
                        <p class="text-xs app-muted mt-1">{{ __('تحليل سريع ومباشر لكافة كويزات الطالب داخل المادة الحالية') }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5">
                    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 py-5 px-4 text-center shadow-sm">
                        <p class="text-[11px] font-bold app-muted uppercase tracking-wide">{{ __('اختبارات تم دخولها') }}</p>
                        <p class="mt-2.5 text-2xl font-black text-blue-600">{{ $stats['quizzes_taken'] ?? 0 }}</p>
                    </div>
                    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 py-5 px-4 text-center shadow-sm">
                        <p class="text-[11px] font-bold app-muted uppercase tracking-wide">{{ __('اختبارات فائتة') }}</p>
                        <p class="mt-2.5 text-2xl font-black text-red-600">{{ $stats['quizzes_missed'] ?? 0 }}</p>
                    </div>
                    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 py-5 px-4 text-center shadow-sm">
                        <p class="text-[11px] font-bold app-muted uppercase tracking-wide">{{ __('تغطية الاختبارات') }}</p>
                        <p class="mt-2.5 text-2xl font-black text-slate-800 dark:text-slate-200">
                            {{ ($stats['quizzes_taken'] ?? 0) }}/{{ ($stats['total_quizzes'] ?? 0) }}
                        </p>
                    </div>
                    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 py-5 px-4 text-center shadow-sm">
                        <p class="text-[11px] font-bold app-muted uppercase tracking-wide">{{ __('أعلى درجة') }}</p>
                        <p class="mt-2.5 text-2xl font-black text-emerald-600">
                            {{ isset($stats['highest_score']) && $stats['highest_score'] !== null ? number_format($stats['highest_score'], 1).'%' : '—' }}
                        </p>
                    </div>
                    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 py-5 px-4 text-center shadow-sm">
                        <p class="text-[11px] font-bold app-muted uppercase tracking-wide">{{ __('أقل درجة') }}</p>
                        <p class="mt-2.5 text-2xl font-black text-amber-600">
                            {{ isset($stats['lowest_score']) && $stats['lowest_score'] !== null ? number_format($stats['lowest_score'], 1).'%' : '—' }}
                        </p>
                    </div>
                    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 py-5 px-4 text-center shadow-sm">
                        <p class="text-[11px] font-bold app-muted uppercase tracking-wide">{{ __('المستوى العام') }}</p>
                        <p class="mt-2.5 text-base font-extrabold text-indigo-600">
                            {{ __($stats['performance_label'] ?? 'جيد') }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Interactive Quizzes List with Alpine.js Filtering & Pagination --}}
            @php
                $quizzesJson = $quizSummaries->map(function($item, $index) use ($subject) {
                    $attempt  = $item->attempt;
                    $status   = $item->status_label;
                    $hasTaken = $attempt && $attempt->is_completed;
                    $score    = $attempt?->score;
                    $total    = (float) $item->quiz->total_score;
                    $pct      = ($score !== null && $total > 0) ? round(($score / $total) * 100, 1) : null;

                    $statusType = match(true) {
                        $attempt?->status === 'submitted' => 'submitted',
                        $attempt?->status === 'timed_out' => 'timed_out',
                        $status === 'Did not enter'       => 'missed',
                        $status === 'Available now'       => 'available',
                        default                           => 'other',
                    };

                    $statusText = match(true) {
                        $attempt?->status === 'submitted' => __('تم التسليم بواسطة الطالب'),
                        $attempt?->status === 'timed_out' => __('انتهى الوقت أثناء الحل'),
                        $status === 'Did not enter'       => __('لم يدخل / فائت'),
                        $status === 'Available now'       => __('متاح الآن'),
                        default                           => __('لم يبدأ بعد'),
                    };

                    return [
                        'id'         => $item->quiz->id,
                        'number'     => $index + 1,
                        'title'      => $item->quiz->title,
                        'date'       => $item->timing->start_time->format('d M Y • h:i A'),
                        'score'      => $score !== null ? (float) $score : null,
                        'total'      => $total,
                        'pct'        => $pct,
                        'statusType' => $statusType,
                        'statusText' => $statusText,
                        'hasTaken'   => (bool) $hasTaken,
                        'attemptUrl' => ($hasTaken && $attempt) ? route('quizzes.attempts.show', [$subject, $item->quiz->id, $attempt]) : null,
                    ];
                })->values();
            @endphp

            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 shadow-sm overflow-hidden"
                 x-data="{
                    search: '',
                    filter: 'all',
                    page: 1,
                    perPage: 8,
                    items: {{ Js::from($quizzesJson) }},
                    get filteredItems() {
                        return this.items.filter(item => {
                            const matchSearch = !this.search || item.title.toLowerCase().includes(this.search.toLowerCase());
                            const matchFilter = this.filter === 'all' || item.statusType === this.filter;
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

                {{-- Toolbar: Search + Status Filter Pills + PerPage --}}
                <div class="p-4 border-b border-gray-100 dark:border-slate-700/80 bg-slate-50/80 dark:bg-slate-800/60 space-y-3">
                    {{-- Row 1: Search Input + Per-Page / Counter --}}
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 px-3.5 py-2 rounded-xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-700/90 focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/20 transition w-full sm:w-80 shadow-sm">
                            <i data-lucide="search" class="w-4 h-4 text-gray-400 shrink-0"></i>
                            <input type="text"
                                   x-model="search"
                                   @input="page = 1"
                                   placeholder="{{ __('بحث باسم الكويز...') }}"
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
                        <button type="button"
                                @click="setFilter('all')"
                                :class="filter === 'all' ? 'bg-indigo-600 text-white shadow-sm ring-2 ring-indigo-600/20' : 'bg-white dark:bg-slate-700 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-slate-600 hover:bg-gray-100'"
                                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-bold transition shrink-0">
                            <span>{{ __('الكل') }}</span>
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold"
                                  :class="filter === 'all' ? 'bg-white/20 text-white' : 'bg-gray-100 dark:bg-slate-600 text-gray-600 dark:text-gray-300'"
                                  x-text="items.length"></span>
                        </button>
                        <button type="button"
                                @click="setFilter('submitted')"
                                :class="filter === 'submitted' ? 'bg-emerald-600 text-white shadow-sm ring-2 ring-emerald-600/20' : 'bg-white dark:bg-slate-700 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-500/30 hover:bg-emerald-50'"
                                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-bold transition shrink-0">
                            <span>{{ __('تم التسليم') }}</span>
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold"
                                  :class="filter === 'submitted' ? 'bg-white/20 text-white' : 'bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300'"
                                  x-text="items.filter(i => i.statusType === 'submitted').length"></span>
                        </button>
                        <button type="button"
                                @click="setFilter('timed_out')"
                                :class="filter === 'timed_out' ? 'bg-amber-600 text-white shadow-sm ring-2 ring-amber-600/20' : 'bg-white dark:bg-slate-700 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-500/30 hover:bg-amber-50'"
                                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-bold transition shrink-0">
                            <span>{{ __('انتهى الوقت') }}</span>
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold"
                                  :class="filter === 'timed_out' ? 'bg-white/20 text-white' : 'bg-amber-100 dark:bg-amber-500/20 text-amber-700 dark:text-amber-300'"
                                  x-text="items.filter(i => i.statusType === 'timed_out').length"></span>
                        </button>
                        <button type="button"
                                @click="setFilter('missed')"
                                :class="filter === 'missed' ? 'bg-red-600 text-white shadow-sm ring-2 ring-red-600/20' : 'bg-white dark:bg-slate-700 text-red-700 dark:text-red-400 border border-red-200 dark:border-red-500/30 hover:bg-red-50'"
                                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-bold transition shrink-0">
                            <span>{{ __('فائت') }}</span>
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold"
                                  :class="filter === 'missed' ? 'bg-white/20 text-white' : 'bg-red-100 dark:bg-red-500/20 text-red-700 dark:text-red-300'"
                                  x-text="items.filter(i => i.statusType === 'missed').length"></span>
                        </button>
                    </div>
                </div>

                {{-- Quizzes Table / Compact Rows --}}
                <div class="divide-y divide-gray-100 dark:divide-slate-700/60">
                    <template x-if="paginatedItems.length === 0">
                        <div class="px-5 py-12 text-center app-muted text-sm italic">
                            <i data-lucide="clipboard-x" class="w-8 h-8 mx-auto mb-2 opacity-50"></i>
                            {{ __('لا توجد اختبارات تطابق الفلتر أو البحث.') }}
                        </div>
                    </template>

                    <template x-for="item in paginatedItems" :key="item.id">
                        <div class="px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3.5 hover:bg-gray-50/70 dark:hover:bg-slate-700/40 transition">
                            {{-- Info --}}
                            <div class="flex items-center gap-3.5 min-w-0 flex-1">
                                <span class="w-8 h-8 rounded-xl bg-gray-100 dark:bg-slate-700 flex items-center justify-center text-xs font-bold text-gray-500 shrink-0"
                                      x-text="item.number"></span>
                                <div class="min-w-0 flex-1">
                                    <p class="font-bold app-title text-sm truncate" x-text="item.title"></p>
                                    <p class="text-[11px] app-muted mt-1 flex items-center gap-1.5">
                                        <i data-lucide="calendar" class="w-3.5 h-3.5"></i>
                                        <span x-text="item.date"></span>
                                    </p>
                                </div>
                            </div>

                            {{-- Score & Progress bar --}}
                            <div class="flex items-center gap-4 shrink-0 justify-between sm:justify-end">
                                <div class="flex items-center gap-2.5" x-show="item.score !== null">
                                    <div class="w-24 hidden md:block">
                                        <div class="h-2 bg-gray-100 dark:bg-slate-700 rounded-full overflow-hidden">
                                            <div class="h-full rounded-full transition-all"
                                                 :class="item.pct >= 70 ? 'bg-emerald-500' : (item.pct >= 50 ? 'bg-amber-500' : 'bg-red-500')"
                                                 :style="'width:' + Math.min(item.pct, 100) + '%'"></div>
                                        </div>
                                    </div>
                                    <span class="text-xs font-extrabold"
                                          :class="item.pct >= 70 ? 'text-emerald-600' : (item.pct >= 50 ? 'text-amber-600' : 'text-red-600')">
                                        <span x-text="item.score"></span> / <span x-text="item.total"></span>
                                        <span class="text-[10px] text-gray-400 font-normal ms-1">(<span x-text="item.pct"></span>%)</span>
                                    </span>
                                </div>

                                <div x-show="item.score === null" class="text-xs font-bold text-gray-400">
                                    —
                                </div>

                                {{-- Status Badge --}}
                                <span class="inline-flex items-center px-3 py-1 rounded-xl text-[11px] font-bold shrink-0"
                                      :class="{
                                          'bg-emerald-100 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300': item.statusType === 'submitted',
                                          'bg-amber-100 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300': item.statusType === 'timed_out',
                                          'bg-red-100 dark:bg-red-500/15 text-red-700 dark:text-red-300': item.statusType === 'missed',
                                          'bg-blue-100 dark:bg-blue-500/15 text-blue-700 dark:text-blue-300': item.statusType === 'available',
                                          'bg-gray-100 dark:bg-slate-700 text-gray-500 dark:text-gray-400': item.statusType === 'other'
                                      }"
                                      x-text="item.statusText">
                                </span>

                                {{-- Eye Action Button --}}
                                <div class="w-9 shrink-0 flex justify-end">
                                    <template x-if="item.hasTaken && item.attemptUrl">
                                        <a :href="item.attemptUrl"
                                           class="w-9 h-9 rounded-xl flex items-center justify-center text-blue-600 hover:bg-blue-50 dark:hover:bg-slate-700 transition"
                                           title="{{ __('عرض الإجابات والتفاصيل') }}">
                                            <i data-lucide="eye" class="w-4 h-4"></i>
                                        </a>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Pagination Footer --}}
                <div class="px-5 py-4 border-t border-gray-100 dark:border-slate-700/80 bg-gray-50/40 dark:bg-slate-800/40 flex items-center justify-between text-xs flex-wrap gap-2.5"
                     x-show="totalPages > 1 && perPage !== 'all'">
                    <span class="app-muted">
                        {{ __('عرض') }} <span class="font-bold text-slate-800 dark:text-slate-200" x-text="((page - 1) * Number(perPage)) + 1"></span> -
                        <span class="font-bold text-slate-800 dark:text-slate-200" x-text="Math.min(page * Number(perPage), filteredItems.length)"></span>
                        {{ __('من إجمالي') }} <span class="font-bold text-slate-800 dark:text-slate-200" x-text="filteredItems.length"></span>
                    </span>

                    <div class="flex items-center gap-1.5">
                        <button type="button"
                                @click="setPage(page - 1)"
                                :disabled="page === 1"
                                class="px-3 py-1.5 rounded-xl border border-gray-200 dark:border-slate-600 hover:bg-gray-100 dark:hover:bg-slate-700 disabled:opacity-30 disabled:pointer-events-none transition font-semibold">
                            {{ __('السابق') }}
                        </button>
                        <template x-for="p in totalPages" :key="p">
                            <button type="button"
                                    @click="setPage(p)"
                                    :class="p === page ? 'bg-indigo-600 text-white font-bold' : 'border border-gray-200 dark:border-slate-600 hover:bg-gray-100 dark:hover:bg-slate-700'"
                                    class="w-8 h-8 rounded-xl text-xs transition font-semibold"
                                    x-text="p">
                            </button>
                        </template>
                        <button type="button"
                                @click="setPage(page + 1)"
                                :disabled="page === totalPages"
                                class="px-3 py-1.5 rounded-xl border border-gray-200 dark:border-slate-600 hover:bg-gray-100 dark:hover:bg-slate-700 disabled:opacity-30 disabled:pointer-events-none transition font-semibold">
                            {{ __('التالي') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- ─────────────────────────────────────────
             TAB: ASSIGNMENTS
        ───────────────────────────────────────── --}}
        <div x-show="tab === 'assignments'" x-cloak>
            {{-- Assignment KPIs --}}
            @if(isset($assignmentStats) && $assignmentStats['total'] > 0)
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-5">
                    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 p-4 text-center shadow-sm">
                        <p class="text-[10px] font-bold app-muted uppercase">{{ __('الكل') }}</p>
                        <p class="mt-1.5 text-xl font-black text-gray-700 dark:text-gray-200">{{ $assignmentStats['total'] }}</p>
                    </div>
                    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 p-4 text-center shadow-sm">
                        <p class="text-[10px] font-bold app-muted uppercase">{{ __('مسلّم') }}</p>
                        <p class="mt-1.5 text-xl font-black text-blue-600">{{ $assignmentStats['submitted'] }}</p>
                    </div>
                    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 p-4 text-center shadow-sm">
                        <p class="text-[10px] font-bold app-muted uppercase">{{ __('لم يسلّم') }}</p>
                        <p class="mt-1.5 text-xl font-black text-red-600">{{ $assignmentStats['missed'] }}</p>
                    </div>
                    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 p-4 text-center shadow-sm">
                        <p class="text-[10px] font-bold app-muted uppercase">{{ __('متوسط') }}</p>
                        <p class="mt-1.5 text-xl font-black text-emerald-600">
                            {{ $assignmentStats['avg_score'] !== null ? number_format($assignmentStats['avg_score'],1) : '—' }}
                        </p>
                    </div>
                </div>
            @endif

            @php
                $assignmentsJson = ($assignmentSummaries ?? collect())->map(function($item, $index) use ($subject) {
                    $sub     = $item->submission;
                    $score   = $item->score;
                    $total   = (float) $item->total_points;
                    $pct     = ($score !== null && $total > 0) ? round(($score / $total) * 100, 1) : null;

                    $badgeLabel = match($item->status) {
                        'graded'    => __('تم التصحيح'),
                        'submitted' => __('تم التسليم'),
                        'missed'    => __('لم يسلّم'),
                        default     => __('متاح'),
                    };

                    return [
                        'id'         => $item->assignment->id,
                        'number'     => $index + 1,
                        'title'      => $item->assignment->title,
                        'due_date'   => $item->assignment->due_time->format('d M Y • h:i A'),
                        'score'      => $score !== null ? (float) $score : null,
                        'total'      => $total,
                        'pct'        => $pct,
                        'status'     => $item->status,
                        'badgeLabel' => $badgeLabel,
                        'feedback'   => $sub?->teacher_feedback ?: $sub?->ai_feedback,
                        'url'        => route('assignments.show', [$subject, $item->assignment]),
                    ];
                })->values();
            @endphp

            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 shadow-sm overflow-hidden"
                 x-data="{
                    search: '',
                    filter: 'all',
                    page: 1,
                    perPage: 8,
                    items: {{ Js::from($assignmentsJson) }},
                    get filteredItems() {
                        return this.items.filter(item => {
                            const matchSearch = !this.search || item.title.toLowerCase().includes(this.search.toLowerCase());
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
                        <button type="button"
                                @click="setFilter('all')"
                                :class="filter === 'all' ? 'bg-indigo-600 text-white shadow-sm ring-2 ring-indigo-600/20' : 'bg-white dark:bg-slate-700 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-slate-600 hover:bg-gray-100'"
                                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-bold transition shrink-0">
                            <span>{{ __('الكل') }}</span>
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold"
                                  :class="filter === 'all' ? 'bg-white/20 text-white' : 'bg-gray-100 dark:bg-slate-600 text-gray-600 dark:text-gray-300'"
                                  x-text="items.length"></span>
                        </button>
                        <button type="button"
                                @click="setFilter('submitted')"
                                :class="filter === 'submitted' ? 'bg-blue-600 text-white shadow-sm ring-2 ring-blue-600/20' : 'bg-white dark:bg-slate-700 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-blue-500/30 hover:bg-blue-50'"
                                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-bold transition shrink-0">
                            <span>{{ __('تم التسليم') }}</span>
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold"
                                  :class="filter === 'submitted' ? 'bg-white/20 text-white' : 'bg-blue-100 dark:bg-blue-500/20 text-blue-700 dark:text-blue-300'"
                                  x-text="items.filter(i => i.status === 'submitted').length"></span>
                        </button>
                        <button type="button"
                                @click="setFilter('graded')"
                                :class="filter === 'graded' ? 'bg-emerald-600 text-white shadow-sm ring-2 ring-emerald-600/20' : 'bg-white dark:bg-slate-700 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-500/30 hover:bg-emerald-50'"
                                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-bold transition shrink-0">
                            <span>{{ __('تم التصحيح') }}</span>
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold"
                                  :class="filter === 'graded' ? 'bg-white/20 text-white' : 'bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300'"
                                  x-text="items.filter(i => i.status === 'graded').length"></span>
                        </button>
                        <button type="button"
                                @click="setFilter('missed')"
                                :class="filter === 'missed' ? 'bg-red-600 text-white shadow-sm ring-2 ring-red-600/20' : 'bg-white dark:bg-slate-700 text-red-700 dark:text-red-400 border border-red-200 dark:border-red-500/30 hover:bg-red-50'"
                                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-bold transition shrink-0">
                            <span>{{ __('لم يسلّم') }}</span>
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold"
                                  :class="filter === 'missed' ? 'bg-white/20 text-white' : 'bg-red-100 dark:bg-red-500/20 text-red-700 dark:text-red-300'"
                                  x-text="items.filter(i => i.status === 'missed').length"></span>
                        </button>
                    </div>
                </div>

                <div class="divide-y divide-gray-100 dark:divide-slate-700/60">
                    <template x-if="paginatedItems.length === 0">
                        <div class="px-5 py-12 text-center app-muted text-sm italic">
                            <i data-lucide="file-x" class="w-8 h-8 mx-auto mb-2 opacity-50"></i>
                            {{ __('لا توجد واجبات تطابق البحث.') }}
                        </div>
                    </template>

                    <template x-for="item in paginatedItems" :key="item.id">
                        <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-start justify-between gap-3 hover:bg-gray-50/70 dark:hover:bg-slate-700/40 transition">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="w-6 h-6 rounded-lg bg-gray-100 dark:bg-slate-700 flex items-center justify-center text-xs font-bold text-gray-500 shrink-0"
                                          x-text="item.number"></span>
                                    <p class="font-bold app-title text-sm truncate" x-text="item.title"></p>
                                </div>
                                <p class="text-[11px] app-muted mt-1 flex items-center gap-1.5">
                                    <i data-lucide="clock" class="w-3 h-3"></i>
                                    <span>{{ __('موعد التسليم:') }}</span>
                                    <span x-text="item.due_date"></span>
                                </p>
                                <template x-if="item.feedback">
                                    <p class="text-xs text-amber-700 dark:text-amber-400 mt-1.5 bg-amber-50 dark:bg-amber-500/10 px-2.5 py-1.5 rounded-lg line-clamp-2">
                                        <span class="font-bold">{{ __('ملاحظة:') }}</span>
                                        <span x-text="item.feedback"></span>
                                    </p>
                                </template>
                            </div>

                            <div class="flex items-center gap-3 shrink-0">
                                <template x-if="item.score !== null">
                                    <span class="text-xs font-extrabold text-emerald-600">
                                        <span x-text="item.score"></span> / <span x-text="item.total"></span>
                                    </span>
                                </template>

                                <span class="inline-flex px-2.5 py-1 rounded-lg text-[10px] font-bold"
                                      :class="{
                                          'bg-emerald-100 text-emerald-700': item.status === 'graded',
                                          'bg-blue-100 text-blue-700': item.status === 'submitted',
                                          'bg-red-100 text-red-600': item.status === 'missed',
                                          'bg-gray-100 text-gray-500': item.status !== 'graded' && item.status !== 'submitted' && item.status !== 'missed'
                                      }"
                                      x-text="item.badgeLabel">
                                </span>

                                <a :href="item.url"
                                   class="p-2 rounded-xl hover:bg-gray-100 dark:hover:bg-slate-700 text-blue-600 transition"
                                   title="{{ __('عرض الواجب') }}">
                                    <i data-lucide="external-link" class="w-4 h-4"></i>
                                </a>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="px-5 py-3 border-t border-gray-100 dark:border-slate-700/80 bg-gray-50/30 dark:bg-slate-800/30 flex items-center justify-between text-xs"
                     x-show="totalPages > 1 && perPage !== 'all'">
                    <span class="app-muted">{{ __('صفحة') }} <span x-text="page"></span> {{ __('من') }} <span x-text="totalPages"></span></span>
                    <div class="flex items-center gap-1">
                        <button type="button" @click="setPage(page - 1)" :disabled="page === 1" class="px-2 py-1 rounded border border-gray-200 dark:border-slate-600 disabled:opacity-30">{{ __('السابق') }}</button>
                        <button type="button" @click="setPage(page + 1)" :disabled="page === totalPages" class="px-2 py-1 rounded border border-gray-200 dark:border-slate-600 disabled:opacity-30">{{ __('التالي') }}</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- ─────────────────────────────────────────
             TAB: VIDEOS
        ───────────────────────────────────────── --}}
        <div x-show="tab === 'videos'" x-cloak>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 dark:border-slate-700 flex items-center justify-between flex-wrap gap-3">
                    <div>
                        <h2 class="font-bold app-title text-sm">{{ __('تقدم مشاهدة الفيديوهات') }}</h2>
                        <p class="text-xs app-muted mt-0.5">{{ $watchedMaterialsCount }} / {{ $totalMaterialsCount }} {{ __('فيديو') }} • {{ $watchPercentage }}%</p>
                    </div>
                    <div class="w-32">
                        <div class="h-2 bg-gray-100 dark:bg-slate-700 rounded-full overflow-hidden">
                            <div class="h-full bg-emerald-500 rounded-full transition-all" style="width:{{ $watchPercentage }}%"></div>
                        </div>
                    </div>
                </div>

                {{-- Filter --}}
                <div class="px-5 py-3 border-b border-gray-50 dark:border-slate-700">
                    <select id="studentVideoWatchFilter"
                            class="text-sm px-3 py-1.5 rounded-xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-700 app-title">
                        <option value="all">{{ __('الكل') }}</option>
                        <option value="watched">{{ __('شاهد') }}</option>
                        <option value="not_watched">{{ __('لم يشاهد') }}</option>
                    </select>
                </div>

                <div class="divide-y divide-gray-50 dark:divide-slate-700" id="studentVideoWatchTable">
                    @forelse($studentMaterials as $material)
                        <div class="px-5 py-3 flex items-center gap-3" data-watched="{{ $material->watched ? 'watched' : 'not_watched' }}">
                            <div class="w-8 h-8 rounded-xl shrink-0 flex items-center justify-center
                                {{ $material->watched ? 'bg-emerald-100 dark:bg-emerald-500/15 text-emerald-600' : 'bg-gray-100 dark:bg-slate-700 text-gray-400' }}">
                                <i data-lucide="{{ $material->watched ? 'check' : 'play' }}" class="w-3.5 h-3.5"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold app-title truncate">{{ $material->name }}</p>
                                @if($material->playlist_name)
                                    <p class="text-xs app-muted">{{ $material->playlist_name }}</p>
                                @endif
                            </div>
                            <div class="text-right shrink-0">
                                @if($material->watched)
                                    <span class="text-[10px] font-bold text-emerald-600 bg-emerald-50 dark:bg-emerald-500/10 px-2 py-0.5 rounded-md">{{ __('شاهد') }}</span>
                                    @if($material->last_viewed_at)
                                        <p class="text-[10px] app-muted mt-0.5">{{ $material->last_viewed_at->diffForHumans() }}</p>
                                    @endif
                                @else
                                    <span class="text-[10px] font-bold text-gray-400 bg-gray-100 dark:bg-slate-700 px-2 py-0.5 rounded-md">{{ __('لم يشاهد') }}</span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="px-5 py-10 text-center app-muted text-sm italic">{{ __('لا يوجد فيديوهات.') }}</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- ─────────────────────────────────────────
             TAB: PAYMENTS
        ───────────────────────────────────────── --}}
        <div x-show="tab === 'payments'" x-cloak>
            <div class="grid grid-cols-2 gap-3 mb-5">
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 p-4 text-center shadow-sm">
                    <p class="text-[10px] font-bold app-muted uppercase">{{ __('حالة الشهر') }}</p>
                    <p class="mt-1.5 text-xl font-black {{ ($stats['paid_this_month'] ?? false) ? 'text-emerald-600' : 'text-red-600' }}">
                        {{ ($stats['paid_this_month'] ?? false) ? __('مدفوع') : __('غير مدفوع') }}
                    </p>
                </div>
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 p-4 text-center shadow-sm">
                    <p class="text-[10px] font-bold app-muted uppercase">{{ __('إجمالي الدفع') }}</p>
                    <p class="mt-1.5 text-xl font-black app-title">{{ $stats['total_paid'] ?? 0 }} <span class="text-sm font-bold app-muted">{{ __('EGP') }}</span></p>
                </div>
            </div>

            {{-- Add Payment Form --}}
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 p-5 shadow-sm mb-4">
                <h3 class="font-bold app-title text-sm mb-4 flex items-center gap-2">
                    <i data-lucide="plus-circle" class="w-4 h-4 text-emerald-600"></i>
                    {{ __('إضافة دفعة') }}
                </h3>
                <form action="{{ route('subject.students.payments.store', [$subject, $student]) }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold app-muted">{{ __('المبلغ') }}</label>
                            <input type="number" name="amount" min="1" max="1000000" value="{{ old('amount') }}"
                                   class="w-full rounded-xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-700 px-3 py-2.5 text-sm app-title focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none" required>
                            @error('amount')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold app-muted">{{ __('نوع الدفعة') }}</label>
                            <select name="type" class="w-full rounded-xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-700 px-3 py-2.5 text-sm app-title focus:border-blue-500 focus:outline-none">
                                <option value="monthly" {{ old('type') === 'monthly' ? 'selected' : '' }}>{{ __('اشتراك شهري') }}</option>
                                <option value="notes"   {{ old('type') === 'notes'   ? 'selected' : '' }}>{{ __('كتب / مذكرات') }}</option>
                                <option value="previous_month" {{ old('type') === 'previous_month' ? 'selected' : '' }}>{{ __('شهر سابق / دين') }}</option>
                                <option value="other"   {{ old('type') === 'other'   ? 'selected' : '' }}>{{ __('أخرى') }}</option>
                            </select>
                            @error('type')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold app-muted">{{ __('طريقة الدفع') }}</label>
                            <select name="method" class="w-full rounded-xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-700 px-3 py-2.5 text-sm app-title focus:border-blue-500 focus:outline-none">
                                <option value="cash" {{ old('method') === 'cash' ? 'selected' : '' }}>{{ __('كاش') }}</option>
                                <option value="card" {{ old('method') === 'card' ? 'selected' : '' }}>{{ __('كارت') }}</option>
                                <option value="others" {{ old('method') === 'others' ? 'selected' : '' }}>{{ __('أخرى') }}</option>
                            </select>
                            @error('method')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold app-muted">{{ __('تاريخ الدفع') }}</label>
                            <input type="date" name="paid_at" value="{{ old('paid_at', now()->toDateString()) }}"
                                   class="w-full rounded-xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-700 px-3 py-2.5 text-sm app-title focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none" required>
                            @error('paid_at')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-bold app-muted">{{ __('ملاحظة (اختياري)') }}</label>
                        <textarea name="notes" rows="2" maxlength="1000"
                                  class="w-full rounded-xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-700 px-3 py-2.5 text-sm app-title focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none resize-none"
                                  placeholder="{{ __('مثال: دفع مايو + مذكرة') }}">{{ old('notes') }}</textarea>
                        @error('notes')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-700 transition">
                        {{ __('تسجيل الدفعة') }}
                    </button>
                </form>
            </div>

            {{-- Payment History --}}
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 dark:border-slate-700">
                    <h3 class="font-bold app-title text-sm">{{ __('سجل الدفعات') }}</h3>
                </div>
                @forelse($payments as $payment)
                    @php
                        $typeLabel = match($payment->type) {
                            'monthly' => __('شهري'), 'notes' => __('كتب'), 'previous_month' => __('دين'), default => __('أخرى'),
                        };
                        $methodLabel = match($payment->method) {
                            'cash' => __('كاش'), 'card' => __('كارت'), default => __('أخرى'),
                        };
                        $typeColor = match($payment->type) {
                            'monthly' => 'bg-emerald-100 text-emerald-700', 'notes' => 'bg-blue-100 text-blue-700',
                            'previous_month' => 'bg-amber-100 text-amber-700', default => 'bg-gray-100 text-gray-600',
                        };
                    @endphp
                    <div class="px-5 py-4 flex items-start gap-3 border-b border-gray-50 dark:border-slate-700 last:border-0">
                        <div class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 flex items-center justify-center shrink-0">
                            <i data-lucide="banknote" class="w-4 h-4"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <p class="font-bold app-title text-sm">{{ $payment->amount }} {{ __('EGP') }}</p>
                                <span class="inline-flex px-2 py-0.5 rounded-md text-[10px] font-bold {{ $typeColor }}">{{ $typeLabel }}</span>
                            </div>
                            <p class="text-xs app-muted mt-0.5">{{ $methodLabel }} · {{ $payment->paid_at?->translatedFormat('d M Y') }}</p>
                            @if($payment->notes)
                                <p class="text-xs app-muted mt-1 bg-gray-50 dark:bg-slate-700 px-2 py-1 rounded-lg">{{ $payment->notes }}</p>
                            @endif
                        </div>
                        <span class="shrink-0 text-[10px] font-bold text-emerald-600 bg-emerald-50 dark:bg-emerald-500/10 px-2 py-0.5 rounded-md">{{ __('مسجل') }}</span>
                    </div>
                @empty
                    <div class="px-5 py-10 text-center app-muted text-sm italic">{{ __('لا يوجد دفعات مسجلة بعد.') }}</div>
                @endforelse
            </div>

            {{-- Course Payments section --}}
            @if(($coursePlaylists ?? collect())->isNotEmpty())
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 p-5 shadow-sm mt-4">
                    <h3 class="font-bold app-title text-sm mb-4 flex items-center gap-2">
                        <i data-lucide="video" class="w-4 h-4 text-blue-600"></i>
                        {{ __('دفع كورس مدفوع') }}
                    </h3>
                    <form action="{{ route('subject.students.playlist-payments.store', [$subject, $student]) }}" method="POST" class="space-y-4" id="playlistPaymentForm">
                        @csrf
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-xs font-bold app-muted">{{ __('الكورس') }}</label>
                                <select id="playlist_id" name="playlist_id" class="w-full rounded-xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-700 px-3 py-2.5 text-sm app-title focus:border-blue-500 focus:outline-none">
                                    @foreach($coursePlaylists as $playlist)
                                        <option value="{{ $playlist->id }}" data-price="{{ $playlist->price }}" {{ old('playlist_id') == $playlist->id ? 'selected' : '' }}>
                                            {{ $playlist->name }} — {{ $playlist->price }} {{ __('EGP') }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-bold app-muted">{{ __('المبلغ') }}</label>
                                <input type="number" id="playlist_amount" name="playlist_amount" min="0" value="{{ old('playlist_amount') }}"
                                       class="w-full rounded-xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-700 px-3 py-2.5 text-sm app-title focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none" required>
                                <p class="text-[10px] app-muted mt-1" id="playlist_price_hint"></p>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-bold app-muted">{{ __('طريقة الدفع') }}</label>
                                <select id="playlist_method" name="playlist_method" class="w-full rounded-xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-700 px-3 py-2.5 text-sm app-title focus:border-blue-500 focus:outline-none">
                                    <option value="cash">{{ __('كاش') }}</option>
                                    <option value="card">{{ __('كارت') }}</option>
                                    <option value="others">{{ __('أخرى') }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-bold app-muted">{{ __('تاريخ الدفع') }}</label>
                                <input type="date" name="playlist_paid_at" value="{{ old('playlist_paid_at', now()->toDateString()) }}"
                                       class="w-full rounded-xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-700 px-3 py-2.5 text-sm app-title focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none" required>
                            </div>
                        </div>
                        <input type="text" name="playlist_notes" placeholder="{{ __('ملاحظة (اختياري)') }}"
                               class="w-full rounded-xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-700 px-3 py-2.5 text-sm app-title focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none">
                        <button type="submit" class="rounded-xl bg-slate-800 dark:bg-slate-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-slate-700 transition">
                            {{ __('تسجيل دفع الكورس') }}
                        </button>
                    </form>
                </div>
            @endif

            {{-- Course Payment History --}}
            @if(($playlistPayments ?? collect())->isNotEmpty())
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 shadow-sm overflow-hidden mt-4">
                    <div class="px-5 py-4 border-b border-gray-100 dark:border-slate-700">
                        <h3 class="font-bold app-title text-sm">{{ __('سجل كورسات مدفوعة') }}</h3>
                    </div>
                    @foreach($playlistPayments as $pp)
                        <div class="px-5 py-4 border-b border-gray-50 dark:border-slate-700 last:border-0">
                            <div class="flex items-center justify-between flex-wrap gap-2 mb-3">
                                <div>
                                    <p class="font-semibold app-title text-sm">{{ $pp->playlist?->name ?? __('كورس محذوف') }}</p>
                                    <p class="text-xs app-muted">{{ $pp->amount }} {{ __('EGP') }} · {{ ucfirst($pp->method) }} · {{ $pp->paid_at?->format('d M Y') }}</p>
                                </div>
                                <span class="text-[10px] font-bold text-blue-700 bg-blue-100 px-2 py-0.5 rounded-md">{{ __('مدفوع') }}</span>
                            </div>
                            <form action="{{ route('subject.students.playlist-payments.destroy', [$subject, $student, $pp]) }}" method="POST"
                                  onsubmit="return confirm('{{ __('هل تريد استرجاع الكورس وإيقاف وصول الطالب؟') }}')" class="inline">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs font-bold text-red-600 hover:text-red-700">{{ __('إلغاء الوصول') }}</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- ─────────────────────────────────────────
             TAB: EDIT
        ───────────────────────────────────────── --}}
        {{-- ─────────────────────────────────────────
             TAB: CERTIFICATES (Teacher-scoped)
        ───────────────────────────────────────── --}}
        <div x-show="tab === 'certificates'" x-cloak>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 p-5 sm:p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                    <div>
                        <h3 class="font-extrabold app-title text-base flex items-center gap-2">
                            <i data-lucide="award" class="w-5 h-5 text-amber-500"></i>
                            <span>{{ __('الشهادات الصادرة للطالب في هذه المادة') }} ({{ isset($studentCertificates) ? $studentCertificates->count() : 0 }})</span>
                        </h3>
                        <p class="text-xs app-muted mt-1">{{ __('تظهر هنا الشهادات الصادرة منك أنت فقط لهذا الطالب، ولا يمكنك رؤية شهادات المدرسين الآخرين.') }}</p>
                    </div>
                    <a href="{{ route('certificates.index') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-700 transition">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        <span>{{ __('إصدار شهادة جديدة') }}</span>
                    </a>
                </div>

                @if(isset($studentCertificates) && $studentCertificates->isNotEmpty())
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach($studentCertificates as $cert)
                            <div class="rounded-2xl border border-amber-200/70 bg-amber-50/40 dark:border-amber-500/20 dark:bg-amber-500/5 p-4 flex flex-col justify-between gap-3">
                                <div>
                                    <p class="font-black text-sm app-title">{{ $cert->title }}</p>
                                    @if($cert->score_text)
                                        <p class="text-xs font-bold text-indigo-600 dark:text-indigo-400 mt-1.5">{{ __('التقدير / الدرجة:') }} {{ $cert->score_text }}</p>
                                    @endif
                                    <p class="text-[11px] app-muted mt-1 font-mono" dir="ltr">ID: {{ $cert->issued_code }}</p>
                                </div>
                                <div class="flex items-center justify-between gap-2 pt-2 border-t border-amber-200/50 dark:border-amber-500/10">
                                    <span class="text-[11px] app-muted">{{ $cert->issued_at?->format('Y-m-d') }}</span>
                                    <a href="{{ route('certificates.download', $cert) }}" class="inline-flex items-center gap-1 rounded-xl bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-700 transition">
                                        <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                        <span>PDF</span>
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="rounded-2xl border border-dashed border-slate-200 dark:border-slate-700 p-8 text-center">
                        <p class="text-sm app-muted font-semibold">{{ __('لم يتم إصدار أي شهادات لهذا الطالب في هذه المادة بعد.') }}</p>
                    </div>
                @endif
            </div>
        </div>

        <div x-show="tab === 'edit'" x-cloak>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 p-6 shadow-sm max-w-lg">
                <h3 class="font-bold app-title text-sm mb-4">{{ __('تعديل بيانات الطالب') }}</h3>
                @if(!empty($isSharedStudent) && !auth()->user()?->isAdmin())
                    <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50/90 px-4 py-3 text-xs font-semibold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                        {{ __('هذا الطالب مشترك مع مدرسين آخرين على المنصة. لحماية حسابه وبياناته عند المدرسين الآخرين، يمكنك تعديل مجموعته في مادتك فقط.') }}
                    </div>
                @endif
                <form action="{{ route('subject.students.update', [$subject, $student]) }}" method="POST" class="space-y-4">
                    @csrf @method('PATCH')
                    @php $lockIdentity = !empty($isSharedStudent) && !auth()->user()?->isAdmin(); @endphp
                    <div>
                        <label class="mb-1.5 block text-xs font-bold app-muted">{{ __('الاسم الكامل') }}</label>
                        <input type="text" name="full_name" value="{{ old('full_name', $student->full_name) }}" @disabled($lockIdentity)
                               class="w-full rounded-xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-700 px-3 py-2.5 text-sm app-title focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none disabled:opacity-60 disabled:cursor-not-allowed" {{ $lockIdentity ? '' : 'required' }}>
                        @error('full_name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold app-muted">{{ __('تليفون الطالب') }}</label>
                            <input type="text" name="phone" value="{{ old('phone', $student->phone) }}" dir="ltr" @disabled($lockIdentity)
                                   class="w-full rounded-xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-700 px-3 py-2.5 text-sm app-title focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none disabled:opacity-60 disabled:cursor-not-allowed" {{ $lockIdentity ? '' : 'required' }}>
                            @error('phone')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold app-muted">{{ __('تليفون ولي الأمر') }}</label>
                            <input type="text" name="parents_phone" value="{{ old('parents_phone', $student->parents_phone) }}" dir="ltr" @disabled($lockIdentity)
                                   class="w-full rounded-xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-700 px-3 py-2.5 text-sm app-title focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none disabled:opacity-60 disabled:cursor-not-allowed">
                        </div>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-bold app-muted">{{ __('المجموعة') }}</label>
                        <select name="group_id" class="w-full rounded-xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-700 px-3 py-2.5 text-sm app-title focus:border-blue-500 focus:outline-none">
                            <option value="">{{ __('بدون مجموعة') }}</option>
                            @foreach($subject->groups as $group)
                                <option value="{{ $group->id }}" {{ (isset($studentGroup) && $studentGroup->id === $group->id) ? 'selected' : '' }}>
                                    {{ $group->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-700 transition">
                        {{ __('حفظ التغييرات') }}
                    </button>
                </form>
            </div>
        </div>

    </div>{{-- end x-data tabs --}}
    @endif

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Playlist payment auto-fill price
    const playlistSelect = document.getElementById('playlist_id');
    const amountInput    = document.getElementById('playlist_amount');
    const priceHint      = document.getElementById('playlist_price_hint');
    const oldAmount      = @json(old('playlist_amount'));

    if (playlistSelect && amountInput && priceHint) {
        function syncPrice(force = false) {
            const opt = playlistSelect.options[playlistSelect.selectedIndex];
            const price = opt ? Number(opt.dataset.price || 0) : 0;
            priceHint.textContent = `{{ __('السعر الافتراضي') }}: ${price} {{ __('EGP') }}`;
            if (force || amountInput.value === '') amountInput.value = String(price);
        }
        playlistSelect.addEventListener('change', () => syncPrice(true));
        syncPrice(!oldAmount);
    }

    // Video watch filter
    const videoFilter = document.getElementById('studentVideoWatchFilter');
    if (videoFilter) {
        videoFilter.addEventListener('change', function () {
            const val = this.value;
            document.querySelectorAll('#studentVideoWatchTable [data-watched]').forEach(row => {
                row.style.display = val === 'all' || row.dataset.watched === val ? '' : 'none';
            });
        });
    }

    // Re-run Lucide after Alpine renders tabs
    if (typeof lucide !== 'undefined') lucide.createIcons();
});
</script>
@endsection
