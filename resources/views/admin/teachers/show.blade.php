@extends('layouts.admin')

@section('content')
    @php
        $isRtl = app()->getLocale() === 'ar';
        $phoneDigits = $teacher->phone ? preg_replace('/\D+/', '', $teacher->phone) : '';
        if (str_starts_with($phoneDigits, '01') && strlen($phoneDigits) === 11) {
            $phoneDigits = '2' . $phoneDigits;
        }

        $statusStyle = match ($teacher->status) {
            'active' => ['bg' => 'var(--success-soft)', 'color' => '#059669'],
            'suspended' => ['bg' => 'var(--danger-soft)', 'color' => '#e11d48'],
            default => ['bg' => 'var(--surface-muted)', 'color' => 'var(--text-muted)'],
        };

        $studentUsagePct = $stats['student_limit'] > 0
            ? min(100, round(($stats['students_count'] / $stats['student_limit']) * 100, 1))
            : 0;

        $storageUsagePct = $stats['storage_limit_mb'] > 0
            ? min(100, round(($stats['storage_used_mb'] / $stats['storage_limit_mb']) * 100, 1))
            : 0;

        $subStatusMeta = fn (string $status): array => match ($status) {
            'paid' => ['label' => __('Paid'), 'bg' => 'var(--success-soft)', 'color' => '#059669'],
            'pending' => ['label' => __('Pending'), 'bg' => 'var(--warning-soft)', 'color' => '#b45309'],
            'failed' => ['label' => __('Rejected'), 'bg' => 'var(--danger-soft)', 'color' => '#e11d48'],
            default => ['label' => __(ucfirst($status)), 'bg' => 'var(--surface-muted)', 'color' => 'var(--text-muted)'],
        };
    @endphp

    <div class="space-y-6 animate-in fade-in duration-500">
        <!-- Header -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <a href="{{ route('admin.teachers.index') }}"
                    title="{{ __('Back to Teachers') }}"
                    aria-label="{{ __('Back to Teachers') }}"
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl transition-premium hover:opacity-85"
                    style="background: var(--surface-secondary); border: 1px solid var(--border-primary); color: var(--text-secondary);">
                    <i data-lucide="{{ $isRtl ? 'arrow-right' : 'arrow-left' }}" class="w-5 h-5"></i>
                </a>
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl font-black text-lg"
                    style="background: var(--brand-soft); color: var(--brand-primary);">
                    {{ mb_strtoupper(mb_substr($teacher->name, 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="app-title text-2xl sm:text-3xl font-bold tracking-tight truncate">{{ $teacher->name }}</h1>
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-bold"
                            style="background: {{ $statusStyle['bg'] }}; color: {{ $statusStyle['color'] }};">
                            {{ __(ucfirst($teacher->status)) }}
                        </span>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 mt-1 text-xs app-muted font-medium">
                        <span dir="ltr">{{ $teacher->email }}</span>
                        @if($teacher->phone)
                            <span dir="ltr">{{ $teacher->phone }}</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if($phoneDigits)
                    <a href="https://wa.me/{{ $phoneDigits }}" target="_blank" rel="noopener noreferrer"
                        class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold transition-premium hover:opacity-90"
                        style="background: var(--success-soft); border: 1px solid color-mix(in srgb, #10b981 22%, transparent); color: #059669;">
                        <i data-lucide="message-circle" class="w-4 h-4"></i>
                        <span>{{ __('WhatsApp') }}</span>
                    </a>
                @endif
                <form method="POST" action="{{ route('admin.teachers.toggleStatus', $teacher) }}" class="inline"
                    data-confirm="{{ $teacher->status === 'active' ? __('Are you sure you want to suspend this teacher?') : __('Are you sure you want to activate this teacher?') }}">
                    @csrf @method('PATCH')
                    <button type="submit"
                        class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold transition-premium hover:opacity-90 cursor-pointer"
                        style="background: {{ $teacher->status === 'active' ? 'var(--warning-soft)' : 'var(--success-soft)' }}; color: {{ $teacher->status === 'active' ? '#b45309' : '#059669' }};">
                        <i data-lucide="{{ $teacher->status === 'active' ? 'pause-circle' : 'play-circle' }}" class="w-4 h-4"></i>
                        <span>{{ $teacher->status === 'active' ? __('Suspend') : __('Activate') }}</span>
                    </button>
                </form>
                <a href="{{ route('admin.teachers.edit', $teacher) }}"
                    class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold text-white shadow-md transition-premium hover:opacity-95"
                    style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%);">
                    <i data-lucide="edit-2" class="w-4 h-4"></i>
                    <span>{{ __('Edit') }}</span>
                </a>
            </div>
        </div>

        <!-- KPI Row -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="premium-card p-5 space-y-2">
                <p class="app-soft text-[11px] font-bold uppercase tracking-wider">{{ __('Subjects Count') }}</p>
                <p class="text-2xl font-black" style="color: var(--brand-primary);">{{ number_format($stats['subjects_count']) }}</p>
                <p class="app-muted text-xs font-medium">{{ __('Total subjects taught by this instructor') }}</p>
            </div>

            <a href="{{ route('admin.platform.students', ['teacher_id' => $teacher->id]) }}"
                class="premium-card p-5 space-y-2 block no-underline transition-premium hover:opacity-95">
                <div class="flex items-center justify-between gap-2">
                    <p class="app-soft text-[11px] font-bold uppercase tracking-wider">{{ __('Students Usage') }}</p>
                    <span class="app-muted text-[11px] font-bold" dir="ltr">
                        {{ number_format($stats['students_count']) }}@if($stats['student_limit'] > 0) / {{ number_format($stats['student_limit']) }}@endif
                    </span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <p class="app-title text-2xl font-black">{{ number_format($stats['students_count']) }}</p>
                    @if($stats['student_limit'] > 0 && $studentUsagePct >= 100)
                        <span class="rounded-full px-2 py-0.5 text-[10px] font-bold" style="background: var(--danger-soft); color: #e11d48;">{{ __('Limit Reached') }}</span>
                    @elseif($stats['student_limit'] > 0 && $studentUsagePct >= 80)
                        <span class="rounded-full px-2 py-0.5 text-[10px] font-bold" style="background: var(--warning-soft); color: #b45309;">{{ __('Near Limit') }}</span>
                    @endif
                </div>
                @if($stats['student_limit'] > 0)
                    <div class="h-1.5 w-full rounded-full overflow-hidden" style="background: var(--surface-muted);">
                        <div class="h-full rounded-full {{ $studentUsagePct >= 100 ? 'bg-rose-500' : ($studentUsagePct >= 80 ? 'bg-amber-500' : 'bg-indigo-500') }}" style="width: {{ $studentUsagePct }}%"></div>
                    </div>
                @endif
            </a>

            <div class="premium-card p-5 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <p class="app-soft text-[11px] font-bold uppercase tracking-wider">{{ __('Storage Usage') }}</p>
                    <span class="app-muted text-[11px] font-bold" dir="ltr">
                        {{ number_format($stats['storage_used_mb'], 1) }}@if($stats['storage_limit_mb'] > 0) / {{ number_format($stats['storage_limit_mb']) }}@endif MB
                    </span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <p class="app-title text-2xl font-black" dir="ltr">{{ number_format($stats['storage_used_mb'], 1) }} <span class="text-xs font-bold app-muted">MB</span></p>
                    @if($stats['storage_limit_mb'] > 0 && $storageUsagePct >= 100)
                        <span class="rounded-full px-2 py-0.5 text-[10px] font-bold" style="background: var(--danger-soft); color: #e11d48;">{{ __('Limit Reached') }}</span>
                    @elseif($stats['storage_limit_mb'] > 0 && $storageUsagePct >= 80)
                        <span class="rounded-full px-2 py-0.5 text-[10px] font-bold" style="background: var(--warning-soft); color: #b45309;">{{ __('Near Limit') }}</span>
                    @endif
                </div>
                @if($stats['storage_limit_mb'] > 0)
                    <div class="h-1.5 w-full rounded-full overflow-hidden" style="background: var(--surface-muted);">
                        <div class="h-full rounded-full {{ $storageUsagePct >= 100 ? 'bg-rose-500' : ($storageUsagePct >= 80 ? 'bg-amber-500' : 'bg-emerald-500') }}" style="width: {{ $storageUsagePct }}%"></div>
                    </div>
                @endif
                @if(($stats['storage_unknown_count'] ?? 0) > 0)
                    <p class="app-soft text-[10px] font-semibold">
                        {{ __(':count legacy file(s) not measured yet', ['count' => $stats['storage_unknown_count']]) }}
                    </p>
                @endif
            </div>

            <div class="premium-card p-5 space-y-2">
                <p class="app-soft text-[11px] font-bold uppercase tracking-wider">{{ __('Teacher Revenue (Students)') }}</p>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-2xl font-black text-emerald-600 dark:text-emerald-400" dir="ltr">{{ number_format($stats['total_revenue']) }}</span>
                    <span class="app-muted text-xs font-bold">{{ __('EGP') }}</span>
                </div>
                <p class="app-muted text-xs font-medium">
                    {{ __('This Month') }}: <span class="app-title font-bold" dir="ltr">{{ number_format($stats['month_revenue'] ?? 0) }} {{ __('EGP') }}</span>
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-[1.35fr_0.65fr] gap-6">
            <!-- Teacher Subjects -->
            <div class="space-y-4">
                <div class="premium-card overflow-hidden">
                    <div class="px-6 py-4 flex items-center justify-between gap-3" style="border-bottom: 1px solid var(--border-primary);">
                        <div>
                            <h2 class="app-title text-lg font-bold">{{ __('Educational Subjects') }}</h2>
                            <p class="app-muted text-xs mt-0.5">{{ __('Subjects, content counts, and revenue for this instructor.') }}</p>
                        </div>
                        <a href="{{ route('admin.platform.students', ['teacher_id' => $teacher->id]) }}"
                            class="inline-flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-bold transition-premium hover:opacity-85 shrink-0"
                            style="background: var(--brand-soft); color: var(--brand-primary);">
                            <i data-lucide="users" class="w-3.5 h-3.5"></i>
                            <span>{{ __('View Students') }}</span>
                        </a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[680px]">
                            <thead>
                                <tr>
                                    <th class="px-6 py-3.5 text-start text-[11px] font-bold uppercase tracking-wider">{{ __('Subject') }}</th>
                                    <th class="px-4 py-3.5 text-center text-[11px] font-bold uppercase tracking-wider">{{ __('Students') }}</th>
                                    <th class="px-4 py-3.5 text-center text-[11px] font-bold uppercase tracking-wider">{{ __('Quizzes') }}</th>
                                    <th class="px-4 py-3.5 text-center text-[11px] font-bold uppercase tracking-wider">{{ __('Materials') }}</th>
                                    <th class="px-4 py-3.5 text-center text-[11px] font-bold uppercase tracking-wider">{{ __('Playlists') }}</th>
                                    <th class="px-6 py-3.5 text-end text-[11px] font-bold uppercase tracking-wider">{{ __('Revenue') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y" style="border-color: var(--border-primary);">
                                @forelse($subjects as $subject)
                                    <tr class="transition-premium hover:bg-[var(--brand-soft)]" style="border-color: var(--border-primary);">
                                        <td class="px-6 py-4">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="app-title text-sm font-bold">{{ $subject->name }}</span>
                                                @if(($subject->students_count ?? 0) === 0)
                                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold" style="background: var(--warning-soft); color: #b45309;">
                                                        {{ __('No students') }}
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="app-soft text-[11px] font-medium mt-0.5">
                                                #{{ $subject->id }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-4 text-center">
                                            <span class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1 text-xs font-bold text-emerald-600 dark:text-emerald-400"
                                                style="background: var(--success-soft);">
                                                {{ number_format($subject->students_count ?? 0) }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-4 text-center">
                                            <a href="{{ route('admin.platform.quizzes', ['teacher_id' => $teacher->id]) }}"
                                                class="app-title text-sm font-bold hover:text-[var(--brand-primary)] transition-colors">
                                                {{ number_format($subject->quizzes_count ?? 0) }}
                                            </a>
                                            @if(($subject->inactive_quizzes_count ?? 0) > 0)
                                                <p class="text-[10px] font-semibold mt-0.5" style="color: #b45309;">
                                                    {{ __(':count inactive', ['count' => $subject->inactive_quizzes_count]) }}
                                                </p>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 text-center">
                                            <a href="{{ route('admin.platform.materials', ['teacher_id' => $teacher->id]) }}"
                                                class="app-title text-sm font-bold hover:text-[var(--brand-primary)] transition-colors">
                                                {{ number_format($subject->materials_count ?? 0) }}
                                            </a>
                                            @if(($subject->inactive_materials_count ?? 0) > 0)
                                                <p class="text-[10px] font-semibold mt-0.5" style="color: #b45309;">
                                                    {{ __(':count inactive', ['count' => $subject->inactive_materials_count]) }}
                                                </p>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 text-center app-title text-sm font-bold">{{ number_format($subject->playlists_count ?? 0) }}</td>
                                        <td class="px-6 py-4 text-end whitespace-nowrap">
                                            <span class="text-sm font-black text-emerald-600 dark:text-emerald-400" dir="ltr">
                                                {{ number_format($subject->total_revenue ?? 0) }}
                                            </span>
                                            <span class="app-muted text-[10px] font-bold">{{ __('EGP') }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-6 py-12 text-center app-muted text-sm font-semibold">
                                            {{ __('No subjects created by this instructor yet.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if($subjects->hasPages())
                    <div class="premium-card px-6 py-4">
                        {{ $subjects->links() }}
                    </div>
                @endif
            </div>

            <!-- Plan & Subscriptions Sidebar -->
            <div class="space-y-6">
                <div class="premium-card p-6 space-y-4">
                    <h3 class="app-title text-lg font-bold">{{ __('Subscription Summary') }}</h3>
                    <div class="space-y-3">
                        <div class="p-3.5 rounded-xl" style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
                            <p class="app-soft text-[10px] font-bold uppercase tracking-wider">{{ __('Current Plan') }}</p>
                            <p class="app-title text-sm font-bold mt-0.5">{{ $teacher->plan?->name ?? __('No plan') }}</p>
                        </div>
                        <div class="p-3.5 rounded-xl" style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
                            <div class="flex items-center justify-between gap-2">
                                <p class="app-soft text-[10px] font-bold uppercase tracking-wider">{{ __('Last Paid Subscription Expiry') }}</p>
                                @if($stats['active_expiry'])
                                    @if($stats['is_subscription_expired'])
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold" style="background: var(--danger-soft); color: #e11d48;">
                                            {{ __('Expired') }}
                                        </span>
                                    @elseif($stats['is_expiring_soon'])
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold" style="background: var(--warning-soft); color: #b45309;">
                                            {{ __('Expiring Soon') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold" style="background: var(--success-soft); color: #059669;">
                                            {{ __('Active') }}
                                        </span>
                                    @endif
                                @endif
                            </div>
                            <p class="text-sm font-bold mt-1 {{ ($stats['is_subscription_expired'] ?? false) ? 'text-rose-600 dark:text-rose-400' : (($stats['is_expiring_soon'] ?? false) ? 'text-amber-600 dark:text-amber-400' : 'app-title') }}" dir="ltr">
                                {{ $stats['active_expiry'] ? $stats['active_expiry']->translatedFormat('j M Y') : '—' }}
                            </p>
                        </div>
                        <div class="p-3.5 rounded-xl" style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
                            <p class="app-soft text-[10px] font-bold uppercase tracking-wider">{{ __('Paid to Platform (Total)') }}</p>
                            <p class="text-sm font-black mt-0.5" style="color: var(--brand-primary);" dir="ltr">
                                {{ number_format($stats['platform_paid_total'] ?? 0) }} {{ __('EGP') }}
                            </p>
                        </div>
                        <div class="p-3.5 rounded-xl" style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
                            <p class="app-soft text-[10px] font-bold uppercase tracking-wider">{{ __('Registration Date') }}</p>
                            <p class="app-title text-sm font-bold mt-0.5">{{ $teacher->created_at->translatedFormat('j M Y') }}</p>
                        </div>
                    </div>
                </div>

                <div class="premium-card overflow-hidden">
                    <div class="px-6 py-4" style="border-bottom: 1px solid var(--border-primary);">
                        <h3 class="app-title text-lg font-bold">{{ __('Recent Subscriptions') }}</h3>
                    </div>
                    <div class="divide-y" style="border-color: var(--border-primary);">
                        @forelse($subscriptions as $subscription)
                            @php $meta = $subStatusMeta((string) $subscription->status); @endphp
                            <div class="px-6 py-3.5 flex items-center justify-between gap-3" style="border-color: var(--border-primary);">
                                <div class="min-w-0">
                                    <p class="app-title text-xs font-bold truncate">{{ $subscription->plan?->name ?? __('Plan') }}</p>
                                    <p class="app-soft text-[11px] font-medium mt-0.5">
                                        {{ $subscription->created_at->translatedFormat('j M Y') }}
                                    </p>
                                </div>
                                <div class="text-end shrink-0">
                                    <p class="app-title text-xs font-black" dir="ltr">{{ number_format((float) $subscription->amount) }} {{ __('EGP') }}</p>
                                    <span class="mt-1 inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold"
                                        style="background: {{ $meta['bg'] }}; color: {{ $meta['color'] }};">
                                        {{ $meta['label'] }}
                                    </span>
                                </div>
                            </div>
                        @empty
                            <div class="px-6 py-8 text-center app-muted text-xs font-semibold">
                                {{ __('No subscriptions recorded yet.') }}
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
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
