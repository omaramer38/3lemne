@extends('layouts.admin')

@section('content')
    <div class="space-y-8 animate-in fade-in duration-500">
        
        <!-- Refined Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <h1 class="text-3xl font-bold text-slate-900 dark:text-white tracking-tight">{{ __('Teachers Directory') }}</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">{{ __('Manage and monitor platform instructor accounts.') }}</p>
            </div>
            <a href="{{ route('admin.teachers.create') }}" class="flex items-center gap-2 px-6 py-3 bg-indigo-600 text-white rounded-xl text-sm font-semibold shadow-lg shadow-indigo-500/20 hover:bg-indigo-700 transition-premium">
                <i data-lucide="user-plus" class="w-4 h-4"></i>
                {{ __('New Teacher') }}
            </a>
        </div>

        <!-- Filters -->
        <div class="premium-card p-6 bg-white">
            <form action="{{ route('admin.teachers.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="relative">
                    <div class="absolute inset-y-0 left-3 flex items-center text-slate-500">
                        <i data-lucide="search" class="w-4 h-4"></i>
                    </div>
                    <input type="text" name="search" value="{{ request('search') }}"
                        class="w-full pl-10 pr-4 py-2.5 bg-white border border-slate-200 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-indigo-500 transition-premium placeholder-slate-400 text-slate-900"
                        placeholder="{{ __('Search Name/Email...') }}">
                </div>

                <select name="plan_id" class="w-full px-4 py-2.5 bg-white border border-slate-200 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-indigo-500 transition-premium text-slate-900 appearance-none">
                    <option value="">{{ __('All Plans') }}</option>
                    @foreach($plans as $plan)
                        <option value="{{ $plan->id }}" @selected(request('plan_id') == $plan->id)>{{ $plan->name }}</option>
                    @endforeach
                </select>

                <select name="status" class="w-full px-4 py-2.5 bg-white border border-slate-200 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-indigo-500 transition-premium text-slate-900 appearance-none">
                    <option value="">{{ __('All Statuses') }}</option>
                    <option value="active" @selected(request('status') == 'active')>{{ __('Active') }}</option>
                    <option value="inactive" @selected(request('status') == 'inactive')>{{ __('Inactive') }}</option>
                    <option value="incomplete" @selected(request('status') == 'incomplete')>{{ __('Incomplete (No Payment)') }}</option>
                    <option value="suspended" @selected(request('status') == 'suspended')>{{ __('Suspended') }}</option>
                </select>

                <div class="flex gap-2">
                    <button type="submit" class="flex-1 bg-indigo-600 text-white rounded-xl font-bold text-[10px] uppercase tracking-wider hover:bg-indigo-700 transition-premium shadow-md">
                        {{ __('Apply Filter') }}
                    </button>
                    @if(request()->anyFilled(['search', 'plan_id', 'status']))
                        <a href="{{ route('admin.teachers.index') }}" class="p-2.5 bg-white border border-rose-200 text-rose-600 rounded-xl hover:bg-rose-50 transition-premium">
                            <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Teachers List -->
        <div class="space-y-4">
            <!-- Mobile Cards (Visible on Mobile Only) -->
            <div class="grid grid-cols-1 gap-4 md:hidden">
                @forelse($teachers as $teacher)
                    <div class="premium-card p-5 space-y-4 bg-white">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-black text-lg">
                                    {{ mb_strtoupper(mb_substr($teacher->name, 0, 1)) }}
                                </div>
                                <div>
                                    <h3 class="font-black text-slate-900 leading-tight">{{ $teacher->name }}</h3>
                                    <p class="text-[10px] font-bold text-slate-400 mt-1">{{ $teacher->email }}</p>
                                </div>
                            </div>
                            <div class="flex flex-col items-end gap-2">
                                @php
                                    $statusClasses = match($teacher->status) {
                                        'active' => 'bg-emerald-100 text-emerald-600',
                                        'inactive' => 'bg-slate-100 text-slate-500',
                                        'suspended' => 'bg-rose-100 text-rose-600',
                                        default => 'bg-slate-100 text-slate-500'
                                    };
                                @endphp
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider {{ $statusClasses }}">
                                    {{ __($teacher->status) }}
                                </span>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3 py-3 border-y border-slate-50">
                            <div>
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">{{ __('Plan') }}</span>
                                <span class="text-xs font-black text-indigo-600">{{ $teacher->plan->name ?? 'N/A' }}</span>
                            </div>
                            <div>
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">{{ __('Revenue') }}</span>
                                <span class="text-xs font-black text-emerald-600">{{ number_format($teacher->current_month_revenue ?? 0) }} EGP</span>
                            </div>
                            <div>
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">{{ __('Students') }}</span>
                                <span class="text-xs font-black text-slate-900">{{ number_format($teacher->total_students_count ?? 0) }}</span>
                            </div>
                            <div>
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">{{ __('Expiry') }}</span>
                                <span class="text-xs font-black text-slate-900">
                                    {{ $teacher->subscription_expires_at ? \Carbon\Carbon::parse($teacher->subscription_expires_at)->format('Y-m-d') : 'N/A' }}
                                </span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 pt-2">
                            <a href="{{ route('admin.teachers.edit', $teacher) }}" class="flex-1 flex items-center justify-center gap-2 py-2.5 bg-slate-50 text-slate-600 rounded-xl text-[10px] font-black uppercase tracking-wider">
                                <i data-lucide="edit-2" class="w-3 h-3"></i>
                                {{ __('Edit') }}
                            </a>
                            <form method="POST" action="{{ route('admin.teachers.destroy', $teacher) }}" class="flex-1" onsubmit="return confirm('{{ __('هل أنت متأكد من الحذف؟') }}')">
                                @csrf @method('DELETE')
                                <button type="submit" class="w-full flex items-center justify-center gap-2 py-2.5 bg-rose-50 text-rose-600 rounded-xl text-[10px] font-black uppercase tracking-wider">
                                    <i data-lucide="trash-2" class="w-3 h-3"></i>
                                    {{ __('Delete') }}
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="premium-card p-10 text-center bg-white">
                        <p class="text-slate-400 text-sm font-bold">{{ __('No teachers found.') }}</p>
                    </div>
                @endforelse
            </div>

            <!-- Desktop Table (Visible on Desktop Only) -->
            <div class="hidden md:block premium-card overflow-hidden bg-white">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1100px]">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-100">
                                <th class="px-8 py-4 text-start text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ __('Instructor') }}</th>
                                <th class="px-6 py-4 text-start text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ __('Status') }}</th>
                                <th class="px-6 py-4 text-center text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ __('Plan') }}</th>
                                <th class="px-6 py-4 text-center text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ __('Students') }}</th>
                                <th class="px-6 py-4 text-center text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ __('Playlists') }}</th>
                                <th class="px-6 py-4 text-center text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ __('Expiry') }}</th>
                                <th class="px-6 py-4 text-center text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ __('Revenue') }}</th>
                                <th class="px-8 py-4 text-end text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            @foreach($teachers as $teacher)
                                <tr class="hover:bg-indigo-50/30 transition-premium group">
                                    <td class="px-8 py-5">
                                        <div class="flex items-center gap-4">
                                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 font-black text-sm shadow-sm group-hover:scale-110 transition-transform">
                                                {{ mb_strtoupper(mb_substr($teacher->name, 0, 1)) }}
                                            </div>
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-black text-slate-900 leading-none">{{ $teacher->name }}</p>
                                                <p class="mt-2 text-[10px] font-bold text-slate-500">{{ $teacher->email }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-5">
                                        @php
                                            $statusClasses = match($teacher->status) {
                                                'active' => 'bg-emerald-100 text-emerald-600',
                                                'inactive' => 'bg-slate-100 text-slate-500',
                                                'suspended' => 'bg-rose-100 text-rose-600',
                                                default => 'bg-slate-100 text-slate-500'
                                            };
                                        @endphp
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider {{ $statusClasses }}">
                                            {{ __($teacher->status) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-5 text-center">
                                        <span class="inline-flex px-3 py-1 bg-indigo-50 text-indigo-600 rounded-xl text-[10px] font-black uppercase tracking-wider border border-indigo-100">
                                            {{ $teacher->plan->name ?? 'N/A' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-5 text-center font-black text-slate-900">{{ number_format($teacher->total_students_count ?? 0) }}</td>
                                    <td class="px-6 py-5 text-center font-black text-slate-900">{{ number_format($teacher->total_playlists_count ?? 0) }}</td>
                                    <td class="px-6 py-5 text-center">
                                        <span class="text-xs font-black text-slate-900">
                                            {{ $teacher->subscription_expires_at ? \Carbon\Carbon::parse($teacher->subscription_expires_at)->format('Y-m-d') : 'N/A' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-5 text-center">
                                        <span class="text-sm font-black text-emerald-600">{{ number_format($teacher->current_month_revenue ?? 0) }} <span class="text-[9px]">EGP</span></span>
                                    </td>
                                    <td class="px-8 py-5">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="{{ route('admin.teachers.edit', $teacher) }}" class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-50 text-slate-400 hover:bg-indigo-600 hover:text-white transition-premium">
                                                <i data-lucide="edit-2" class="h-4 w-4"></i>
                                            </a>
                                            <form method="POST" action="{{ route('admin.teachers.destroy', $teacher) }}" class="inline" onsubmit="return confirm('{{ __('هل أنت متأكد؟') }}')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-50 text-slate-400 hover:bg-rose-600 hover:text-white transition-premium">
                                                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            <div class="bg-white px-8 py-5 rounded-2xl shadow-sm border border-slate-100">
                {{ $teachers->links() }}
            </div>
        </div>
    </div>
@endsection
