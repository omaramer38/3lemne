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
                <h1 class="text-3xl font-black text-slate-800 tracking-tight">{{ $quiz->title }}</h1>
                <p class="text-slate-500 font-medium">{{ __('By Teacher:') }} <span class="text-blue-600">{{ $quiz->subject->user->name }}</span> | {{ __('Subject:') }} {{ $quiz->subject->name }}</p>
            </div>
        </div>
        
        <div class="flex items-center gap-3">
             <form action="{{ route('admin.platform.quizzes.toggle', $quiz) }}" method="POST">
                @csrf @method('PATCH')
                <button type="submit" class="px-6 py-3 rounded-2xl font-bold shadow-lg transition flex items-center gap-2
                    {{ $quiz->is_active ? 'bg-rose-500 text-white hover:bg-rose-600 shadow-rose-500/20' : 'bg-emerald-500 text-white hover:bg-emerald-600 shadow-emerald-500/20' }}">
                    <i data-lucide="{{ $quiz->is_active ? 'pause' : 'play' }}" class="w-5 h-5"></i>
                    {{ $quiz->is_active ? __('Disable Student Access') : __('Enable Student Access') }}
                </button>
            </form>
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

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm">
            <p class="text-slate-400 text-xs font-bold uppercase mb-2">{{ __('Total Attempts') }}</p>
            <div class="flex items-end gap-2">
                <span class="text-3xl font-black text-slate-800">{{ $stats['total'] }}</span>
                <span class="text-sm text-slate-400 mb-1">{{ __('Student') }}</span>
            </div>
        </div>
        <div class="bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm">
            <p class="text-slate-400 text-xs font-bold uppercase mb-2">{{ __('Completed') }}</p>
            <div class="flex items-end gap-2">
                <span class="text-3xl font-black text-emerald-600">{{ $stats['completed'] }}</span>
                <span class="text-sm text-slate-400 mb-1">{{ __('Student') }}</span>
            </div>
        </div>
        <div class="bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm">
            <p class="text-slate-400 text-xs font-bold uppercase mb-2">{{ __('Average Score') }}</p>
            <div class="flex items-end gap-2">
                <span class="text-3xl font-black text-blue-600">{{ round($stats['avg_score'], 1) }}</span>
                <span class="text-sm text-slate-400 mb-1">/ {{ $quiz->questions->count() }}</span>
            </div>
        </div>
    </div>

    <!-- Attempts Table -->
    <div class="bg-white rounded-[2.5rem] border border-slate-100 shadow-xl overflow-hidden">
        <div class="p-8 border-b border-slate-50 flex items-center justify-between">
            <h2 class="text-xl font-black text-slate-800">{{ __('Student Participation Log') }}</h2>
            <form action="{{ route('admin.platform.quizzes.reset', $quiz) }}" method="POST" onsubmit="return confirm('{{ __('Reset all?') }}')">
                @csrf
                <button type="submit" class="text-amber-600 text-sm font-bold hover:underline">{{ __('Reset all attempts') }}</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-right">
                <thead class="bg-slate-50 dark:bg-slate-800/50 text-slate-500 border-b border-slate-100 dark:border-slate-800">
                    <tr>
                        <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider">{{ __('Student') }}</th>
                        <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider">{{ __('Mobile') }}</th>
                        <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Score') }}</th>
                        <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Status') }}</th>
                        <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Entry Date') }}</th>
                        <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @foreach($attempts as $attempt)
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="px-8 py-5">
                            <div class="font-bold text-slate-800">{{ $attempt->student->full_name }}</div>
                        </td>
                        <td class="px-8 py-5 font-mono text-xs text-slate-500">{{ $attempt->student->phone }}</td>
                        <td class="px-8 py-5 text-center">
                            @if($attempt->is_completed)
                                <span class="text-lg font-black {{ $attempt->score >= ($quiz->questions->count() / 2) ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ $attempt->score }}
                                </span>
                                <span class="text-xs text-slate-400">/ {{ $quiz->questions->count() }}</span>
                            @else
                                <span class="text-slate-300 font-bold italic text-xs">{{ __('Solving...') }}</span>
                            @endif
                        </td>
                        <td class="px-8 py-5 text-center">
                            <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase
                                {{ $attempt->status == 'completed' || $attempt->status == 'submitted' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                {{ $attempt->status }}
                            </span>
                        </td>
                        <td class="px-8 py-5 text-center text-xs text-slate-400 font-bold">
                            {{ $attempt->started_at->format('Y-m-d H:i') }}
                        </td>
                        <td class="px-8 py-5 text-center">
                            @if($attempt->is_completed)
                                <a href="{{ route('admin.platform.quizzes.attempts.show', [$quiz, $attempt]) }}" 
                                   class="p-2 bg-blue-50 text-blue-600 rounded-xl hover:bg-blue-100 transition inline-block" title="{{ __('View Answers') }}">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                </a>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-8 border-t border-slate-50">
            {{ $attempts->links() }}
        </div>
    </div>
</div>
@endsection
