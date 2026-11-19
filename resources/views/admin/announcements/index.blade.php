@extends('layouts.admin')

@section('content')
    <div class="space-y-8 animate-in fade-in duration-500 mb-20">
        
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <h1 class="text-3xl font-bold text-slate-900 dark:text-white tracking-tight">{{ __('Broadcast Hub') }}</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">{{ __('Manage targeted system notifications.') }}</p>
            </div>
            <button onclick="document.getElementById('addModal').classList.remove('hidden')" class="flex items-center gap-2 px-6 py-3 bg-indigo-600 text-white rounded-xl text-sm font-semibold shadow-lg shadow-indigo-500/20 hover:bg-indigo-700 transition-premium">
                <i data-lucide="plus" class="w-4 h-4"></i>
                {{ __('New Broadcast') }}
            </button>
        </div>

        <!-- Filters -->
        <div class="premium-card p-6 bg-white shadow-sm border border-slate-100">
            <form action="{{ route('admin.announcements.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="relative">
                    <div class="absolute inset-y-0 left-3 flex items-center text-slate-500">
                        <i data-lucide="search" class="w-4 h-4"></i>
                    </div>
                    <input type="text" name="search" value="{{ request('search') }}"
                        class="w-full pl-10 pr-4 py-2.5 bg-white border border-slate-200 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-indigo-500 transition-premium placeholder-slate-400 text-slate-900"
                        placeholder="{{ __('Search messages...') }}">
                </div>

                <select name="type" class="w-full px-4 py-2.5 bg-white border border-slate-200 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-indigo-500 transition-premium text-slate-900 appearance-none">
                    <option value="">{{ __('All Themes') }}</option>
                    <option value="info" @selected(request('type') == 'info')>{{ __('Info') }}</option>
                    <option value="warning" @selected(request('type') == 'warning')>{{ __('Warning') }}</option>
                    <option value="success" @selected(request('type') == 'success')>{{ __('Success') }}</option>
                </select>

                <div class="flex gap-2">
                    <button type="submit" class="flex-1 bg-indigo-600 text-white rounded-xl font-bold text-[10px] uppercase tracking-wider hover:bg-indigo-700 transition-premium shadow-md">
                        {{ __('Apply') }}
                    </button>
                    @if(request()->anyFilled(['search', 'type']))
                        <a href="{{ route('admin.announcements.index') }}" class="p-2.5 bg-white border border-rose-200 text-rose-600 rounded-xl hover:bg-rose-50 transition-premium">
                            <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Table -->
        <div class="premium-card bg-white shadow-sm border border-slate-100">
            <div class="overflow-x-auto w-full">
                <table class="min-w-[1000px] w-full text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-slate-800/50 text-slate-500 border-b border-slate-100 dark:border-slate-800">
                        <tr>
                            <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider">{{ __('Message Broadcast') }}</th>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Audience') }}</th>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Status') }}</th>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Date') }}</th>
                            <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider text-right">{{ __('Control') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @forelse($announcements as $announcement)
                            <tr class="hover:bg-slate-50 transition-premium">
                                <td class="px-8 py-5">
                                    <div class="max-w-md">
                                        <div class="text-sm font-bold text-slate-900 leading-relaxed mb-2">{{ $announcement->message }}</div>
                                        @php
                                            $color = match($announcement->type) {
                                                'info' => 'text-blue-600 bg-blue-50 border-blue-100',
                                                'warning' => 'text-amber-600 bg-amber-50 border-amber-100',
                                                'success' => 'text-emerald-600 bg-emerald-50 border-emerald-100',
                                                default => 'text-slate-600 bg-slate-50 border-slate-100'
                                            };
                                        @endphp
                                        <span class="px-2.5 py-0.5 rounded-full text-[9px] font-bold uppercase tracking-wider border {{ $color }}">
                                            {{ $announcement->type }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-5 text-center">
                                    <div class="inline-flex flex-col items-center px-3 py-1 bg-slate-50 rounded-lg border border-slate-100">
                                        <span class="text-[10px] font-bold text-slate-700">
                                            @if($announcement->target_type == 'all')
                                                {{ __('Global') }}
                                            @elseif($announcement->target_type == 'plan')
                                                {{ $announcement->plan->name }}
                                            @else
                                                {{ $announcement->users->count() }} {{ __('Manual') }}
                                            @endif
                                        </span>
                                        <span class="text-[9px] text-slate-400 uppercase tracking-tighter mt-0.5">{{ __('Target') }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-5 text-center">
                                    @if($announcement->is_active)
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-600 text-[9px] font-bold uppercase border border-emerald-100">
                                            <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full animate-pulse"></span>
                                            {{ __('Live') }}
                                        </span>
                                    @else
                                        <span class="px-3 py-1 rounded-full bg-slate-50 text-slate-400 text-[9px] font-bold uppercase border border-slate-200">
                                            {{ __('Paused') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-5 text-center">
                                    <div class="flex flex-col items-center">
                                        <span class="text-sm font-bold text-slate-900 leading-none">{{ $announcement->created_at->format('M d, Y') }}</span>
                                        <span class="text-[9px] text-slate-400 mt-1 uppercase tracking-tighter">{{ $announcement->created_at->format('H:i') }}</span>
                                    </div>
                                </td>
                                <td class="px-8 py-5 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <form action="{{ route('admin.announcements.update', $announcement) }}" method="POST">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="message" value="{{ $announcement->message }}">
                                            <input type="hidden" name="type" value="{{ $announcement->type }}">
                                            <input type="hidden" name="is_active" value="{{ $announcement->is_active ? '0' : '1' }}">
                                            <button type="submit" class="p-2 text-slate-400 hover:text-indigo-600 transition-premium bg-slate-50 rounded-lg">
                                                <i data-lucide="{{ $announcement->is_active ? 'pause' : 'play' }}" class="w-4 h-4"></i>
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.announcements.destroy', $announcement) }}" method="POST" onsubmit="return confirm('Are you sure?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="p-2 text-slate-400 hover:text-rose-600 transition-premium bg-slate-50 rounded-lg">
                                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-8 py-20 text-center text-slate-400 text-sm font-medium">
                                    <div class="flex flex-col items-center gap-2">
                                        <i data-lucide="megaphone" class="w-8 h-8 opacity-20"></i>
                                        {{ __('No broadcasts found.') }}
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($announcements->hasPages())
                <div class="bg-slate-50/50 px-8 py-4 border-t border-slate-100">
                    {{ $announcements->links() }}
                </div>
            @endif
        </div>
    </div>

    <!-- Modal -->
    <div id="addModal" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-50 flex items-center justify-center hidden p-4">
        <div class="bg-white rounded-2xl w-full max-w-xl p-8 shadow-2xl relative animate-in zoom-in duration-300 overflow-y-auto max-h-[90vh]">
            <button onclick="document.getElementById('addModal').classList.add('hidden')" class="absolute top-6 right-6 text-slate-400 hover:text-slate-900">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>

            <h2 class="text-2xl font-bold text-slate-900 tracking-tight mb-2">{{ __('Launch Broadcast') }}</h2>
            <p class="text-xs text-slate-500 mb-8">{{ __('Send a notification to specific platform users.') }}</p>

            <form action="{{ route('admin.announcements.store') }}" method="POST" class="space-y-6">
                @csrf
                <div class="space-y-2">
                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">{{ __('Message Text') }}</label>
                    <textarea name="message" rows="3" class="w-full bg-slate-50 border-none rounded-xl p-4 text-xs font-semibold focus:ring-2 focus:ring-indigo-500" required></textarea>
                </div>

                <div class="grid grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">{{ __('Theme') }}</label>
                        <select name="type" class="w-full bg-slate-50 border-none rounded-xl px-4 py-3 text-xs font-semibold focus:ring-2 focus:ring-indigo-500">
                            <option value="info">{{ __('Information') }}</option>
                            <option value="warning">{{ __('Warning') }}</option>
                            <option value="success">{{ __('Success') }}</option>
                        </select>
                    </div>
                    <div class="space-y-2">
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">{{ __('Audience') }}</label>
                        <select name="target_type" onchange="toggleFields(this.value)" class="w-full bg-slate-50 border-none rounded-xl px-4 py-3 text-xs font-semibold focus:ring-2 focus:ring-indigo-500">
                            <option value="all">{{ __('Global') }}</option>
                            <option value="plan">{{ __('By Plan') }}</option>
                            <option value="manual">{{ __('Manual') }}</option>
                        </select>
                    </div>
                </div>

                <div id="planField" class="hidden space-y-2">
                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">{{ __('Select Plan') }}</label>
                    <select name="target_plan_id" class="w-full bg-slate-50 border-none rounded-xl px-4 py-3 text-xs font-semibold focus:ring-2 focus:ring-indigo-500">
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}">{{ $plan->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div id="manualField" class="hidden space-y-2">
                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">{{ __('Target Instructors') }}</label>
                    <div class="max-h-40 overflow-y-auto p-4 bg-slate-50 rounded-xl space-y-2">
                        @foreach($teachers as $teacher)
                            <label class="flex items-center gap-3 p-2 bg-white rounded-lg cursor-pointer">
                                <input type="checkbox" name="user_ids[]" value="{{ $teacher->id }}" class="w-4 h-4 rounded text-indigo-600 focus:ring-indigo-500">
                                <span class="text-[11px] font-semibold text-slate-700">{{ $teacher->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" name="is_active" value="1" checked id="liveCheck" class="w-4 h-4 rounded text-indigo-600 focus:ring-indigo-500">
                    <label for="liveCheck" class="text-xs font-bold text-slate-600">{{ __('Live Immediately') }}</label>
                </div>

                <div class="flex gap-3 pt-4">
                    <button type="submit" class="flex-1 bg-slate-900 text-white py-3.5 rounded-xl font-bold text-xs uppercase tracking-widest hover:opacity-90 transition-premium">
                        {{ __('Launch Now') }}
                    </button>
                    <button type="button" onclick="document.getElementById('addModal').classList.add('hidden')" class="px-8 bg-slate-100 text-slate-500 py-3.5 rounded-xl font-bold text-xs uppercase tracking-widest transition-premium">
                        {{ __('Cancel') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleFields(v) {
            document.getElementById('planField').classList.toggle('hidden', v !== 'plan');
            document.getElementById('manualField').classList.toggle('hidden', v !== 'manual');
        }
    </script>
@endsection
