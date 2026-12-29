@extends('layouts.admin')

@section('content')
<div class="space-y-8 animate-in fade-in duration-500">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6">
        <div class="flex items-center gap-4">
            <a href="{{ route('admin.platform.students') }}"
                title="{{ __('Back to Students') }}"
                aria-label="{{ __('Back to Students') }}"
                class="p-3 bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl text-slate-400 hover:text-blue-600 transition shadow-sm">
                <i data-lucide="{{ app()->getLocale() === 'ar' ? 'arrow-right' : 'arrow-left' }}" class="w-5 h-5"></i>
            </a>
            <div>
                <h1 class="text-3xl font-black text-slate-800 dark:text-white tracking-tight tracking-normal-ar">{{ $student->full_name ?: ($student->user?->name ?? __('Unknown Student')) }}</h1>
                <p class="text-slate-500 dark:text-slate-400 font-medium">{{ __('Student Record and Financial/Educational Analytics') }}</p>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <div class="bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm">
            <p class="text-slate-400 text-xs font-bold uppercase mb-2">{{ __('Total Payments') }}</p>
            <div class="flex items-end gap-2">
                <span class="text-3xl font-black text-emerald-600">{{ number_format($stats['total_paid']) }}</span>
                <span class="text-sm text-slate-400 mb-1">{{ __('EGP') }}</span>
            </div>
        </div>
        <div class="bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm">
            <p class="text-slate-400 text-xs font-bold uppercase mb-2">{{ __('Enrolled Subjects') }}</p>
            <div class="flex items-end gap-2">
                <span class="text-3xl font-black text-indigo-600">{{ $stats['subjects_count'] }}</span>
                <span class="text-sm text-slate-400 mb-1">{{ __('Subject') }}</span>
            </div>
        </div>
        <div class="bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm">
            <p class="text-slate-400 text-xs font-bold uppercase mb-2">{{ __('Quizzes Completed') }}</p>
            <div class="flex items-end gap-2">
                <span class="text-3xl font-black text-blue-600">{{ $stats['quizzes_taken'] }}</span>
                <span class="text-sm text-slate-400 mb-1">{{ __('Quiz') }}</span>
            </div>
        </div>
        <div class="bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm">
            <p class="text-slate-400 text-xs font-bold uppercase mb-2">{{ __('Average Score') }}</p>
            <div class="flex items-end gap-2">
                <span class="text-3xl font-black text-amber-500">{{ round($stats['avg_score'], 1) }}%</span>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-[1.2fr_0.8fr] gap-8">
        <!-- Main Content -->
        <div class="space-y-8">
            <!-- Subjects List -->
            <div class="bg-white rounded-[2.5rem] border border-slate-100 shadow-xl overflow-hidden">
                <div class="p-8 border-b border-slate-50 flex items-center justify-between">
                    <h2 class="text-xl font-black text-slate-800">{{ __('Educational Subjects') }}</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-right">
                        <thead class="bg-slate-50 text-slate-500 border-b border-slate-100">
                            <tr>
                                <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider">{{ __('Subject') }}</th>
                                <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider">{{ __('Teacher') }}</th>
                                <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Enrollment Date') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            @foreach($student->subjects as $subject)
                            <tr class="hover:bg-slate-50/50 transition">
                                <td class="px-8 py-5">
                                    <div class="font-bold text-slate-800">{{ $subject->name }}</div>
                                </td>
                                <td class="px-8 py-5">
                                    <div class="text-sm font-medium text-blue-600">{{ $subject->user?->name ?? __('N/A') }}</div>
                                </td>
                                <td class="px-8 py-5 text-center text-xs text-slate-400 font-bold">
                                    {{ $subject->pivot->created_at?->format('Y-m-d') ?: '-' }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Recent Quiz Attempts -->
            <div class="bg-white rounded-[2.5rem] border border-slate-100 shadow-xl overflow-hidden">
                <div class="p-8 border-b border-slate-50">
                    <h2 class="text-xl font-black text-slate-800">{{ __('Recent Quiz Attempts') }}</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-right">
                        <thead class="bg-slate-50 text-slate-500 border-b border-slate-100">
                            <tr>
                                <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider">{{ __('Quiz') }}</th>
                                <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Score') }}</th>
                                <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Date') }}</th>
                                <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            @foreach($recentAttempts as $attempt)
                            <tr class="hover:bg-slate-50/50 transition">
                                <td class="px-8 py-5">
                                    <div class="font-bold text-slate-800">{{ $attempt->quiz?->title ?? __('Deleted Quiz') }}</div>
                                </td>
                                <td class="px-8 py-5 text-center">
                                    <span class="text-lg font-black {{ $attempt->score >= 50 ? 'text-emerald-600' : 'text-rose-600' }}">
                                        {{ round($attempt->score, 1) }}%
                                    </span>
                                </td>
                                <td class="px-8 py-5 text-center text-xs text-slate-400 font-bold">
                                    {{ $attempt->created_at->format('Y-m-d H:i') }}
                                </td>
                                <td class="px-8 py-5 text-center">
                                    <a href="{{ route('admin.platform.quizzes.attempts.show', [$attempt->quiz_id, $attempt]) }}" 
                                       class="p-2 bg-blue-50 text-blue-600 rounded-xl hover:bg-blue-100 transition inline-block">
                                        <i data-lucide="eye" class="w-4 h-4"></i>
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Sidebar / Financial Info -->
        <div class="space-y-8">
            <div class="bg-white p-8 rounded-[2.5rem] border border-slate-100 shadow-xl">
                <h3 class="text-lg font-black text-slate-800 mb-6">{{ __('Financial Distribution of Payments') }}</h3>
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
                        @php $amount = $paymentSummary->get($key, 0); @endphp
                        <div class="space-y-2">
                            <div class="flex justify-between text-sm font-bold">
                                <span class="text-slate-500">{{ $type['label'] }}</span>
                                <span class="text-slate-900">{{ number_format($amount) }} {{ __('EGP') }}</span>
                            </div>
                            <div class="h-2 w-full bg-slate-100 rounded-full overflow-hidden">
                                <div class="{{ $type['color'] }} h-full" style="width: {{ $stats['total_paid'] > 0 ? ($amount / $stats['total_paid']) * 100 : 0 }}%"></div>
                            </div>
                        </div>
                    @endforeach

                    <div class="pt-4 border-t border-slate-50 space-y-2">
                        <div class="flex justify-between text-sm font-bold">
                            <span class="text-slate-500">{{ __('Courses / Playlists') }}</span>
                            <span class="text-slate-900">{{ number_format($playlistTotal) }} {{ __('EGP') }}</span>
                        </div>
                        <div class="h-2 w-full bg-slate-100 rounded-full overflow-hidden">
                            <div class="bg-indigo-500 h-full" style="width: {{ $stats['total_paid'] > 0 ? ($playlistTotal / $stats['total_paid']) * 100 : 0 }}%"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-slate-900 p-8 rounded-[2.5rem] text-white shadow-2xl shadow-indigo-500/10 dark:shadow-none">
                <h3 class="text-lg font-black mb-4">{{ __('Account Information') }}</h3>
                <div class="space-y-4 opacity-90">
                    <div>
                        <p class="text-[10px] font-black uppercase text-indigo-300">{{ __('Phone Number') }}</p>
                        <p class="text-lg font-bold">{{ $student->phone }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black uppercase text-indigo-300">{{ __('Added By') }}</p>
                        <p class="font-bold" dir="ltr">{{ $student->user?->email ?? __('N/A') }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black uppercase text-indigo-300">{{ __('Registration Date') }}</p>
                        <p class="font-bold">{{ $student->created_at->translatedFormat('j M Y') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
