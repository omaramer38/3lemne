@extends('layouts.admin')

@section('content')
    @php
        $isRtl = app()->getLocale() === 'ar';
        $studentName = $student->full_name ?: ($student->user?->name ?? __('Unknown Student'));

        $formatSubjectUnit = function (int $count) use ($isRtl): string {
            if (! $isRtl) {
                return $count === 1 ? '1 ' . __('Subject') : $count . ' ' . __('Subjects');
            }

            return match (true) {
                $count === 0 => '0 مادة',
                $count === 1 => 'مادة واحدة',
                $count === 2 => 'مادتان',
                $count <= 10 => "{$count} مواد",
                default => "{$count} مادة",
            };
        };

        $formatQuizUnit = function (int $count) use ($isRtl): string {
            if (! $isRtl) {
                return $count === 1 ? '1 ' . __('Quiz') : $count . ' ' . __('Quizzes');
            }

            return match (true) {
                $count === 0 => '0 كويز',
                $count === 1 => 'كويز واحد',
                $count === 2 => 'كويزان',
                $count <= 10 => "{$count} كويزات",
                default => "{$count} كويز",
            };
        };

        $statusMeta = function (string $status, bool $isCompleted): array {
            if ($status === 'submitted' || ($isCompleted && $status === 'started')) {
                return ['label' => __('Completed'), 'bg' => 'var(--success-soft)', 'color' => '#059669'];
            }

            return match ($status) {
                'timed_out' => ['label' => __('Timed Out'), 'bg' => 'var(--warning-soft)', 'color' => '#b45309'],
                'processing' => ['label' => __('Grading'), 'bg' => 'var(--brand-soft)', 'color' => 'var(--brand-primary)'],
                'absent' => ['label' => __('Absent'), 'bg' => 'var(--danger-soft)', 'color' => '#e11d48'],
                default => ['label' => __('In Progress'), 'bg' => 'var(--surface-muted)', 'color' => 'var(--text-muted)'],
            };
        };
    @endphp

    <div class="space-y-6 animate-in fade-in duration-500">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <a href="{{ route('admin.platform.students') }}"
                    title="{{ __('Back to Students') }}"
                    aria-label="{{ __('Back to Students') }}"
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl transition-premium hover:opacity-85"
                    style="background: var(--surface-secondary); border: 1px solid var(--border-primary); color: var(--text-secondary);">
                    <i data-lucide="{{ $isRtl ? 'arrow-right' : 'arrow-left' }}" class="w-5 h-5"></i>
                </a>
                <div>
                    <h1 class="app-title text-2xl sm:text-3xl font-bold tracking-tight">{{ $studentName }}</h1>
                    <p class="app-muted text-sm mt-0.5">{{ __('Student Record and Financial/Educational Analytics') }}</p>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="premium-card p-5">
                <p class="app-soft text-[11px] font-bold uppercase tracking-wider mb-2">{{ __('Total Payments') }}</p>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-2xl sm:text-3xl font-black text-emerald-600 dark:text-emerald-400">{{ number_format($stats['total_paid']) }}</span>
                    <span class="app-muted text-xs font-bold">{{ __('EGP') }}</span>
                </div>
            </div>
            <div class="premium-card p-5">
                <p class="app-soft text-[11px] font-bold uppercase tracking-wider mb-2">{{ __('Enrolled Subjects') }}</p>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-2xl sm:text-3xl font-black" style="color: var(--brand-primary);">{{ $formatSubjectUnit($stats['subjects_count']) }}</span>
                </div>
            </div>
            <div class="premium-card p-5">
                <p class="app-soft text-[11px] font-bold uppercase tracking-wider mb-2">{{ __('Quizzes Completed') }}</p>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-2xl sm:text-3xl font-black text-blue-600 dark:text-blue-400">{{ $formatQuizUnit($stats['quizzes_taken']) }}</span>
                </div>
            </div>
            <div class="premium-card p-5">
                <p class="app-soft text-[11px] font-bold uppercase tracking-wider mb-2">{{ __('Average Score') }}</p>
                <div class="flex items-baseline gap-1.5">
                    @if($stats['avg_score'] !== null)
                        <span class="text-2xl sm:text-3xl font-black {{ $stats['avg_score'] >= 50 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                            {{ round($stats['avg_score'], 1) }}%
                        </span>
                    @else
                        <span class="app-soft text-2xl sm:text-3xl font-black">—</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-[1.25fr_0.75fr] gap-6">
            <!-- Main Content -->
            <div class="space-y-6">
                <!-- Subjects List -->
                <div class="premium-card overflow-hidden">
                    <div class="px-6 py-4 flex items-center justify-between" style="border-bottom: 1px solid var(--border-primary);">
                        <h2 class="app-title text-lg font-bold">{{ __('Educational Subjects') }}</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr>
                                    <th class="px-6 py-3.5 text-start text-[11px] font-bold uppercase tracking-wider">{{ __('Subject') }}</th>
                                    <th class="px-6 py-3.5 text-start text-[11px] font-bold uppercase tracking-wider">{{ __('Teacher') }}</th>
                                    <th class="px-6 py-3.5 text-center text-[11px] font-bold uppercase tracking-wider">{{ __('Enrollment Date') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y" style="border-color: var(--border-primary);">
                                @forelse($student->subjects as $subject)
                                    <tr class="transition-premium hover:bg-[var(--brand-soft)]" style="border-color: var(--border-primary);">
                                        <td class="px-6 py-4">
                                            <div class="app-title text-sm font-bold">{{ $subject->name }}</div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="app-muted text-sm font-semibold">{{ $subject->user?->name ?? __('N/A') }}</div>
                                        </td>
                                        <td class="px-6 py-4 text-center text-xs app-soft font-semibold">
                                            {{ $subject->pivot->created_at?->translatedFormat('j M Y') ?? '—' }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="px-6 py-10 text-center app-muted text-sm font-semibold">
                                            {{ __('No subjects enrolled yet.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Recent Quiz Attempts -->
                <div class="premium-card overflow-hidden">
                    <div class="px-6 py-4 flex items-center justify-between" style="border-bottom: 1px solid var(--border-primary);">
                        <h2 class="app-title text-lg font-bold">{{ __('Recent Quiz Attempts') }}</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr>
                                    <th class="px-6 py-3.5 text-start text-[11px] font-bold uppercase tracking-wider">{{ __('Quiz') }}</th>
                                    <th class="px-6 py-3.5 text-center text-[11px] font-bold uppercase tracking-wider">{{ __('Status') }}</th>
                                    <th class="px-6 py-3.5 text-center text-[11px] font-bold uppercase tracking-wider">{{ __('Score') }}</th>
                                    <th class="px-6 py-3.5 text-center text-[11px] font-bold uppercase tracking-wider">{{ __('Date') }}</th>
                                    <th class="px-6 py-3.5 text-center text-[11px] font-bold uppercase tracking-wider">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y" style="border-color: var(--border-primary);">
                                @forelse($recentAttempts as $attempt)
                                    @php
                                        $pct = $attempt->score_percentage;
                                        $meta = $statusMeta((string) $attempt->status, (bool) $attempt->is_completed);
                                        $totalScore = (float) ($attempt->quiz?->total_score ?? 0);
                                    @endphp
                                    <tr class="transition-premium hover:bg-[var(--brand-soft)]" style="border-color: var(--border-primary);">
                                        <td class="px-6 py-4">
                                            <div class="app-title text-sm font-bold">{{ $attempt->quiz?->title ?? __('Deleted Quiz') }}</div>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <span class="inline-flex items-center rounded-xl px-2.5 py-1 text-[11px] font-bold"
                                                style="background: {{ $meta['bg'] }}; color: {{ $meta['color'] }};">
                                                {{ $meta['label'] }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            @if($pct !== null)
                                                <div class="text-sm font-black {{ $pct >= 50 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                                    {{ round($pct, 1) }}%
                                                </div>
                                                @if($totalScore > 0)
                                                    <div class="app-soft text-[10px] font-semibold mt-0.5" dir="ltr">
                                                        {{ rtrim(rtrim(number_format((float) $attempt->score, 2), '0'), '.') }} / {{ rtrim(rtrim(number_format($totalScore, 2), '0'), '.') }}
                                                    </div>
                                                @endif
                                            @else
                                                <span class="app-soft text-sm font-bold">—</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-center text-xs app-soft font-semibold">
                                            {{ $attempt->created_at->translatedFormat('j M Y') }}
                                            <div class="text-[10px] mt-0.5">{{ $attempt->created_at->translatedFormat('h:i A') }}</div>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            @if($attempt->quiz)
                                                <a href="{{ route('admin.platform.quizzes.attempts.show', [$attempt->quiz_id, $attempt]) }}"
                                                   title="{{ __('View attempt details') }}"
                                                   aria-label="{{ __('View attempt details') }}"
                                                   class="inline-flex h-9 w-9 items-center justify-center rounded-xl transition-premium hover:opacity-85"
                                                   style="background: var(--brand-soft); color: var(--brand-primary);">
                                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                                </a>
                                            @else
                                                <span class="app-soft text-xs font-semibold">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-6 py-10 text-center app-muted text-sm font-semibold">
                                            {{ __('No quiz attempts yet.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Sidebar / Account & Financial Info -->
            <div class="space-y-6">
                <div class="premium-card p-6 space-y-4">
                    <h3 class="app-title text-lg font-bold">{{ __('Account Information') }}</h3>
                    <div class="space-y-3">
                        <div class="p-3.5 rounded-xl flex items-center justify-between gap-2"
                            style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
                            <div>
                                <p class="app-soft text-[10px] font-bold uppercase tracking-wider">{{ __('Phone Number') }}</p>
                                <p class="app-title text-sm font-bold mt-0.5" dir="ltr">{{ $student->phone ?: __('N/A') }}</p>
                            </div>
                            @if($student->phone)
                                <button type="button" data-copy="{{ $student->phone }}" onclick="copyDetailValue(this)"
                                    title="{{ __('Copy phone number') }}"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg transition-colors cursor-pointer"
                                    style="background: var(--surface-secondary); border: 1px solid var(--border-primary); color: var(--text-secondary);">
                                    <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                                </button>
                            @endif
                        </div>

                        <div class="p-3.5 rounded-xl"
                            style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
                            <p class="app-soft text-[10px] font-bold uppercase tracking-wider">{{ __('Added By') }}</p>
                            <p class="app-title text-sm font-bold mt-0.5">{{ $student->user?->name ?? __('N/A') }}</p>
                            @if($student->user?->email)
                                <p class="app-muted text-xs font-medium mt-0.5" dir="ltr">{{ $student->user->email }}</p>
                            @endif
                        </div>

                        <div class="p-3.5 rounded-xl"
                            style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
                            <p class="app-soft text-[10px] font-bold uppercase tracking-wider">{{ __('Registration Date') }}</p>
                            <p class="app-title text-sm font-bold mt-0.5">{{ $student->created_at->translatedFormat('j M Y') }}</p>
                        </div>
                    </div>
                </div>

                <div class="premium-card p-6">
                    <h3 class="app-title text-lg font-bold mb-5">{{ __('Financial Distribution of Payments') }}</h3>
                    <div class="space-y-4">
                        @php
                            $types = [
                                'monthly' => ['label' => __('Monthly Subscriptions'), 'color' => 'bg-emerald-500'],
                                'notes' => ['label' => __('Notes and Books'), 'color' => 'bg-blue-500'],
                                'previous_month' => ['label' => __('Debts/Previous Months'), 'color' => 'bg-amber-500'],
                                'other' => ['label' => __('Other'), 'color' => 'bg-slate-500'],
                            ];
                        @endphp

                        @foreach($types as $key => $type)
                            @php $amount = (float) $paymentSummary->get($key, 0); @endphp
                            <div class="space-y-1.5">
                                <div class="flex justify-between text-xs font-bold">
                                    <span class="app-muted">{{ $type['label'] }}</span>
                                    <span class="app-title">{{ number_format($amount) }} {{ __('EGP') }}</span>
                                </div>
                                <div class="h-2 w-full rounded-full overflow-hidden" style="background: var(--surface-muted);">
                                    <div class="{{ $type['color'] }} h-full rounded-full" style="width: {{ $stats['total_paid'] > 0 ? ($amount / $stats['total_paid']) * 100 : 0 }}%"></div>
                                </div>
                            </div>
                        @endforeach

                        <div class="pt-4 space-y-1.5" style="border-top: 1px solid var(--border-primary);">
                            <div class="flex justify-between text-xs font-bold">
                                <span class="app-muted">{{ __('Courses / Playlists') }}</span>
                                <span class="app-title">{{ number_format($playlistTotal) }} {{ __('EGP') }}</span>
                            </div>
                            <div class="h-2 w-full rounded-full overflow-hidden" style="background: var(--surface-muted);">
                                <div class="bg-indigo-500 h-full rounded-full" style="width: {{ $stats['total_paid'] > 0 ? ($playlistTotal / $stats['total_paid']) * 100 : 0 }}%"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function copyDetailValue(button) {
            const value = button.dataset.copy;
            if (!value || !navigator.clipboard) {
                return;
            }
            navigator.clipboard.writeText(value).then(() => {
                button.classList.add('text-emerald-600');
                setTimeout(() => button.classList.remove('text-emerald-600'), 1200);
            }).catch(() => {});
        }
    </script>
@endsection
