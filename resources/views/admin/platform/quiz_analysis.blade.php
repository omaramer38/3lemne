@extends('layouts.admin')

@section('content')
<div class="space-y-8">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6">
        <div class="flex items-center gap-4">
            <a href="{{ route('admin.platform.quizzes') }}" class="p-3 bg-white border border-slate-100 rounded-2xl text-slate-400 hover:text-blue-600 transition shadow-sm">
                <i data-lucide="arrow-right" class="w-5 h-5"></i>
            </a>
            <div>
                <h1 class="text-3xl font-black text-slate-800 tracking-tight">{{ $quiz->title }} - {{ __('Question Analysis') }}</h1>
                <p class="text-slate-500 font-medium">{{ __('By Teacher:') }} <span class="text-blue-600">{{ $quiz->subject?->user?->name ?? $quiz->user?->name ?? 'N/A' }}</span> | {{ __('Subject:') }} {{ $quiz->subject?->name ?? '—' }}</p>
            </div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="flex justify-center">
        <nav class="flex gap-1 bg-white p-1.5 rounded-[1.5rem] border border-slate-100 shadow-sm">
            <a href="{{ route('admin.platform.quizzes.show', $quiz) }}" 
               class="px-6 py-2.5 rounded-xl text-sm font-bold transition {{ Route::is('admin.platform.quizzes.show') ? 'bg-indigo-600 text-white shadow-lg' : 'text-slate-400 hover:text-slate-600' }}">
                {{ __('Student Results') }}
            </a>
            <a href="{{ route('admin.platform.quizzes.analysis', $quiz) }}" 
               class="px-6 py-2.5 rounded-xl text-sm font-bold transition {{ Route::is('admin.platform.quizzes.analysis') ? 'bg-indigo-600 text-white shadow-lg' : 'text-slate-400 hover:text-slate-600' }}">
                {{ __('Question Analysis') }}
            </a>
        </nav>
    </div>

    <!-- Summary Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="premium-card p-5">
            <p class="app-soft text-[11px] font-bold mb-1.5">{{ __('Total Participants') }}</p>
            <div class="flex items-baseline gap-1.5">
                <span class="app-title text-2xl font-black">{{ number_format($totalParticipants) }}</span>
                <span class="app-soft text-xs font-bold">{{ __('Attempt') }}</span>
            </div>
        </div>
        <div class="premium-card p-5">
            <p class="app-soft text-[11px] font-bold mb-1.5">{{ __('Questions Count') }}</p>
            <div class="flex items-baseline gap-1.5">
                <span class="text-2xl font-black text-indigo-600 dark:text-indigo-400">{{ number_format($quiz->questions->count()) }}</span>
                <span class="app-soft text-xs font-bold">{{ __('Questions') }}</span>
            </div>
        </div>
        <div class="premium-card p-5">
            <p class="app-soft text-[11px] font-bold mb-1.5">{{ __('Total Score') }}</p>
            <div class="flex items-baseline gap-1.5">
                <span class="text-2xl font-black text-emerald-600 dark:text-emerald-400">{{ $quiz->total_score > 0 ? rtrim(rtrim(number_format((float) $quiz->total_score, 2, '.', ''), '0'), '.') : '—' }}</span>
                <span class="app-soft text-xs font-bold">{{ __('Points') }}</span>
            </div>
        </div>
    </div>

    <!-- Questions Analysis -->
    <div class="space-y-6">
        @foreach($questionsData as $index => $q)
            <div class="bg-white rounded-[2.5rem] border border-slate-100 shadow-sm overflow-hidden">
                <div class="p-8">
                    <div class="flex flex-col lg:flex-row gap-8">
                        <!-- Question Info -->
                        <div class="flex-1 space-y-6">
                            <div class="flex items-start gap-4">
                                <span class="flex-shrink-0 w-10 h-10 bg-slate-900 text-white rounded-xl flex items-center justify-center font-black text-lg">
                                    {{ $index + 1 }}
                                </span>
                                <div class="space-y-4">
                                    <h3 class="text-xl font-bold text-slate-800 leading-relaxed">
                                        {{ $q->text }}
                                    </h3>
                                    @if($q->image_path)
                                        <div class="rounded-2xl overflow-hidden border border-slate-100 max-w-md">
                                            <img src="{{ url('img/' . $q->image_path) }}" alt="Question Image" class="w-full h-auto">
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Options Breakdown -->
                            <div class="grid gap-3">
                                @foreach($q->options_stats as $opt)
                                    @php
                                        $percent = $q->total_responses > 0 ? ($opt->count / $q->total_responses) * 100 : 0;
                                        $isCorrect = $opt->is_correct;
                                    @endphp
                                    <div class="relative group">
                                        <div class="flex items-center justify-between p-4 rounded-2xl border transition-all duration-300 {{ $isCorrect ? 'bg-emerald-50 border-emerald-100' : 'bg-slate-50 border-slate-100' }}">
                                            <div class="flex items-center gap-3 z-10">
                                                @if($isCorrect)
                                                    <div class="w-6 h-6 rounded-full bg-emerald-500 text-white flex items-center justify-center">
                                                        <i data-lucide="check" class="w-4 h-4"></i>
                                                    </div>
                                                @else
                                                    <div class="w-6 h-6 rounded-full bg-slate-200 text-slate-500 flex items-center justify-center">
                                                        <div class="w-2 h-2 rounded-full bg-current"></div>
                                                    </div>
                                                @endif
                                                <span class="font-bold {{ $isCorrect ? 'text-emerald-700' : 'text-slate-600' }}">
                                                    {{ $opt->text }}
                                                </span>
                                            </div>
                                            <div class="flex items-center gap-4 z-10">
                                                <span class="text-sm font-black {{ $isCorrect ? 'text-emerald-600' : 'text-slate-400' }}">
                                                    {{ $opt->count }} {{ __('Response') }}
                                                </span>
                                                <span class="text-xs font-bold px-2 py-1 rounded-lg {{ $isCorrect ? 'bg-emerald-200/50 text-emerald-700' : 'bg-slate-200/50 text-slate-500' }}">
                                                    {{ round($percent, 1) }}%
                                                </span>
                                            </div>

                                            <!-- Progress Bar Background -->
                                            <div class="absolute inset-0 bg-current opacity-[0.03] rounded-2xl transition-all duration-500 group-hover:opacity-[0.05]" style="width: {{ $percent }}%; color: {{ $isCorrect ? 'var(--brand-primary)' : 'var(--text-muted)' }}"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Statistics Column -->
                        <div class="lg:w-72 space-y-4">
                            <div class="p-6 rounded-3xl bg-slate-50 border border-slate-100 space-y-4">
                                <h4 class="text-xs font-black text-slate-400 uppercase tracking-widest text-center">{{ __('Question Performance') }}</h4>
                                
                                <div class="space-y-3">
                                    <div class="flex items-center justify-between p-3 bg-white rounded-2xl border border-slate-100">
                                        <span class="text-xs font-bold text-slate-500">{{ __('Correct') }}</span>
                                        <span class="text-lg font-black text-emerald-600">{{ $q->correct_count }}</span>
                                    </div>
                                    @if(($q->partial_count ?? 0) > 0)
                                        <div class="flex items-center justify-between p-3 bg-white rounded-2xl border border-slate-100">
                                            <span class="text-xs font-bold text-slate-500">{{ __('Partial Credit') }}</span>
                                            <span class="text-lg font-black text-amber-500">{{ $q->partial_count }}</span>
                                        </div>
                                    @endif
                                    <div class="flex items-center justify-between p-3 bg-white rounded-2xl border border-slate-100">
                                        <span class="text-xs font-bold text-slate-500">{{ __('Incorrect') }}</span>
                                        <span class="text-lg font-black text-rose-600">{{ $q->incorrect_count }}</span>
                                    </div>
                                    @if(($q->pending_count ?? 0) > 0)
                                        <div class="flex items-center justify-between p-3 bg-white rounded-2xl border border-slate-100">
                                            <span class="text-xs font-bold text-slate-500">{{ __('Pending Grading') }}</span>
                                            <span class="text-lg font-black text-indigo-600">{{ $q->pending_count }}</span>
                                        </div>
                                    @endif
                                </div>

                                @php
                                    $gradedCount = max($q->total_responses - ($q->pending_count ?? 0), 0);
                                    $successRate = $gradedCount > 0 ? ($q->correct_count / $gradedCount) * 100 : null;
                                    $rateColor = $successRate === null
                                        ? 'text-slate-400'
                                        : ($successRate >= 70 ? 'text-emerald-600' : ($successRate >= 40 ? 'text-amber-500' : 'text-rose-600'));
                                @endphp
                                
                                <div class="pt-2 text-center">
                                    <p class="text-[10px] font-black text-slate-400 uppercase mb-1">{{ __('Success Rate') }}</p>
                                    <p class="text-3xl font-black {{ $rateColor }}">{{ $successRate !== null ? round($successRate, 1) . '%' : '—' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
