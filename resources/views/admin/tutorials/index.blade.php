@extends('layouts.admin')

@section('content')
    <div class="space-y-8 animate-in fade-in duration-500">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <h1 class="text-3xl font-bold text-slate-900 dark:text-white tracking-tight">{{ __('Tutorial Management') }}</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">{{ __('Manage instructional videos for teachers.') }}</p>
            </div>
            <a href="{{ route('admin.tutorials.create') }}" class="flex items-center gap-2 px-6 py-3 bg-indigo-600 text-white rounded-xl text-sm font-semibold shadow-lg shadow-indigo-500/20 hover:bg-indigo-700 transition-premium">
                <i data-lucide="plus" class="w-4 h-4"></i>
                {{ __('Add New Video') }}
            </a>
        </div>

        <!-- Tutorials Table -->
        <div class="premium-card overflow-hidden bg-white">
            <div class="responsive-table-container">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-slate-800/50 text-slate-500 border-b border-slate-100 dark:border-slate-800">
                        <tr>
                            <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider">{{ __('Video Info') }}</th>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider">{{ __('Status') }}</th>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Order') }}</th>
                            <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @forelse($tutorials as $tutorial)
                            <tr class="hover:bg-slate-50/50 transition-premium">
                                <td class="px-8 py-5">
                                    <div class="flex items-center gap-4">
                                        <div class="w-16 h-10 rounded-lg bg-slate-100 overflow-hidden relative group">
                                            @if($tutorial->youtube_id)
                                                <img src="https://img.youtube.com/vi/{{ $tutorial->youtube_id }}/default.jpg" class="w-full h-full object-cover">
                                                <div class="absolute inset-0 bg-black/20 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                                    <i data-lucide="play" class="w-4 h-4 text-white fill-current"></i>
                                                </div>
                                            @else
                                                <div class="w-full h-full flex items-center justify-center">
                                                    <i data-lucide="video" class="w-4 h-4 text-slate-300"></i>
                                                </div>
                                            @endif
                                        </div>
                                        <div>
                                            <p class="text-sm font-bold text-slate-900 leading-tight">{{ $tutorial->title }}</p>
                                            <p class="text-[11px] text-slate-500 mt-1 truncate max-w-xs">{{ $tutorial->video_url }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-5">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase {{ $tutorial->is_active ? 'bg-emerald-100 text-emerald-600' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $tutorial->is_active ? __('Active') : __('Hidden') }}
                                    </span>
                                </td>
                                <td class="px-6 py-5 text-center">
                                    <span class="text-sm font-bold text-slate-700">{{ $tutorial->order }}</span>
                                </td>
                                <td class="px-8 py-5 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.tutorials.edit', $tutorial) }}" class="p-2 text-slate-400 hover:text-indigo-600 transition-premium">
                                            <i data-lucide="edit-2" class="w-4 h-4"></i>
                                        </a>
                                        <form method="POST" action="{{ route('admin.tutorials.destroy', $tutorial) }}" class="inline" onsubmit="return confirm('{{ __('Are you sure?') }}')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="p-2 text-slate-400 hover:text-rose-600 transition-premium">
                                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-8 py-20 text-center text-slate-400 text-sm font-medium">{{ __('No videos added yet.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
