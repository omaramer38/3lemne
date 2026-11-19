@extends('layouts.admin')

@section('content')
    <div class="space-y-8 animate-in fade-in duration-500">
        
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <h1 class="text-3xl font-bold text-slate-900 dark:text-white tracking-tight">{{ __('Educational Playlists') }}</h1>
                <p class="text-sm text-slate-600 dark:text-slate-400 mt-1">{{ __('Manage and monitor curated content collections.') }}</p>
            </div>
            <div class="premium-card px-6 py-3 flex flex-col items-center border-l-4 border-blue-500 bg-white">
                <span class="text-[9px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Total Playlists') }}</span>
                <span class="text-xl font-bold text-slate-900 dark:text-white">{{ $playlists->total() }}</span>
            </div>
        </div>

        <!-- Filters -->
        <div class="premium-card p-6 bg-white">
            <form action="{{ route('admin.platform.playlists.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="relative md:col-span-2">
                    <div class="absolute inset-y-0 left-3 flex items-center text-slate-500">
                        <i data-lucide="search" class="w-4 h-4"></i>
                    </div>
                    <input type="text" name="search" value="{{ request('search') }}"
                        class="w-full pl-10 pr-4 py-2.5 bg-white border border-slate-200 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-indigo-500 transition-premium placeholder-slate-400 text-slate-900"
                        placeholder="{{ __('Search playlist name...') }}">
                </div>

                <select name="teacher_id" class="w-full px-4 py-2.5 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-900 appearance-none">
                    <option value="">{{ __('All Instructors') }}</option>
                    @foreach($teachers as $teacher)
                        <option value="{{ $teacher->id }}" @selected(request('teacher_id') == $teacher->id)>{{ $teacher->name }}</option>
                    @endforeach
                </select>

                <div class="flex gap-2">
                    <button type="submit" class="flex-1 bg-indigo-600 text-white rounded-xl font-bold text-[10px] uppercase tracking-wider hover:bg-indigo-700 transition-premium shadow-md">
                        {{ __('Filter') }}
                    </button>
                    @if(request()->anyFilled(['search', 'teacher_id']))
                        <a href="{{ route('admin.platform.playlists.index') }}" class="p-2.5 bg-white border border-rose-200 text-rose-600 rounded-xl hover:bg-rose-50 transition-premium">
                            <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Playlists Table -->
        <div class="premium-card bg-white">
            <div class="overflow-x-auto w-full">
                <table class="min-w-[1200px] w-full text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-slate-800/50 text-slate-500 border-b border-slate-100 dark:border-slate-800">
                        <tr>
                            <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider">{{ __('Playlist Detail') }}</th>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider">{{ __('Instructor') }}</th>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Videos') }}</th>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Access') }}</th>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Students') }}</th>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Status') }}</th>
                            <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @forelse($playlists as $playlist)
                            <tr class="hover:bg-slate-50 transition-premium">
                                <td class="px-8 py-5">
                                    <div class="flex flex-col gap-3">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-lg flex items-center justify-center bg-blue-50 text-blue-500 shadow-sm">
                                                <i data-lucide="layers" class="w-5 h-5"></i>
                                            </div>
                                            <div>
                                                <p class="text-sm font-bold text-slate-900 leading-tight">{{ $playlist->name }}</p>
                                                <p class="text-[10px] text-slate-500 mt-1 font-medium">{{ $playlist->subject->name ?? 'N/A' }}</p>
                                            </div>
                                        </div>

                                        <div class="flex flex-wrap gap-2">
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-0.5 text-[9px] font-bold text-slate-600">
                                                <i data-lucide="eye" class="w-3 h-3"></i>
                                                {{ $playlist->views_count ?? 0 }}
                                            </span>
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-2.5 py-0.5 text-[9px] font-bold text-indigo-600">
                                                <i data-lucide="users" class="w-3 h-3"></i>
                                                {{ $playlist->students_count ?? 0 }}
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-5">
                                    <div class="flex flex-col">
                                        <p class="text-xs font-bold text-slate-700 leading-none">{{ $playlist->subject->user->name ?? 'N/A' }}</p>
                                        <p class="text-[9px] text-slate-400 mt-1 uppercase tracking-tighter">{{ $playlist->subject->user->email ?? '' }}</p>
                                    </div>
                                </td>
                                <td class="px-6 py-5 text-center">
                                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-sm font-black text-slate-900 border border-slate-200">
                                        {{ $playlist->materials_count }}
                                    </span>
                                </td>
                                <td class="px-6 py-5 text-center">
                                    <div class="flex flex-col items-center gap-1">
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold uppercase text-slate-700">
                                            {{ $playlist->access_scope }}
                                        </span>
                                        <span class="text-[9px] text-slate-400 font-medium">
                                            {{ $playlist->requires_payment ? __('Playlist payment') : __('Monthly subscription') }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-5 text-center">
                                    <div class="flex flex-col items-center">
                                        <span class="text-sm font-black text-indigo-600">{{ $playlist->students_count }}</span>
                                        @if($playlist->paid_students_count)
                                            <span class="text-[9px] text-emerald-600 font-bold uppercase tracking-tighter">{{ $playlist->paid_students_count }} {{ __('paid') }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-6 py-5 text-center">
                                    <form action="{{ route('admin.platform.playlists.toggle', $playlist) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-3 py-1 rounded-full text-[9px] font-bold uppercase transition-premium border {{ $playlist->is_active ? 'bg-emerald-50 text-emerald-600 border-emerald-200' : 'bg-rose-50 text-rose-600 border-rose-200' }}">
                                            {{ $playlist->is_active ? __('Active') : __('Stopped') }}
                                        </button>
                                    </form>
                                </td>
                                <td class="px-8 py-5 text-right">
                                    <a href="{{ route('admin.platform.playlists.show', $playlist) }}"
                                       class="inline-flex items-center gap-2 rounded-xl bg-indigo-50 px-3 py-2 text-xs font-bold text-indigo-600 border border-indigo-200 transition-premium hover:bg-indigo-600 hover:text-white hover:border-indigo-600 shadow-sm"
                                       title="{{ __('Open Playlist Analysis') }}">
                                        <i data-lucide="bar-chart-2" class="w-4 h-4"></i>
                                        <span>{{ __('Analysis') }}</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-8 py-20 text-center text-slate-400 text-sm font-medium">
                                    <div class="flex flex-col items-center gap-2">
                                        <i data-lucide="layers" class="w-8 h-8 opacity-20"></i>
                                        {{ __('No playlists found.') }}
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="bg-white px-8 py-4 border-t border-slate-100">
                {{ $playlists->links() }}
            </div>
        </div>
    </div>
@endsection
