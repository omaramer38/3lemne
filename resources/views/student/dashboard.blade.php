@extends('layouts.app')

@section('content')
@php
    $isAr = app()->getLocale() === 'ar';
    $stats = $dashboardStats ?? [
        'subjects_count' => $subjects->count(),
        'upcoming_quizzes_count' => (int) $upcomingQuizCounts->sum(),
        'completed_quizzes_count' => (int) $attemptCounts->sum(),
        'pending_assignments_count' => (int) $pendingAssignmentCounts->sum(),
    ];
    $liveQuizzesCount = $hubQuizzes->where('status', 'live')->count();
    $openAssignmentsCount = $hubAssignments->where('status', 'open')->count();
@endphp
<div class="max-w-6xl mx-auto px-4 py-6 pb-40 space-y-6"
     x-data="{
        tab: ['overview','subjects','quizzes','assignments','grades'].includes(location.hash.slice(1)) ? location.hash.slice(1) : 'overview',
        subjectFilter: 'all',
        setTab(next) {
            this.tab = next;
            this.subjectFilter = 'all';
            history.replaceState(null, '', next === 'overview' ? location.pathname : '#' + next);
        }
     }">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold app-title">
                {{ __('أهلاً،') }} <bdi>{{ $student->full_name }}</bdi>! 👋
            </h1>
            <p class="app-muted text-sm mt-1">
                {{ $isAr ? 'كل موادك وكويزاتك وواجباتك ودرجاتك في صفحة واحدة سريعة' : __('All your subjects, quizzes, assignments, and grades in one fast hub.') }}
            </p>
        </div>
    </div>

    {{-- Instant Zero-Request Hub Tabs --}}
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700 p-1.5 shadow-sm overflow-x-auto">
        <div class="flex items-center gap-1.5 min-w-max">
            <button type="button" @click="setTab('overview')"
                    :class="tab === 'overview' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700'"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-bold transition whitespace-nowrap">
                <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                <span>{{ $isAr ? 'نظرة عامة' : __('Overview') }}</span>
            </button>

            <button type="button" @click="setTab('subjects')"
                    :class="tab === 'subjects' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700'"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-bold transition whitespace-nowrap">
                <i data-lucide="book-open" class="w-4 h-4"></i>
                <span>{{ $isAr ? 'موادي' : __('Subjects') }}</span>
                <span :class="tab === 'subjects' ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300'"
                      class="px-2 py-0.5 rounded-full text-[11px] font-bold">{{ $stats['subjects_count'] }}</span>
            </button>

            <button type="button" @click="setTab('quizzes')"
                    :class="tab === 'quizzes' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700'"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-bold transition whitespace-nowrap">
                <i data-lucide="clipboard-list" class="w-4 h-4"></i>
                <span>{{ $isAr ? 'كويزاتي' : __('Quizzes') }}</span>
                @if($liveQuizzesCount > 0)
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-500 text-white">{{ $liveQuizzesCount }}</span>
                @elseif($stats['upcoming_quizzes_count'] > 0)
                    <span :class="tab === 'quizzes' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-700'"
                          class="px-2 py-0.5 rounded-full text-[11px] font-bold">{{ $stats['upcoming_quizzes_count'] }}</span>
                @endif
            </button>

            <button type="button" @click="setTab('assignments')"
                    :class="tab === 'assignments' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700'"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-bold transition whitespace-nowrap">
                <i data-lucide="file-text" class="w-4 h-4"></i>
                <span>{{ $isAr ? 'واجباتي' : __('Assignments') }}</span>
                @if($openAssignmentsCount > 0)
                    <span :class="tab === 'assignments' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-700'"
                          class="px-2 py-0.5 rounded-full text-[11px] font-bold">{{ $openAssignmentsCount }}</span>
                @endif
            </button>

            <button type="button" @click="setTab('grades')"
                    :class="tab === 'grades' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700'"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-bold transition whitespace-nowrap">
                <i data-lucide="award" class="w-4 h-4"></i>
                <span>{{ $isAr ? 'درجاتي' : __('Grades') }}</span>
            </button>
        </div>
    </div>

    {{-- ═══════════════ TAB: OVERVIEW ═══════════════ --}}
    <div x-show="tab === 'overview'" class="space-y-6">
        {{-- Quick KPI Summary --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <button type="button" @click="setTab('subjects')" class="text-start bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700 p-4 shadow-sm hover:shadow-md transition flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-300 flex items-center justify-center shrink-0">
                    <i data-lucide="book-open" class="w-5 h-5"></i>
                </div>
                <div>
                    <p class="text-xs font-semibold app-muted">{{ $isAr ? 'المواد المسجّلة' : __('Enrolled Subjects') }}</p>
                    <p class="text-xl font-black app-title leading-tight">{{ $stats['subjects_count'] }}</p>
                </div>
            </button>

            <button type="button" @click="setTab('quizzes')" class="text-start bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700 p-4 shadow-sm hover:shadow-md transition flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-rose-50 dark:bg-rose-500/15 text-rose-600 dark:text-rose-300 flex items-center justify-center shrink-0">
                    <i data-lucide="bell-ring" class="w-5 h-5"></i>
                </div>
                <div>
                    <p class="text-xs font-semibold app-muted">{{ $isAr ? 'كويزات قادمة / متاحة' : __('Upcoming Quizzes') }}</p>
                    <p class="text-xl font-black app-title leading-tight">{{ $stats['upcoming_quizzes_count'] }}</p>
                </div>
            </button>

            <button type="button" @click="setTab('grades')" class="text-start bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700 p-4 shadow-sm hover:shadow-md transition flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-300 flex items-center justify-center shrink-0">
                    <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                </div>
                <div>
                    <p class="text-xs font-semibold app-muted">{{ $isAr ? 'كويزات مكتملة' : __('Completed Quizzes') }}</p>
                    <p class="text-xl font-black app-title leading-tight">{{ $stats['completed_quizzes_count'] }}</p>
                </div>
            </button>

            <button type="button" @click="setTab('assignments')" class="text-start bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700 p-4 shadow-sm hover:shadow-md transition flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-amber-50 dark:bg-amber-500/15 text-amber-600 dark:text-amber-300 flex items-center justify-center shrink-0">
                    <i data-lucide="clock" class="w-5 h-5"></i>
                </div>
                <div>
                    <p class="text-xs font-semibold app-muted">{{ $isAr ? 'واجبات معلقة' : __('Pending Assignments') }}</p>
                    <p class="text-xl font-black app-title leading-tight">{{ $stats['pending_assignments_count'] }}</p>
                </div>
            </button>
        </div>

        {{-- Live / Upcoming Quiz Alert Banner --}}
        @if(!empty($quizNotification['count']) && !empty($quizNotification['next_quiz']))
            @php
                $nq = $quizNotification['next_quiz'];
                $startAt = $nq['start_time'] ? \Carbon\Carbon::parse($nq['start_time']) : null;
                $endAt = $nq['end_time'] ? \Carbon\Carbon::parse($nq['end_time']) : null;
            @endphp
            <div class="rounded-2xl border {{ $nq['is_live'] ? 'border-emerald-200 bg-emerald-50/90 dark:border-emerald-500/30 dark:bg-emerald-500/10' : 'border-amber-200 bg-amber-50/90 dark:border-amber-500/30 dark:bg-amber-500/10' }} p-4 sm:p-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-3">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl {{ $nq['is_live'] ? 'bg-emerald-600 text-white' : 'bg-amber-500 text-white' }}">
                            <i data-lucide="bell-ring" class="h-5 w-5"></i>
                        </div>
                        <div>
                            <p class="text-sm font-black app-title">
                                {{ $nq['is_live'] ? __('يوجد كويز متاح الآن!') : __('تم إضافة كويز جديد قادم!') }}
                                <span class="rounded-full bg-rose-500 px-2 py-0.5 text-[11px] font-bold text-white ms-1">{{ $quizNotification['count'] }}</span>
                            </p>
                            <p class="mt-1 text-xs font-semibold app-muted">
                                <bdi>{{ $nq['title'] }}</bdi> · <bdi>{{ $nq['subject_name'] }}</bdi>
                                @if($startAt)
                                    · {{ __('الموعد:') }} <strong dir="ltr">{{ $startAt->format('d/m h:i A') }}</strong>
                                @endif
                                @if($endAt)
                                    — <span dir="ltr">{{ $endAt->format('h:i A') }}</span>
                                @endif
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="setTab('quizzes')" class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-indigo-700">
                        <i data-lucide="clipboard-list" class="h-4 w-4"></i>
                        <span>{{ __('عرض الكويزات') }}</span>
                    </button>
                </div>
            </div>
        @endif

        {{-- Subjects Quick Grid --}}
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-extrabold app-title">{{ $isAr ? 'موادي الدراسية' : __('My Subjects') }}</h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @forelse($subjects as $subject)
                    @php
                        $takenCount   = $attemptCounts[$subject->id] ?? 0;
                        $pendingCount = $pendingAssignmentCounts[$subject->id] ?? 0;
                        $newQuizCount = $upcomingQuizCounts[$subject->id] ?? 0;
                        $colors = ['from-indigo-600 to-violet-600', 'from-blue-600 to-indigo-700', 'from-emerald-500 to-teal-600', 'from-violet-600 to-purple-700', 'from-orange-500 to-amber-600', 'from-cyan-500 to-sky-600'];
                        $color = $colors[$subject->id % count($colors)];
                        $teacherName = $subject->teacher?->name ?? ($isAr ? 'غير محدد' : __('Unknown'));
                    @endphp
                    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-700 overflow-hidden hover:shadow-md transition-all flex flex-col">
                        <div class="h-28 bg-gradient-to-r {{ $color }} p-5 flex flex-col justify-end relative">
                            @if($newQuizCount > 0)
                                <span class="absolute top-3 end-3 inline-flex items-center gap-1 rounded-full bg-rose-500 px-2.5 py-1 text-[10px] font-black text-white shadow">
                                    <i data-lucide="bell" class="w-3 h-3"></i>
                                    {{ $newQuizCount }} {{ $isAr ? 'كويز جديد' : __('new') }}
                                </span>
                            @endif
                            <h3 class="text-lg font-bold text-white leading-tight break-words">{{ $subject->name }}</h3>
                            <p class="text-white/85 text-xs mt-0.5 flex items-center gap-1">
                                <span>{{ $isAr ? 'أ.' : __('Mr./Ms.') }}</span>
                                <bdi dir="auto">{{ $teacherName }}</bdi>
                            </p>
                        </div>

                        <div class="px-5 py-3 border-b border-gray-50 dark:border-slate-700 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-600 dark:text-slate-300">
                            <span class="inline-flex items-center gap-1 font-medium">
                                <i data-lucide="clipboard-check" class="w-3.5 h-3.5 text-emerald-500"></i>
                                {{ $takenCount }} {{ $isAr ? 'كويز مكتمل' : __('completed') }}
                            </span>
                            @if($pendingCount > 0)
                                <span class="inline-flex items-center gap-1 text-amber-600 dark:text-amber-400 font-semibold">
                                    <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                                    {{ $pendingCount }} {{ $isAr ? 'واجب معلق' : __('pending') }}
                                </span>
                            @endif
                        </div>

                        <div class="p-4 mt-auto space-y-2">
                            <a href="{{ route('student.subjects.show', $subject) }}"
                               class="block w-full bg-indigo-600 text-white text-center py-2.5 rounded-xl text-sm font-bold hover:bg-indigo-700 transition">
                                {{ __('افتح المادة') }}
                            </a>
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" @click="setTab('quizzes'); subjectFilter = '{{ $subject->id }}'"
                                        class="inline-flex items-center justify-center gap-1.5 px-3 py-2 bg-slate-50 dark:bg-slate-700 text-slate-700 dark:text-slate-200 rounded-xl text-xs font-semibold hover:bg-slate-100 dark:hover:bg-slate-600 transition">
                                    <i data-lucide="clipboard-list" class="w-4 h-4 text-indigo-500 dark:text-indigo-300"></i>
                                    <span>{{ __('كويزاتي') }}</span>
                                </button>
                                <button type="button" @click="setTab('assignments'); subjectFilter = '{{ $subject->id }}'"
                                        class="inline-flex items-center justify-center gap-1.5 px-3 py-2 bg-slate-50 dark:bg-slate-700 text-slate-700 dark:text-slate-200 rounded-xl text-xs font-semibold hover:bg-slate-100 dark:hover:bg-slate-600 transition">
                                    <i data-lucide="file-text" class="w-4 h-4 text-amber-500 dark:text-amber-300"></i>
                                    <span>{{ __('واجباتي') }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full bg-white dark:bg-slate-800 rounded-2xl border-2 border-dashed border-gray-200 dark:border-slate-700 p-14 text-center">
                        <div class="w-16 h-16 bg-indigo-50 dark:bg-slate-700 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i data-lucide="book-open" class="w-8 h-8 text-indigo-400"></i>
                        </div>
                        <h3 class="text-lg font-semibold app-title mb-1">{{ __('مفيش مواد متاحة') }}</h3>
                        <p class="app-muted text-sm">{{ __('تواصل مع المدرس عشان يضيفك على المادة.') }}</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- ═══════════════ TAB: SUBJECTS ═══════════════ --}}
    <div x-show="tab === 'subjects'" x-cloak class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($subjects as $subject)
            @php
                $colors = ['from-indigo-600 to-violet-600', 'from-blue-600 to-indigo-700', 'from-emerald-500 to-teal-600', 'from-violet-600 to-purple-700', 'from-orange-500 to-amber-600', 'from-cyan-500 to-sky-600'];
                $color = $colors[$subject->id % count($colors)];
                $teacherName = $subject->teacher?->name ?? ($isAr ? 'غير محدد' : __('Unknown'));
            @endphp
            <a href="{{ route('student.subjects.show', $subject) }}"
               class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700 overflow-hidden shadow-sm hover:shadow-md transition block">
                <div class="h-28 bg-gradient-to-r {{ $color }} p-5 flex flex-col justify-end">
                    <h3 class="text-lg font-bold text-white leading-tight break-words">{{ $subject->name }}</h3>
                    <p class="text-white/85 text-xs mt-0.5 flex items-center gap-1"><span>{{ $isAr ? 'أ.' : __('Mr./Ms.') }}</span><bdi dir="auto">{{ $teacherName }}</bdi></p>
                </div>
                <div class="p-4 flex items-center justify-between text-sm font-bold text-indigo-600 dark:text-indigo-300">
                    <span>{{ $isAr ? 'افتح الدروس والمحتوى' : __('Open lessons & materials') }}</span>
                    <i data-lucide="{{ $isAr ? 'arrow-left' : 'arrow-right' }}" class="w-4 h-4"></i>
                </div>
            </a>
        @empty
            <div class="col-span-full bg-white dark:bg-slate-800 rounded-2xl border-2 border-dashed border-gray-200 dark:border-slate-700 p-12 text-center app-muted">
                {{ __('مفيش مواد متاحة') }}
            </div>
        @endforelse
    </div>

    {{-- ═══════════════ TAB: QUIZZES (INSTANT CLIENT FILTER) ═══════════════ --}}
    <div x-show="tab === 'quizzes'" x-cloak class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-extrabold app-title">{{ $isAr ? 'كويزاتي' : __('My Quizzes') }}</h2>
            @if($subjects->count() > 1)
                <select x-model="subjectFilter" class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm font-semibold app-title">
                    <option value="all">{{ $isAr ? 'كل المواد' : __('All Subjects') }}</option>
                    @foreach($subjects as $subject)
                        <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                    @endforeach
                </select>
            @endif
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($hubQuizzes as $q)
                @php
                    $badgeMap = [
                        'live' => ['bg-emerald-100 text-emerald-700', $isAr ? 'متاح الآن' : __('Live')],
                        'upcoming' => ['bg-amber-100 text-amber-700', $isAr ? 'قادم' : __('Upcoming')],
                        'completed' => ['bg-indigo-100 text-indigo-700', $isAr ? 'مكتمل' : __('Completed')],
                        'missed' => ['bg-slate-200 text-slate-600', $isAr ? 'انتهى' : __('Ended')],
                    ];
                    [$badgeClass, $badgeLabel] = $badgeMap[$q['status']] ?? ['bg-slate-100 text-slate-600', $q['status']];
                @endphp
                <div x-show="subjectFilter === 'all' || subjectFilter === @js((string) $q['subject_id'])"
                     class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700 p-5 shadow-sm flex flex-col gap-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-indigo-600 dark:text-indigo-400">{{ $q['subject_name'] }}</p>
                            <h3 class="font-bold app-title mt-0.5 break-words">{{ $q['title'] }}</h3>
                        </div>
                        <span class="shrink-0 px-2.5 py-1 rounded-full text-[11px] font-bold {{ $badgeClass }}">{{ $badgeLabel }}</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs app-muted">
                        @if($q['window_start'])
                            <span><strong dir="ltr">{{ $q['window_start']->format('d/m h:i A') }}</strong></span>
                        @endif
                        <span>{{ $q['duration_minutes'] }} {{ $isAr ? 'دقيقة' : __('min') }}</span>
                        @if($q['status'] === 'completed' && $q['earned_score'] !== null)
                            <span class="font-bold text-emerald-600" dir="ltr">{{ number_format($q['earned_score'], 1) }} / {{ number_format($q['total_score'], 1) }}</span>
                        @endif
                    </div>

                    <a href="{{ $q['url'] }}"
                       class="mt-auto inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-bold transition {{ $q['status'] === 'live' ? 'bg-indigo-600 text-white hover:bg-indigo-700' : 'bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-600' }}">
                        @if($q['status'] === 'live')
                            {{ $isAr ? 'ابدأ الكويز الآن' : __('Start Quiz') }}
                        @elseif($q['status'] === 'completed')
                            {{ $isAr ? 'عرض النتيجة' : __('View Result') }}
                        @else
                            {{ $isAr ? 'عرض التفاصيل' : __('View Details') }}
                        @endif
                    </a>
                </div>
            @empty
                <div class="col-span-full bg-white dark:bg-slate-800 rounded-2xl border-2 border-dashed border-gray-200 dark:border-slate-700 p-12 text-center app-muted">
                    {{ $isAr ? 'لا توجد كويزات متاحة حالياً.' : __('No quizzes available right now.') }}
                </div>
            @endforelse
        </div>
    </div>

    {{-- ═══════════════ TAB: ASSIGNMENTS (INSTANT CLIENT FILTER) ═══════════════ --}}
    <div x-show="tab === 'assignments'" x-cloak class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-extrabold app-title">{{ $isAr ? 'واجباتي' : __('My Assignments') }}</h2>
            @if($subjects->count() > 1)
                <select x-model="subjectFilter" class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm font-semibold app-title">
                    <option value="all">{{ $isAr ? 'كل المواد' : __('All Subjects') }}</option>
                    @foreach($subjects as $subject)
                        <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                    @endforeach
                </select>
            @endif
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($hubAssignments as $a)
                @php
                    $aBadgeMap = [
                        'open' => ['bg-emerald-100 text-emerald-700', $isAr ? 'مفتوح للتسليم' : __('Open')],
                        'upcoming' => ['bg-amber-100 text-amber-700', $isAr ? 'قادم' : __('Upcoming')],
                        'submitted' => ['bg-blue-100 text-blue-700', $isAr ? 'تم التسليم' : __('Submitted')],
                        'graded' => ['bg-indigo-100 text-indigo-700', $isAr ? 'تم التصحيح' : __('Graded')],
                        'missed' => ['bg-rose-100 text-rose-700', $isAr ? 'فات الموعد' : __('Missed')],
                    ];
                    [$aBadgeClass, $aBadgeLabel] = $aBadgeMap[$a['status']] ?? ['bg-slate-100 text-slate-600', $a['status']];
                @endphp
                <div x-show="subjectFilter === 'all' || subjectFilter === @js((string) $a['subject_id'])"
                     class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700 p-5 shadow-sm flex flex-col gap-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-indigo-600 dark:text-indigo-400">{{ $a['subject_name'] }}</p>
                            <h3 class="font-bold app-title mt-0.5 break-words">{{ $a['title'] }}</h3>
                        </div>
                        <span class="shrink-0 px-2.5 py-1 rounded-full text-[11px] font-bold {{ $aBadgeClass }}">{{ $aBadgeLabel }}</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs app-muted">
                        @if($a['due_at'])
                            <span>{{ $isAr ? 'آخر موعد:' : __('Due:') }} <strong dir="ltr">{{ $a['due_at']->format('d/m h:i A') }}</strong></span>
                        @endif
                        @if($a['status'] === 'graded' && $a['score'] !== null)
                            <span class="font-bold text-indigo-600" dir="ltr">{{ number_format($a['score'], 1) }} / {{ number_format($a['total_points'], 1) }}</span>
                        @endif
                    </div>

                    <a href="{{ $a['url'] }}"
                       class="mt-auto inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-bold transition {{ $a['status'] === 'open' ? 'bg-indigo-600 text-white hover:bg-indigo-700' : 'bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-600' }}">
                        {{ $a['status'] === 'open' ? ($isAr ? 'افتح وسلّم الواجب' : __('Open & Submit')) : ($isAr ? 'عرض الواجب' : __('View Assignment')) }}
                    </a>
                </div>
            @empty
                <div class="col-span-full bg-white dark:bg-slate-800 rounded-2xl border-2 border-dashed border-gray-200 dark:border-slate-700 p-12 text-center app-muted">
                    {{ $isAr ? 'لا توجد واجبات متاحة حالياً.' : __('No assignments available right now.') }}
                </div>
            @endforelse
        </div>
    </div>

    {{-- ═══════════════ TAB: GRADES (ZERO EXTRA REQUEST) ═══════════════ --}}
    <div x-show="tab === 'grades'" x-cloak class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-extrabold app-title">{{ $isAr ? 'درجاتي الأخيرة' : __('Recent Grades') }}</h2>
                @if($averageGradePct !== null)
                    <p class="text-xs font-semibold app-muted mt-0.5">
                        {{ $isAr ? 'متوسط درجاتك الحالية:' : __('Current average:') }}
                        <span class="font-black text-indigo-600 dark:text-indigo-300" dir="ltr">{{ $averageGradePct }}%</span>
                    </p>
                @endif
            </div>
            <a href="{{ route('student.profile') }}"
               class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-700 transition">
                <i data-lucide="file-down" class="w-4 h-4"></i>
                <span>{{ $isAr ? 'التقرير الكامل والشهادات' : __('Full Report & Certificates') }}</span>
            </a>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700 shadow-sm divide-y divide-slate-100 dark:divide-slate-700">
            @forelse($hubGrades as $g)
                <a href="{{ $g['url'] }}" class="flex items-center justify-between gap-4 p-4 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $g['type'] === 'quiz' ? 'bg-indigo-100 text-indigo-700' : 'bg-amber-100 text-amber-700' }}">
                                {{ $g['type'] === 'quiz' ? ($isAr ? 'كويز' : __('Quiz')) : ($isAr ? 'واجب' : __('Assignment')) }}
                            </span>
                            <span class="text-xs font-semibold app-muted truncate">{{ $g['subject_name'] }}</span>
                        </div>
                        <p class="font-bold app-title mt-1 truncate">{{ $g['title'] }}</p>
                    </div>
                    <div class="text-end shrink-0">
                        <p class="text-sm font-black app-title" dir="ltr">{{ number_format((float) $g['score'], 1) }} / {{ number_format((float) $g['max_score'], 1) }}</p>
                        @if($g['percentage'] !== null)
                            <p class="text-xs font-bold {{ $g['percentage'] >= 50 ? 'text-emerald-600' : 'text-rose-600' }}" dir="ltr">{{ $g['percentage'] }}%</p>
                        @endif
                    </div>
                </a>
            @empty
                <div class="p-12 text-center app-muted text-sm">
                    {{ $isAr ? 'لم يتم رصد درجات بعد. ابدأ بحل الكويزات والواجبات!' : __('No grades recorded yet.') }}
                </div>
            @endforelse
        </div>
    </div>

    <div class="h-40 md:hidden"></div>
</div>
@endsection
