@extends('layouts.admin')

@section('content')
    <div class="space-y-8 animate-in fade-in duration-500">
        
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <h1 class="text-3xl font-bold text-slate-900 dark:text-white tracking-tight">{{ __('Cloud Assets') }}</h1>
                <p class="text-sm text-slate-600 dark:text-slate-400 mt-1">{{ __('Global file management and storage monitoring.') }}</p>
            </div>
            <div class="premium-card px-6 py-3 flex flex-col items-center border-l-4 border-amber-500 bg-white">
                <span class="text-[9px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Total Files') }}</span>
                <span class="text-xl font-bold text-slate-900 dark:text-white">{{ $materials->total() }}</span>
            </div>
        </div>

        <!-- Global Video Control -->
        <div class="premium-card p-6 bg-amber-50 border-amber-200 border-2">
            <div class="flex items-center justify-between gap-6">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-full bg-amber-100 flex items-center justify-center text-amber-600">
                        <i data-lucide="shield-alert" class="w-6 h-6"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-amber-900">{{ __('Global Video System Control') }}</h2>
                        <p class="text-sm text-amber-700">{{ __('Toggle the entire video delivery system. Use this to reduce server load during peak times.') }}</p>
                    </div>
                </div>
                <form action="{{ route('admin.platform.settings.toggleVideo') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-6 py-3 rounded-xl font-bold text-sm transition-premium shadow-md {{ $videoSystemActive ? 'bg-rose-600 text-white hover:bg-rose-700' : 'bg-emerald-600 text-white hover:bg-emerald-700' }}">
                        @if($videoSystemActive)
                            <i data-lucide="power" class="w-4 h-4 inline-block mr-2"></i> {{ __('Disable Video System') }}
                        @else
                            <i data-lucide="play" class="w-4 h-4 inline-block mr-2"></i> {{ __('Enable Video System') }}
                        @endif
                    </button>
                </form>
            </div>
        </div>

        <!-- Filters -->
        <div class="premium-card p-6 bg-white">
            <form action="{{ route('admin.platform.materials') }}" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="relative md:col-span-2">
                    <div class="absolute inset-y-0 left-3 flex items-center text-slate-500">
                        <i data-lucide="search" class="w-4 h-4"></i>
                    </div>
                    <input type="text" name="search" value="{{ request('search') }}"
                        class="w-full pl-10 pr-4 py-2.5 bg-white border border-slate-200 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-indigo-500 transition-premium placeholder-slate-400 text-slate-900"
                        placeholder="{{ __('Search file name or instructor...') }}">
                </div>

                <select name="type" class="w-full px-4 py-2.5 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-900 appearance-none">
                    <option value="">{{ __('All Formats') }}</option>
                    <option value="pdf" @selected(request('type') == 'pdf')>{{ __('PDF Documents') }}</option>
                    <option value="image" @selected(request('type') == 'image')>{{ __('Images') }}</option>
                    <option value="youtube_video" @selected(request('type') == 'youtube_video')>{{ __('Videos') }}</option>
                </select>

                <div class="flex gap-2">
                    <button type="submit" class="flex-1 bg-indigo-600 text-white rounded-xl font-bold text-[10px] uppercase tracking-wider hover:bg-indigo-700 transition-premium shadow-md">
                        {{ __('Filter') }}
                    </button>
                    @if(request()->anyFilled(['search', 'type']))
                        <a href="{{ route('admin.platform.materials') }}" class="p-2.5 bg-white border border-rose-200 text-rose-600 rounded-xl hover:bg-rose-50 transition-premium">
                            <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Assets Table -->
        <div class="premium-card bg-white">
            <div class="overflow-x-auto w-full">
                <table class="min-w-[1100px] w-full text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-slate-800/50 text-slate-500 border-b border-slate-100 dark:border-slate-800">
                        <tr>
                            <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider">{{ __('Asset Detail') }}</th>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider">{{ __('Instructor') }}</th>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Playlist') }}</th>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Stats') }}</th>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Status') }}</th>
                            <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @forelse($materials as $material)
                            <tr class="hover:bg-slate-50 transition-premium">
                                <td class="px-8 py-5">
                                    <div class="flex items-center gap-3">
                                        @php
                                            $type = strtolower($material->file_type);
                                            $icon = match(true) {
                                                str_contains($type, 'video') => 'play-circle',
                                                str_contains($type, 'pdf') => 'file-text',
                                                str_contains($type, 'image') => 'image',
                                                default => 'file'
                                            };
                                            $color = match(true) {
                                                str_contains($type, 'video') => 'text-rose-500 bg-rose-50',
                                                str_contains($type, 'pdf') => 'text-amber-500 bg-amber-50',
                                                str_contains($type, 'image') => 'text-emerald-500 bg-emerald-50',
                                                default => 'text-slate-600 bg-slate-50'
                                            };
                                        @endphp
                                        <div class="w-10 h-10 rounded-lg flex items-center justify-center {{ $color }}">
                                            <i data-lucide="{{ $icon }}" class="w-5 h-5"></i>
                                        </div>
                                        <div class="max-w-[200px]">
                                            <p class="text-sm font-bold text-slate-900 leading-tight truncate" title="{{ $material->name }}">{{ $material->name }}</p>
                                            <p class="text-[10px] text-slate-500 mt-1">{{ $material->subject->name ?? 'Global' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-5">
                                    <div class="flex flex-col">
                                        <p class="text-xs font-bold text-slate-700 leading-none">{{ $material->subject->user->name ?? 'N/A' }}</p>
                                        <p class="text-[9px] text-slate-400 mt-1 uppercase tracking-tighter">{{ $material->subject->user->email ?? '' }}</p>
                                    </div>
                                </td>
                                <td class="px-6 py-5 text-center">
                                    @if($material->playlist)
                                        <span class="px-2.5 py-1 bg-indigo-50 text-indigo-600 rounded-lg border border-indigo-100 text-[9px] font-bold uppercase">{{ $material->playlist->name }}</span>
                                    @else
                                        <span class="text-[9px] text-slate-400 italic">None</span>
                                    @endif
                                </td>
                                <td class="px-6 py-5 text-center">
                                    @if($material->file_type === 'youtube_video')
                                        <div class="flex flex-col items-center">
                                            <span class="text-xs font-black text-slate-900">{{ number_format($material->views_count) }}</span>
                                            <span class="text-[9px] text-slate-500 uppercase tracking-tighter">{{ __('Views') }}</span>
                                        </div>
                                    @else
                                        <span class="text-xs font-bold text-slate-900">
                                            @if($material->file_size_bytes)
                                                {{ number_format($material->file_size_bytes / 1024, 1) }} KB
                                            @else
                                                --
                                            @endif
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-5 text-center">
                                    <form action="{{ route('admin.platform.materials.toggle', $material) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-3 py-1 rounded-full text-[9px] font-bold uppercase transition-premium border {{ $material->is_active ? 'bg-emerald-50 text-emerald-600 border-emerald-200' : 'bg-rose-50 text-rose-600 border-rose-200' }}">
                                            {{ $material->is_active ? __('Active') : __('Disabled') }}
                                        </button>
                                    </form>
                                </td>
                                <td class="px-8 py-5 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        @if($material->file_type === 'youtube_video')
                                            <a href="{{ url('/v/' . $material->public_token) }}" target="_blank" class="p-2 text-slate-400 hover:text-indigo-600 transition-premium bg-slate-50 rounded-lg">
                                                <i data-lucide="external-link" class="w-4 h-4"></i>
                                            </a>
                                        @endif
                                        <form action="{{ route('admin.platform.materials.destroy', $material) }}" method="POST" onsubmit="return confirm('{{ __('Are you sure you want to permanently delete this file?') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-2 text-slate-400 hover:text-rose-600 transition-premium bg-slate-50 rounded-lg">
                                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-8 py-20 text-center text-slate-400 text-sm font-medium">
                                    <div class="flex flex-col items-center gap-2">
                                        <i data-lucide="file-x" class="w-8 h-8 opacity-20"></i>
                                        {{ __('No materials found.') }}
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="bg-white px-8 py-4 border-t border-slate-100">
                {{ $materials->links() }}
            </div>
        </div>
    </div>
@endsection
