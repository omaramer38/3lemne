@extends('layouts.app')

@section('content')
@php
    $materialsMb = round($totalMaterialsBytes / 1024 / 1024, 2);
    $submissionsMb = round($totalSubmissionKb / 1024, 2);
    $limitMb = $storageLimitBytes > 0 ? round($storageLimitBytes / 1024 / 1024, 1) : 0;
    $usagePercent = $storageLimitBytes > 0 ? min(100, round(($totalMaterialsBytes / $storageLimitBytes) * 100, 1)) : 0;
@endphp

<div class="mx-auto max-w-6xl space-y-6 px-2 sm:px-4 py-4">
    <!-- Header -->
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="app-title text-2xl sm:text-3xl font-black flex items-center gap-2.5">
                <i data-lucide="hard-drive" class="h-7 w-7 text-indigo-600 dark:text-indigo-400"></i>
                <span>{{ __('إدارة المساحة والتنظيف الآمن') }}</span>
            </h1>
            <p class="app-muted mt-1 text-sm">
                {{ __('نظّف ملفات الواجبات القديمة والكاش المؤقت حسب كل مادة (ثانوية عامة سنة كاملة أو نظام ترمين) بدون فقدان أي درجة أو بنك أسئلة.') }}
            </p>
        </div>
    </div>

    <!-- Safety Guarantee Banner -->
    <div class="rounded-2xl border border-emerald-200/80 bg-emerald-50/70 p-4 sm:p-5 dark:border-emerald-500/20 dark:bg-emerald-500/10">
        <div class="flex items-start gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white">
                <i data-lucide="shield-check" class="h-5 w-5"></i>
            </div>
            <div class="space-y-1">
                <h2 class="text-sm font-black text-emerald-900 dark:text-emerald-100">{{ __('بياناتك المهمة محمية بنسبة 100%') }}</h2>
                <p class="text-xs leading-relaxed text-emerald-800/90 dark:text-emerald-200/90">
                    {{ __('التنظيف هنا لا يمس أبداً: بنك الأسئلة، الوحدات، أسئلة الكويزات، الدرجات، ملاحظات الـ AI والمدرس، سجل الشهادات، أو التسليمات التي لم تُصحّح بعد.') }}
                    @if ($protectedSubmissionsCount > 0)
                        <strong>({{ $protectedSubmissionsCount }} {{ __('تسليم غير مصحّح محمي حالياً') }})</strong>
                    @endif
                </p>
            </div>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="surface-card rounded-2xl p-5">
            <p class="app-muted text-xs font-bold">{{ __('مساحة الملازم من الباقة') }}</p>
            <p class="app-title mt-2 text-2xl font-black">{{ number_format($materialsMb, 1) }} <span class="text-xs font-bold app-muted">MB</span></p>
            @if ($limitMb > 0)
                <div class="mt-3">
                    <div class="flex justify-between text-[11px] font-bold app-muted mb-1">
                        <span>{{ $usagePercent }}%</span>
                        <span>{{ number_format($limitMb, 0) }} MB</span>
                    </div>
                    <div class="h-2 w-full rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                        <div class="h-full rounded-full {{ $usagePercent >= 85 ? 'bg-rose-500' : ($usagePercent >= 65 ? 'bg-amber-500' : 'bg-indigo-600') }}" style="width: {{ $usagePercent }}%"></div>
                    </div>
                </div>
            @endif
        </div>

        <div class="surface-card rounded-2xl p-5">
            <p class="app-muted text-xs font-bold">{{ __('ملفات واجبات مصحّحة') }}</p>
            <p class="mt-2 text-2xl font-black text-amber-600 dark:text-amber-400">{{ number_format($submissionsMb, 1) }} <span class="text-xs font-bold app-muted">MB</span></p>
            <p class="app-muted mt-1 text-xs font-semibold">{{ $totalSubmissionFiles }} {{ __('ملف قابل للتنظيف') }}</p>
        </div>

        <div class="surface-card rounded-2xl p-5">
            <p class="app-muted text-xs font-bold">{{ __('تسليمات غير مصحّحة (محمية)') }}</p>
            <p class="mt-2 text-2xl font-black text-emerald-600 dark:text-emerald-400">{{ $protectedSubmissionsCount }}</p>
            <p class="app-muted mt-1 text-xs font-semibold">{{ __('لن يتم حذف ملفاتها') }}</p>
        </div>

        <div class="surface-card rounded-2xl p-5">
            <p class="app-muted text-xs font-bold">{{ __('كاش شهادات PDF مؤقتة') }}</p>
            <p class="mt-2 text-2xl font-black text-indigo-600 dark:text-indigo-400">{{ $cachedCertificatesCount }}</p>
            <p class="app-muted mt-1 text-xs font-semibold">{{ __('تُعاد طباعتها عند التحميل') }}</p>
        </div>
    </div>

    <!-- Cleanup Controls Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Card 1: Clean Graded Assignment Submission Files -->
        <div class="surface-elevated rounded-3xl p-5 sm:p-6 lg:col-span-2">
            <div class="flex items-start gap-3 mb-5">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-amber-100 text-amber-600 dark:bg-amber-500/20 dark:text-amber-300">
                    <i data-lucide="folder-minus" class="h-6 w-6"></i>
                </div>
                <div>
                    <h2 class="app-title text-lg font-black">{{ __('تنظيف ملفات تسليمات الواجبات المصحّحة') }}</h2>
                    <p class="app-muted text-xs mt-0.5">
                        {{ __('اختر المادة والمدة المناسبة (مثال: الثانوية العامة بعد 12 شهر، صفوف الترمين بعد 3 أو 6 شهور).') }}
                    </p>
                </div>
            </div>

            <form method="POST" action="{{ route('storage.clean-submissions') }}"
                onsubmit="return confirm('{{ __('سيتم حذف ملفات التسليمات المصحّحة المطابقة فقط لتوفير المساحة. جميع الدرجات وملاحظات الـ AI ستظل محفوظة. هل تريد المتابعة؟') }}')"
                class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="cleanup_subject_id" class="mb-1.5 block text-xs font-bold app-muted">{{ __('المادة') }}</label>
                        <select id="cleanup_subject_id" name="subject_id" class="w-full min-h-[44px] py-2.5 leading-normal rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm font-medium dark:border-slate-700 dark:bg-slate-900">
                            <option value="">{{ __('كل موادي') }}</option>
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="cleanup_older_than" class="mb-1.5 block text-xs font-bold app-muted">{{ __('الملفات الأقدم من') }}</label>
                        <select id="cleanup_older_than" name="older_than_days" required class="w-full min-h-[44px] py-2.5 leading-normal rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm font-medium dark:border-slate-700 dark:bg-slate-900">
                            <option value="365">{{ __('12 شهر (مناسب للثانوية العامة)') }}</option>
                            <option value="180">{{ __('6 شهور (نهاية الترم)') }}</option>
                            <option value="90">{{ __('3 شهور') }}</option>
                            <option value="30">{{ __('شهر واحد') }}</option>
                            <option value="0">{{ __('كل الملفات المصحّحة فوراً (تنظيف يدوي)') }}</option>
                        </select>
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-2xl bg-amber-600 px-6 py-2.5 text-sm font-black text-white shadow-sm transition hover:bg-amber-700 disabled:opacity-50 disabled:cursor-not-allowed"
                        @disabled($totalSubmissionFiles === 0)>
                        <i data-lucide="trash-2" class="h-4 w-4"></i>
                        <span>{{ __('تنظيف ملفات الواجبات الآن') }}</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Card 2: Clear Cached Certificate PDFs -->
        <div class="surface-elevated rounded-3xl p-5 sm:p-6 flex flex-col justify-between gap-5">
            <div>
                <div class="flex items-start gap-3 mb-4">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-indigo-100 text-indigo-600 dark:bg-indigo-500/20 dark:text-indigo-300">
                        <i data-lucide="award" class="h-6 w-6"></i>
                    </div>
                    <div>
                        <h2 class="app-title text-lg font-black">{{ __('كاش الشهادات PDF') }}</h2>
                        <p class="app-muted text-xs mt-0.5">
                            {{ __('آمن تماماً: يمسح النسخ المؤقتة فقط، وتُعاد الطباعة فور تحميل الطالب للشهادة.') }}
                        </p>
                    </div>
                </div>

                <div class="rounded-2xl bg-slate-50 border border-slate-100 p-4 text-center dark:bg-slate-800/60 dark:border-slate-700">
                    <p class="text-3xl font-black text-indigo-600 dark:text-indigo-400">{{ $cachedCertificatesCount }}</p>
                    <p class="app-muted text-xs font-bold mt-1">{{ __('ملف PDF مؤقت مخزّن حالياً') }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('storage.clean-certificates') }}"
                onsubmit="return confirm('{{ __('سيتم مسح ملفات الـ PDF المؤقتة للشهادات فقط بدون حذف أي شهادة. هل تريد المتابعة؟') }}')">
                @csrf
                <button type="submit"
                    class="w-full inline-flex items-center justify-center gap-2 rounded-2xl bg-indigo-600 px-5 py-2.5 text-sm font-black text-white shadow-sm transition hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed"
                    @disabled($cachedCertificatesCount === 0)>
                    <i data-lucide="sparkles" class="h-4 w-4"></i>
                    <span>{{ __('تنظيف كاش الشهادات') }}</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Per-Subject Storage Table -->
    @if (!empty($hasProtectedVideo))
        @php
            $vStorageUsedGb = round(($videoStorageUsedBytes ?? 0) / 1024 / 1024 / 1024, 2);
            $vBwUsedGb = round(($videoBandwidthUsedBytes ?? 0) / 1024 / 1024 / 1024, 2);
            $vStoragePct = ($videoStorageLimitGb ?? 0) > 0 ? min(100, round(($vStorageUsedGb / $videoStorageLimitGb) * 100, 1)) : 0;
            $vBwPct = ($videoBandwidthLimitGb ?? 0) > 0 ? min(100, round(($vBwUsedGb / $videoBandwidthLimitGb) * 100, 1)) : 0;
        @endphp
        <div class="surface-elevated rounded-3xl border border-indigo-200/70 p-5 sm:p-6 dark:border-indigo-500/20">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-indigo-600 text-white">
                        <i data-lucide="shield-check" class="h-6 w-6"></i>
                    </div>
                    <div>
                        <h2 class="app-title text-lg font-black">{{ __('كوتا الفيديو المحمي (Bunny Stream)') }}</h2>
                        <p class="app-muted text-xs">{{ __('استهلاكك الشهري الحالي للبث المشفّر — يتجدد تلقائياً أول كل شهر.') }}</p>
                    </div>
                </div>
                <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-bold text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300">
                    {{ $videoPlaybackSessions ?? 0 }} {{ __('جلسة مشاهدة هذا الشهر') }}
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="rounded-2xl bg-slate-50 p-4 dark:bg-slate-800/60">
                    <div class="flex justify-between text-xs font-bold mb-2">
                        <span class="app-muted">{{ __('تخزين الفيديو المحمي') }}</span>
                        <span class="app-title">{{ $vStorageUsedGb }} / {{ $videoStorageLimitGb }} GB</span>
                    </div>
                    <div class="h-2.5 w-full rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                        <div class="h-full rounded-full {{ $vStoragePct >= 85 ? 'bg-rose-500' : 'bg-indigo-600' }}" style="width: {{ $vStoragePct }}%"></div>
                    </div>
                </div>
                <div class="rounded-2xl bg-slate-50 p-4 dark:bg-slate-800/60">
                    <div class="flex justify-between text-xs font-bold mb-2">
                        <span class="app-muted">{{ __('باندويث المشاهدة الشهري') }}</span>
                        <span class="app-title">{{ $vBwUsedGb }} / {{ $videoBandwidthLimitGb }} GB</span>
                    </div>
                    <div class="h-2.5 w-full rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                        <div class="h-full rounded-full {{ $vBwPct >= 85 ? 'bg-rose-500' : 'bg-emerald-600' }}" style="width: {{ $vBwPct }}%"></div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="surface-card overflow-hidden rounded-3xl">
        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-800">
            <h2 class="app-title text-lg font-black">{{ __('توزيع المساحة حسب المادة') }}</h2>
            <p class="app-muted text-xs mt-0.5">{{ __('للمساعدة في قرار التنظيف لكل صف دراسي بشكل مستقل.') }}</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-[600px] w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800/60">
                    <tr>
                        <th class="px-5 py-3 text-start text-xs font-bold app-muted">{{ __('المادة') }}</th>
                        <th class="px-5 py-3 text-start text-xs font-bold app-muted">{{ __('عدد الملازم') }}</th>
                        <th class="px-5 py-3 text-start text-xs font-bold app-muted">{{ __('حجم الملازم') }}</th>
                        <th class="px-5 py-3 text-start text-xs font-bold app-muted">{{ __('ملفات واجبات مصحّحة') }}</th>
                        <th class="px-5 py-3 text-start text-xs font-bold app-muted">{{ __('حجم ملفات الواجبات') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($subjectBreakdown as $row)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition">
                            <td class="px-5 py-3.5 font-bold app-title">{{ $row['name'] }}</td>
                            <td class="px-5 py-3.5 app-muted">{{ $row['materials_count'] }}</td>
                            <td class="px-5 py-3.5 font-semibold text-indigo-600 dark:text-indigo-400">{{ number_format($row['materials_mb'], 2) }} MB</td>
                            <td class="px-5 py-3.5 app-muted">{{ $row['submission_files_count'] }}</td>
                            <td class="px-5 py-3.5 font-semibold text-amber-600 dark:text-amber-400">{{ number_format($row['submissions_mb'], 2) }} MB</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center app-muted text-sm">{{ __('لا توجد مواد بعد.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
