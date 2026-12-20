@extends('layouts.admin')

@section('content')
@php
    $totalStorageGb = round($totalStorageBytes / 1024 / 1024 / 1024, 2);
    $totalBwGb = round($totalBandwidthBytes / 1024 / 1024 / 1024, 2);
    $estimatedCostEgp = round(($totalBwGb * 3) + ($totalStorageGb * 0.5), 1);
@endphp

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="app-title text-2xl sm:text-3xl font-black flex items-center gap-2.5">
                <i data-lucide="shield-check" class="h-7 w-7 text-indigo-600"></i>
                <span>{{ __('مراقبة الفيديو المحمي (Bunny Stream)') }}</span>
            </h1>
            <p class="app-muted mt-1 text-sm">
                {{ __('شهر المحاسبة الحالي:') }} <strong>{{ $period }}</strong>
                @if ($libraryId)
                    · Library ID: <code class="font-mono font-bold">{{ $libraryId }}</code>
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($isConfigured)
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1.5 text-xs font-bold text-emerald-700">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    {{ __('المفاتيح مفعّلة') }}
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 border border-rose-200 px-3 py-1.5 text-xs font-bold text-rose-700">
                    <span class="h-2 w-2 rounded-full bg-rose-500"></span>
                    {{ __('غير مفعّل في .env') }}
                </span>
            @endif

            <form method="POST" action="{{ route('admin.bunny.test') }}">
                @csrf
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-indigo-700">
                    <i data-lucide="wifi" class="h-4 w-4"></i>
                    <span>{{ __('اختبار الاتصال بـ Bunny') }}</span>
                </button>
            </form>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
            <p class="text-xs font-bold text-gray-500">{{ __('إجمالي الفيديوهات') }}</p>
            <p class="mt-2 text-2xl font-black text-gray-900">{{ $totalVideos }}</p>
        </div>
        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
            <p class="text-xs font-bold text-gray-500">{{ __('التخزين المستخدم') }}</p>
            <p class="mt-2 text-2xl font-black text-indigo-600">{{ $totalStorageGb }} <span class="text-xs font-bold text-gray-400">GB</span></p>
        </div>
        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
            <p class="text-xs font-bold text-gray-500">{{ __('استهلاك المشاهدة') }}</p>
            <p class="mt-2 text-2xl font-black text-emerald-600">{{ $totalBwGb }} <span class="text-xs font-bold text-gray-400">GB</span></p>
        </div>
        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
            <p class="text-xs font-bold text-gray-500">{{ __('التكلفة التقديرية (ج.م)') }}</p>
            <p class="mt-2 text-2xl font-black text-slate-900">~{{ number_format($estimatedCostEgp, 0) }} <span class="text-xs font-bold text-gray-400">EGP</span></p>
        </div>
        <div class="rounded-2xl border {{ ($blockedCount + $warningCount) > 0 ? 'border-amber-200 bg-amber-50' : 'border-gray-100 bg-white' }} p-5 shadow-sm">
            <p class="text-xs font-bold text-gray-600">{{ __('تنبيهات الاستهلاك') }}</p>
            <p class="mt-2 text-2xl font-black {{ $blockedCount > 0 ? 'text-rose-600' : ($warningCount > 0 ? 'text-amber-600' : 'text-emerald-600') }}">
                {{ $blockedCount + $warningCount }}
            </p>
            <p class="text-[11px] font-semibold text-gray-500 mt-0.5">{{ $blockedCount }} موقوف · {{ $warningCount }} قريب من الحد</p>
        </div>
    </div>

    <!-- Teachers Usage Table -->
    <div class="overflow-hidden rounded-3xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-100 px-6 py-4 flex items-center justify-between">
            <h2 class="text-lg font-black text-gray-900">{{ __('استهلاك المدرسين والتحكم في الكوتا') }}</h2>
            <a href="{{ route('admin.plans.index') }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-700">{{ __('تعديل كوتا الباقات ←') }}</a>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-[920px] w-full text-sm">
                <thead class="bg-gray-50 text-xs font-bold text-gray-600">
                    <tr>
                        <th class="px-5 py-3 text-start">{{ __('المدرس / الباقة') }}</th>
                        <th class="px-5 py-3 text-center">{{ __('الحالة') }}</th>
                        <th class="px-5 py-3 text-center">{{ __('الفيديوهات') }}</th>
                        <th class="px-5 py-3 text-start">{{ __('التخزين (GB)') }}</th>
                        <th class="px-5 py-3 text-start">{{ __('المشاهدة الشهرية (GB)') }}</th>
                        <th class="px-5 py-3 text-center">{{ __('الجلسات') }}</th>
                        <th class="px-5 py-3 text-start">{{ __('زيادة كوتا / تحكم') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($rows as $row)
                        @php $t = $row['teacher']; @endphp
                        <tr class="hover:bg-gray-50/70 transition">
                            <td class="px-5 py-4">
                                <p class="font-bold text-gray-900">{{ $t->name }}</p>
                                <p class="text-xs text-gray-500">{{ $t->plan?->name ?? __('بدون باقة') }}</p>
                            </td>
                            <td class="px-5 py-4 text-center">
                                @if ($row['status'] === 'blocked')
                                    <span class="inline-flex rounded-full bg-rose-100 px-2.5 py-1 text-[11px] font-black text-rose-700">{{ __('موقوف (100%)') }}</span>
                                @elseif ($row['status'] === 'warning')
                                    <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-black text-amber-800">{{ __('قريب من الحد') }}</span>
                                @else
                                    <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-black text-emerald-700">{{ __('طبيعي') }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-center font-bold text-gray-800">{{ $row['videos_count'] }}</td>
                            <td class="px-5 py-4 w-48">
                                <div class="flex justify-between text-xs font-bold mb-1">
                                    <span>{{ $row['storage_used_gb'] }} GB</span>
                                    <span class="text-gray-400">{{ $row['storage_limit_gb'] > 0 ? $row['storage_limit_gb'] . ' GB' : '∞' }}</span>
                                </div>
                                <div class="h-2 w-full rounded-full bg-gray-100 overflow-hidden">
                                    <div class="h-full rounded-full {{ $row['storage_pct'] >= 80 ? 'bg-amber-500' : 'bg-indigo-600' }}" style="width: {{ $row['storage_pct'] }}%"></div>
                                </div>
                            </td>
                            <td class="px-5 py-4 w-56">
                                <div class="flex justify-between text-xs font-bold mb-1">
                                    <span>{{ $row['bw_used_gb'] }} GB</span>
                                    <span class="text-gray-500">
                                        {{ $row['effective_bw_limit_gb'] > 0 ? $row['effective_bw_limit_gb'] . ' GB' : '∞' }}
                                        @if ($row['bonus_gb'] > 0)
                                            <span class="text-emerald-600">(+{{ $row['bonus_gb'] }})</span>
                                        @endif
                                    </span>
                                </div>
                                <div class="h-2 w-full rounded-full bg-gray-100 overflow-hidden">
                                    <div class="h-full rounded-full {{ $row['bw_pct'] >= 100 ? 'bg-rose-600' : ($row['bw_pct'] >= 80 ? 'bg-amber-500' : 'bg-emerald-600') }}" style="width: {{ $row['bw_pct'] }}%"></div>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-center font-bold text-gray-700">{{ $row['sessions'] }}</td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap items-center gap-2">
                                    <form method="POST" action="{{ route('admin.bunny.bonus', $t) }}" class="flex items-center gap-1">
                                        @csrf
                                        <input type="number" name="bonus_gb" value="100" min="1" max="5000" step="10"
                                            class="w-16 rounded-lg border border-gray-200 px-2 py-1 text-xs font-bold text-center">
                                        <button type="submit" class="rounded-lg bg-emerald-600 px-2.5 py-1.5 text-[11px] font-bold text-white hover:bg-emerald-700">
                                            +GB
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.bunny.reset', $t) }}"
                                        onsubmit="return confirm('تصفير عداد المشاهدة الشهري لهذا المدرس؟')">
                                        @csrf
                                        <button type="submit" class="rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-[11px] font-bold text-gray-600 hover:bg-gray-100" title="تصفير العداد">
                                            تصفير
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-gray-500 text-sm">
                                {{ __('لا يوجد مدرسين على باقات الفيديو المحمي بعد. فعّل الميزة من صفحة الباقات.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
