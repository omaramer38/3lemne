@extends('layouts.app')

@section('content')
@php
    $isAr = app()->getLocale() === 'ar';
    $t = fn (string $en, string $ar) => $isAr ? $ar : $en;
@endphp
    <div class="space-y-6 sm:space-y-8 pb-24">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2 text-xs sm:text-sm app-muted mb-1">
                    <a href="{{ route('student.subjects.show', $subject) }}" class="hover:text-indigo-600 dark:hover:text-indigo-400 transition">{{ $subject->name }}</a>
                    <span>/</span>
                    <span class="app-title font-semibold">{{ $t('Assignments', 'الواجبات والتكليفات') }}</span>
                </div>
                <h1 class="app-title text-2xl sm:text-3xl font-extrabold break-words">
                    {{ $isAr ? 'واجباتي في مادة ' . $subject->name : __('Assignments for ') . $subject->name }}
                </h1>
                <p class="app-muted text-sm mt-1">
                    {{ $t('Submit your solutions on time to get graded.', 'ارفع حلولك في الموعد المحدد ليتم مراجعتها وتصحيحها.') }}
                </p>
            </div>
            <a href="{{ route('student.subjects.show', $subject) }}"
               class="inline-flex shrink-0 items-center gap-2 self-start rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                <i data-lucide="{{ $isAr ? 'arrow-right' : 'arrow-left' }}" class="w-4 h-4"></i>
                <span>{{ $t('Back to Subject', 'العودة للمادة') }}</span>
            </a>
        </div>

        <!-- Assignments Grid -->
        @if ($assignments->isNotEmpty())
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 sm:gap-6">
                @foreach ($assignments as $assignment)
                    @php
                        $sub = $assignment->submissions->first();
                        $isMissedSub = $sub && $sub->status === 'missed';
                        $isOpen = $assignment->isOpen();
                        $isClosed = $assignment->isClosed();
                        $isLockedByPayment = $assignment->requires_monthly_payment && !($paidThisMonth ?? false);
                        $maxPoints = (float) ($assignment->total_points ?? 0);
                        $scoreVal = ($sub && $sub->score !== null) ? (float) $sub->score : null;
                        $isPassing = $scoreVal !== null && ($maxPoints > 0 ? $scoreVal >= ($maxPoints * 0.5) : true);
                    @endphp
                    <div class="surface-card rounded-2xl border border-slate-200 dark:border-slate-700 p-5 sm:p-6 shadow-sm hover:shadow-md transition flex flex-col justify-between gap-4">
                        <div>
                            <!-- Header & Status Badge -->
                            <div class="flex items-start justify-between gap-3 mb-3">
                                <h3 class="app-title text-lg font-bold line-clamp-2 break-words min-w-0">{{ $assignment->title }}</h3>
                                @if ($sub)
                                    @if ($sub->status === 'graded')
                                        <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30 shrink-0">
                                            {{ $t('Graded', 'تم التصحيح') }}
                                        </span>
                                    @elseif ($isMissedSub)
                                        <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30 shrink-0">
                                            {{ $t('Missed', 'فات الموعد') }}
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-blue-100 text-blue-700 border border-blue-200 dark:bg-blue-500/15 dark:text-blue-300 dark:border-blue-500/30 shrink-0">
                                            {{ $t('Submitted', 'تم التسليم') }}
                                        </span>
                                    @endif
                                @else
                                    @if ($isLockedByPayment)
                                        <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-amber-100 text-amber-800 border border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30 shrink-0 inline-flex items-center gap-1">
                                            <i data-lucide="lock" class="w-3 h-3"></i>
                                            {{ $t('Payment Required', 'يلزم سداد الشهر') }}
                                        </span>
                                    @elseif ($isOpen)
                                        <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30 shrink-0">
                                            {{ $t('Open', 'متاح للتسليم') }}
                                        </span>
                                    @elseif ($isClosed)
                                        <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30 shrink-0">
                                            {{ $t('Closed', 'مغلق') }}
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-amber-100 text-amber-700 border border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30 shrink-0">
                                            {{ $t('Upcoming', 'قادم قريباً') }}
                                        </span>
                                    @endif
                                @endif
                            </div>

                            <p class="app-muted text-sm line-clamp-2 mb-4">
                                {{ $assignment->description ?: $t('Click to view assignment details and submit.', 'انقر لمشاهدة تفاصيل الواجب ورفع الحل.') }}
                            </p>

                            <!-- Deadline & Score Details -->
                            <div class="space-y-2.5 text-xs border-t border-b border-slate-100 dark:border-slate-700/80 py-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="app-muted">{{ $t('Due Date:', 'آخر موعد للتسليم:') }}</span>
                                    <span dir="ltr" class="inline-block font-bold {{ $isClosed ? 'app-muted' : 'text-rose-600 dark:text-rose-400' }}">
                                        {{ $assignment->due_time?->format('Y-m-d h:i A') ?? '—' }}
                                    </span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="app-muted">{{ $t('Max Score:', 'الدرجة العظمى:') }}</span>
                                    <span class="app-title font-bold">{{ number_format($maxPoints, 1) }} {{ $t('pts', 'درجة') }}</span>
                                </div>
                                @if ($sub && ! $isMissedSub && $scoreVal !== null)
                                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100 dark:border-slate-700/80">
                                        <span class="app-title font-bold">{{ $t('Your Score:', 'درجتك المحققة:') }}</span>
                                        <span dir="ltr" class="inline-block font-black text-sm {{ $isPassing ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                            {{ number_format($scoreVal, 1) }} / {{ number_format($maxPoints, 1) }}
                                        </span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Action Button -->
                        <div>
                            @if ($sub && ! $isMissedSub)
                                <a href="{{ route('student.assignments.show', [$subject, $assignment]) }}"
                                   class="block w-full py-2.5 px-4 text-center rounded-xl text-sm font-bold transition border border-slate-200 bg-slate-100 text-slate-800 hover:bg-slate-200 dark:border-slate-600 dark:bg-slate-700 dark:text-slate-100 dark:hover:bg-slate-600">
                                    {{ $t('View Submission & Grade', 'عرض تفاصيل الواجب والتصحيح') }}
                                </a>
                            @elseif ($isMissedSub)
                                <a href="{{ route('student.assignments.show', [$subject, $assignment]) }}"
                                   class="block w-full py-2.5 px-4 text-center rounded-xl text-sm font-bold transition border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300">
                                    {{ $t('View Assignment Details', 'عرض تفاصيل الواجب') }}
                                </a>
                            @elseif ($isLockedByPayment)
                                <a href="{{ route('student.assignments.show', [$subject, $assignment]) }}"
                                   class="flex w-full py-2.5 px-4 items-center justify-center gap-1.5 rounded-xl text-sm font-bold transition border border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300">
                                    <i data-lucide="lock" class="w-4 h-4 shrink-0"></i>
                                    <span>{{ $t('Payment Required to Submit', 'يلزم سداد اشتراك الشهر للتسليم') }}</span>
                                </a>
                            @elseif ($isOpen)
                                <a href="{{ route('student.assignments.show', [$subject, $assignment]) }}"
                                   class="block w-full py-2.5 px-4 text-center rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm transition shadow-sm">
                                    {{ $t('Submit Assignment Now', 'رفع حل الواجب الآن') }}
                                </a>
                            @else
                                <a href="{{ route('student.assignments.show', [$subject, $assignment]) }}"
                                   class="block w-full py-2.5 px-4 text-center rounded-xl text-sm font-semibold transition border border-slate-200 bg-slate-100 text-slate-600 hover:bg-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                                    {{ $isClosed ? $t('Submission Closed', 'انتهى موعد التسليم') : $t('Not Started Yet', 'لم يبدأ بعد') }}
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($assignments->hasPages())
                <div class="pt-4">
                    {{ $assignments->links() }}
                </div>
            @endif
        @else
            <div class="surface-card border border-slate-200 dark:border-slate-700 rounded-2xl p-12 text-center max-w-lg mx-auto">
                <div class="w-16 h-16 bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-400 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <i data-lucide="check-circle" class="w-8 h-8"></i>
                </div>
                <h3 class="app-title text-xl font-bold mb-2">{{ $t('No assignments right now', 'لا توجد واجبات مطلوبة حالياً') }}</h3>
                <p class="app-muted text-sm">{{ $t('New assignments from your teacher will appear here.', 'عندما يقوم معلم المادة بإضافة واجبات أو تكليفات جديدة ستظهر هنا مباشرة.') }}</p>
            </div>
        @endif
    </div>
@endsection
