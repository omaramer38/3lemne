@extends('layouts.admin')

@section('content')
@php
    $totalStorageGb = round($totalStorageBytes / 1024 / 1024 / 1024, 2);
    $totalBwGb = round($totalBandwidthBytes / 1024 / 1024 / 1024, 2);
    $estimatedCostEgp = round(($totalBwGb * $estBwRateEgp) + ($totalStorageGb * $estStorageRateEgp), 1);
@endphp

<div class="space-y-4">
    <!-- Header -->
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <h1 class="app-title text-2xl sm:text-3xl font-black flex items-center gap-2.5">
                <i data-lucide="shield-check" class="h-7 w-7" style="color: var(--brand-primary);"></i>
                <span>{{ __('مراقبة الفيديو المحمي (Bunny Stream)') }}</span>
            </h1>
            <p class="app-muted mt-1 text-xs sm:text-sm">
                {{ __('شهر المحاسبة الحالي:') }} <strong class="app-title">{{ $period }}</strong>
                @if ($libraryId)
                    · Library ID: <code class="font-mono font-bold app-title" dir="ltr">{{ $libraryId }}</code>
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($isConfigured)
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-bold"
                    style="background: var(--success-soft); color: #059669;">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    {{ __('المفاتيح مفعّلة') }}
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-bold"
                    style="background: var(--danger-soft); color: #e11d48;">
                    <span class="h-2 w-2 rounded-full bg-rose-500"></span>
                    {{ __('غير مفعّل في .env') }}
                </span>
            @endif

            <form method="POST" action="{{ route('admin.platform.settings.toggleVideo') }}"
                data-confirm="{{ $videoSystemActive ? __('هل أنت متأكد من إيقاف تشغيل الفيديو (شامل Bunny) لكل الطلاب فوراً؟') : __('هل أنت متأكد من إعادة تفعيل تشغيل الفيديو لكل الطلاب؟') }}">
                @csrf
                <button type="submit"
                    class="inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-bold text-white shadow-sm transition-premium cursor-pointer {{ $videoSystemActive ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700' }}">
                    <i data-lucide="{{ $videoSystemActive ? 'power' : 'play' }}" class="h-4 w-4"></i>
                    <span>{{ $videoSystemActive ? __('إيقاف نظام الفيديو') : __('تفعيل نظام الفيديو') }}</span>
                </button>
            </form>

            <form method="POST" action="{{ route('admin.bunny.test') }}">
                @csrf
                <button type="submit"
                    class="inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-bold text-white shadow-sm transition-premium hover:opacity-95 cursor-pointer"
                    style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%);">
                    <i data-lucide="wifi" class="h-4 w-4"></i>
                    <span>{{ __('اختبار الاتصال بـ Bunny') }}</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Billing Notice -->
    <div class="premium-card px-4 py-3 flex items-start gap-3"
        style="background: var(--warning-soft) !important; border-color: color-mix(in srgb, #f59e0b 30%, transparent) !important;">
        <i data-lucide="alert-triangle" class="h-4 w-4 shrink-0 mt-0.5" style="color: #b45309;"></i>
        <p class="text-xs font-semibold app-title leading-relaxed">
            التكلفة والاستهلاك المعروضان هما <strong>تقدير محلي تقريبي</strong> (السعر المقدر: {{ $estBwRateEgp }} ج.م/GB مشاهدة · {{ $estStorageRateEgp }} ج.م/GB تخزين) وليسا فاتورة Bunny الفعلية (حساب Bunny يطبق حداً أدنى شهرياً <strong>$1</strong> وأسعاراً تختلف حسب المنطقة).
            تأكد أيضاً من تفعيل <strong>Token Authentication</strong> و <strong>Allowed Referrers</strong> داخل لوحة تحكم Bunny لحماية الباندويث.
        </p>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3">
        <div class="premium-card p-4">
            <p class="app-soft text-[11px] font-bold">{{ __('إجمالي الفيديوهات') }}</p>
            <p class="mt-1.5 text-2xl font-black app-title">{{ number_format($totalVideos) }}</p>
            @if ($totalUnknownSizeVideos > 0)
                <p class="text-[10px] font-semibold mt-0.5" style="color: #b45309;">{{ $totalUnknownSizeVideos }} غير مقاس الحجم بعد</p>
            @endif
        </div>
        <div class="premium-card p-4">
            <p class="app-soft text-[11px] font-bold">{{ __('التخزين المستخدم') }}</p>
            <p class="mt-1.5 text-2xl font-black" style="color: var(--brand-primary);" dir="ltr">{{ $totalStorageGb }} <span class="text-xs font-bold app-muted">GB</span></p>
        </div>
        <div class="premium-card p-4">
            <p class="app-soft text-[11px] font-bold">{{ __('استهلاك المشاهدة') }}</p>
            <p class="mt-1.5 text-2xl font-black text-emerald-600 dark:text-emerald-400" dir="ltr">{{ $totalBwGb }} <span class="text-xs font-bold app-muted">GB</span></p>
        </div>
        <div class="premium-card p-4">
            <p class="app-soft text-[11px] font-bold">{{ __('التكلفة التقديرية (ج.م)') }}</p>
            <p class="mt-1.5 text-2xl font-black app-title" dir="ltr">~{{ number_format($estimatedCostEgp, 0) }} <span class="text-xs font-bold app-muted">EGP</span></p>
            <p class="app-soft text-[10px] mt-0.5">{{ __('تقدير محلي فقط') }}</p>
        </div>
        <div class="premium-card p-4">
            <p class="app-soft text-[11px] font-bold">{{ __('تنبيهات الاستهلاك') }}</p>
            <p class="mt-1.5 text-2xl font-black {{ $blockedCount > 0 ? 'text-rose-600 dark:text-rose-400' : ($warningCount > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400') }}">
                {{ $blockedCount + $warningCount }}
            </p>
            <p class="app-soft text-[10px] font-semibold mt-0.5">{{ $blockedCount }} موقوف · {{ $warningCount }} قريب من الحد</p>
        </div>
    </div>

    <!-- Filters -->
    <div class="premium-card p-4">
        <form action="{{ route('admin.bunny.index') }}" method="GET" style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem;">
            <div class="relative" style="flex: 1 1 260px; min-width: 220px;">
                <div class="absolute inset-y-0 start-0 ps-3.5 flex items-center pointer-events-none app-soft">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" maxlength="255"
                    aria-label="{{ __('Search teacher name or email...') }}"
                    class="w-full ps-10 pe-4 rounded-xl text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                    style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 44px; line-height: 1.5; padding-top: 0.5rem; padding-bottom: 0.5rem;"
                    placeholder="{{ __('ابحث باسم المدرس أو بريده...') }}">
            </div>

            <select name="status" aria-label="{{ __('Status') }}"
                class="rounded-xl text-xs sm:text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                style="flex: 0 1 200px; min-width: 170px; background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 44px; line-height: 1.5; padding: 0.5rem 0.875rem;">
                <option value="">{{ __('كل الحالات') }}</option>
                <option value="blocked" @selected(request('status') === 'blocked')>{{ __('موقوف (100%)') }}</option>
                <option value="warning" @selected(request('status') === 'warning')>{{ __('قريب من الحد (80%+)') }}</option>
                <option value="ok" @selected(request('status') === 'ok')>{{ __('طبيعي') }}</option>
            </select>

            <div class="flex items-center gap-2 shrink-0" style="flex: 0 0 auto;">
                <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl px-5 text-sm font-bold text-white shadow-sm transition-premium hover:opacity-95 cursor-pointer whitespace-nowrap"
                    style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%); min-height: 44px;">
                    <i data-lucide="sliders-horizontal" class="w-4 h-4"></i>
                    <span>{{ __('Filter') }}</span>
                </button>
                @if ($hasFilters)
                    <a href="{{ route('admin.bunny.index') }}"
                        title="{{ __('Clear Filters') }}"
                        aria-label="{{ __('Clear Filters') }}"
                        class="inline-flex items-center justify-center rounded-xl transition-premium hover:opacity-90 shrink-0"
                        style="background: var(--danger-soft); color: #e11d48; width: 44px; height: 44px;">
                        <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Teachers Usage Table -->
    <div class="space-y-3">
        <div class="premium-card overflow-hidden">
            <div class="px-5 py-4 flex flex-wrap items-center justify-between gap-2" style="border-bottom: 1px solid var(--border-primary);">
                <div>
                    <h2 class="app-title text-base sm:text-lg font-black">{{ __('استهلاك المدرسين والتحكم في الكوتا') }}</h2>
                    <p class="app-soft text-[11px]">السقف التراكمي للباندويث الإضافي: {{ $maxBonusGbPerMonth }} GB شهرياً لكل مدرس.</p>
                </div>
                <a href="{{ route('admin.plans.index') }}" class="text-xs font-bold hover:opacity-80 transition-opacity" style="color: var(--brand-primary);">
                    {{ __('تعديل كوتا الباقات ←') }}
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-[880px] w-full text-sm border-collapse">
                    <thead>
                        <tr>
                            <th class="px-5 py-3 text-start text-[11px] font-bold">{{ __('المدرس / الباقة') }}</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold">{{ __('الحالة') }}</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold">{{ __('الفيديوهات') }}</th>
                            <th class="px-4 py-3 text-start text-[11px] font-bold">{{ __('التخزين (GB)') }}</th>
                            <th class="px-4 py-3 text-start text-[11px] font-bold">{{ __('المشاهدة الشهرية (GB)') }}</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold">{{ __('الجلسات') }}</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold">{{ __('زيادة كوتا / تحكم') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y" style="border-color: var(--border-primary);">
                        @forelse ($rows as $row)
                            @php $t = $row['teacher']; @endphp
                            <tr class="transition-premium hover:bg-[var(--brand-soft)]" style="border-color: var(--border-primary);">
                                <td class="px-5 py-3.5">
                                    <a href="{{ route('admin.teachers.show', $t) }}" class="app-title font-bold hover:text-[var(--brand-primary)] transition-colors block">
                                        {{ $t->name }}
                                    </a>
                                    <p class="app-soft text-xs mt-0.5">{{ $t->plan?->name ?? __('بدون باقة') }}</p>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    @if ($row['status'] === 'blocked')
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold" style="background: var(--danger-soft); color: #e11d48;">{{ __('موقوف (100%)') }}</span>
                                    @elseif ($row['status'] === 'warning')
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold" style="background: var(--warning-soft); color: #b45309;">{{ __('قريب من الحد') }}</span>
                                    @else
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold" style="background: var(--success-soft); color: #059669;">{{ __('طبيعي') }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <a href="{{ route('admin.platform.materials', ['teacher_id' => $t->id, 'type' => 'bunny_video']) }}"
                                        class="app-title font-bold hover:text-[var(--brand-primary)] transition-colors">
                                        {{ number_format($row['videos_count']) }}
                                    </a>
                                    @if ($row['unknown_size_count'] > 0)
                                        <p class="text-[10px] font-semibold mt-0.5" style="color: #b45309;">{{ $row['unknown_size_count'] }} غير مقاس</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 w-44">
                                    <div class="flex justify-between text-xs font-bold mb-1" dir="ltr">
                                        <span class="app-title">{{ $row['storage_used_gb'] }} GB</span>
                                        <span class="app-soft">{{ $row['storage_limit_gb'] > 0 ? $row['storage_limit_gb'] . ' GB' : '∞' }}</span>
                                    </div>
                                    <div class="h-2 w-full rounded-full overflow-hidden" style="background: var(--surface-muted);">
                                        <div class="h-full rounded-full {{ $row['storage_pct'] >= 100 ? 'bg-rose-600' : ($row['storage_pct'] >= 80 ? 'bg-amber-500' : 'bg-indigo-600') }}" style="width: {{ $row['storage_pct'] }}%"></div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 w-52">
                                    <div class="flex justify-between text-xs font-bold mb-1" dir="ltr">
                                        <span class="app-title">{{ $row['bw_used_gb'] }} GB</span>
                                        <span class="app-muted">
                                            {{ $row['effective_bw_limit_gb'] > 0 ? $row['effective_bw_limit_gb'] . ' GB' : '∞' }}
                                            @if ($row['bonus_gb'] > 0)
                                                <span class="text-emerald-600 dark:text-emerald-400">(+{{ $row['bonus_gb'] }})</span>
                                            @endif
                                        </span>
                                    </div>
                                    <div class="h-2 w-full rounded-full overflow-hidden" style="background: var(--surface-muted);">
                                        <div class="h-full rounded-full {{ $row['bw_pct'] >= 100 ? 'bg-rose-600' : ($row['bw_pct'] >= 80 ? 'bg-amber-500' : 'bg-emerald-600') }}" style="width: {{ $row['bw_pct'] }}%"></div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-center font-bold app-title">{{ number_format($row['sessions']) }}</td>
                                <td class="px-5 py-3.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <form method="POST" action="{{ route('admin.bunny.bonus', $t) }}" class="flex items-center gap-1"
                                            data-confirm="هل أنت متأكد من إضافة باندويث إضافي لهذا المدرس؟ (سيسمح باستهلاك إضافي على حساب Bunny)">
                                            @csrf
                                            <input type="number" name="bonus_gb" value="10" min="1" max="500" step="1"
                                                class="w-16 rounded-lg px-2 py-1.5 text-xs font-bold text-center"
                                                style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary);">
                                            <button type="submit" class="rounded-lg bg-emerald-600 px-2.5 py-1.5 text-[11px] font-bold text-white hover:bg-emerald-700 cursor-pointer">
                                                +GB
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.bunny.reset', $t) }}"
                                            data-confirm="تنبيه مالي: تصفير العداد المحلي يسمح للمدرس بالمشاهدة مجدداً ولا يصفّر فاتورة Bunny الفعلية. هل أنت متأكد؟">
                                            @csrf
                                            <button type="submit" class="rounded-lg px-2.5 py-1.5 text-[11px] font-bold transition-premium cursor-pointer"
                                                style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-secondary);"
                                                title="تصفير العداد التقديري">
                                                تصفير
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center app-muted text-sm font-semibold">
                                    {{ __('لا يوجد مدرسين على باقات الفيديو المحمي بعد. فعّل الميزة من صفحة الباقات.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($rows->hasPages())
            <div class="premium-card px-6 py-4">
                {{ $rows->links() }}
            </div>
        @endif
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!window.confirm(form.dataset.confirm)) {
                    event.preventDefault();
                }
            });
        });
    });
</script>
@endsection
