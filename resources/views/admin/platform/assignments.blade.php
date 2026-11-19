@extends('layouts.admin')

@section('content')
    <div class="space-y-8 animate-in fade-in duration-500">
        
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <h1 class="text-3xl font-bold text-slate-900 dark:text-white tracking-tight">{{ __('Assignments & Homework Hub') }}</h1>
                <p class="text-sm text-slate-600 dark:text-slate-400 mt-1">{{ __('Global monitoring of homework assignments, AI grading, and student submissions.') }}</p>
            </div>
            <div class="flex gap-3">
                <div class="premium-card px-6 py-3 flex flex-col items-center border-l-4 border-indigo-500 bg-white">
                    <span class="text-[9px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Total Assignments') }}</span>
                    <span class="text-xl font-bold text-slate-900 dark:text-white">{{ $assignments->total() }}</span>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="premium-card p-6 bg-white rounded-2xl border border-slate-200">
            <form action="{{ route('admin.platform.assignments') }}" method="GET" class="flex flex-col md:flex-row items-end gap-4">
                <div class="flex-[2] w-full">
                    <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 block">{{ __('Search Assignments') }}</label>
                    <input type="text" name="search" value="{{ request('search') }}"
                        class="w-full px-4 py-3 bg-slate-50 border-none rounded-xl text-sm font-medium placeholder:text-slate-400 focus:ring-2 focus:ring-indigo-500"
                        placeholder="{{ __('Search title...') }}">
                </div>

                <div class="flex-1 w-full">
                    <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 block">{{ __('Teacher') }}</label>
                    <select name="teacher_id" class="w-full px-4 py-3 bg-slate-50 border-none rounded-xl text-sm font-medium focus:ring-2 focus:ring-indigo-500 text-slate-900">
                        <option value="">{{ __('All Teachers') }}</option>
                        @foreach ($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected(request('teacher_id') == $teacher->id)>{{ $teacher->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="px-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-bold transition">
                        {{ __('Filter') }}
                    </button>
                    <a href="{{ route('admin.platform.assignments') }}" class="px-4 py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-sm font-medium transition">
                        {{ __('Reset') }}
                    </a>
                </div>
            </form>
        </div>

        <!-- Assignments Table -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-right text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 text-xs font-bold uppercase">
                        <tr>
                            <th class="px-6 py-4">{{ __('Assignment Title') }}</th>
                            <th class="px-6 py-4">{{ __('Teacher & Subject') }}</th>
                            <th class="px-6 py-4">{{ __('Start Time') }}</th>
                            <th class="px-6 py-4">{{ __('Due Time') }}</th>
                            <th class="px-6 py-4">{{ __('Max Points') }}</th>
                            <th class="px-6 py-4">{{ __('Submissions (Graded / Total)') }}</th>
                            <th class="px-6 py-4 text-center">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($assignments as $assignment)
                            @php
                                $isOpen = $assignment->isOpen();
                                $isClosed = $assignment->isClosed();
                            @endphp
                            <tr class="hover:bg-slate-50/50 transition">
                                <td class="px-6 py-4 font-bold text-slate-900">
                                    {{ $assignment->title }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-medium text-slate-900">{{ $assignment->teacher->name ?? '—' }}</div>
                                    <div class="text-xs text-slate-400">{{ $assignment->subject->name ?? '—' }}</div>
                                </td>
                                <td class="px-6 py-4 text-xs text-slate-600 font-mono">
                                    {{ $assignment->start_time->format('Y-m-d H:i') }}
                                </td>
                                <td class="px-6 py-4 text-xs font-bold text-red-600 font-mono">
                                    {{ $assignment->due_time->format('Y-m-d H:i') }}
                                </td>
                                <td class="px-6 py-4 font-black text-slate-900">
                                    {{ number_format($assignment->total_points, 1) }}
                                </td>
                                <td class="px-6 py-4 text-xs font-bold text-blue-600">
                                    {{ $assignment->graded_submissions }} / {{ $assignment->total_submissions }}
                                </td>
                                <td class="px-6 py-4 text-center">
                                    @if ($isOpen)
                                        <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            {{ __('Active') }}
                                        </span>
                                    @elseif ($isClosed)
                                        <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-slate-100 text-slate-600">
                                            {{ __('Closed') }}
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-amber-50 text-amber-700 border border-amber-200">
                                            {{ __('Upcoming') }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-slate-400">
                                    {{ __('No assignments found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($assignments->hasPages())
                <div class="p-6 border-t border-slate-100">
                    {{ $assignments->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
