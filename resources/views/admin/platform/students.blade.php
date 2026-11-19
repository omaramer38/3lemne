@extends('layouts.admin')

@section('content')
    <div class="space-y-8 animate-in fade-in duration-500">
        
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <h1 class="text-3xl font-bold text-slate-900 dark:text-white tracking-tight">{{ __('Student Registry') }}</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">{{ __('Manage and monitor the global student population.') }}</p>
            </div>
            <div class="premium-card px-6 py-3 flex flex-col items-center border-l-4 border-indigo-500 bg-white">
                <span class="text-[9px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Total Students') }}</span>
                <span class="text-xl font-bold text-slate-900 dark:text-white">{{ $students->total() }}</span>
            </div>
        </div>

        <!-- Filters -->
        <div class="premium-card p-8 bg-white">
            <form action="{{ route('admin.platform.students') }}" method="GET" class="flex flex-col md:flex-row items-end gap-4">
                <div class="flex-1 w-full">
                    <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3 block">{{ __('Search Students') }}</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i data-lucide="search" class="w-5 h-5 text-slate-400 group-focus-within:text-indigo-500 transition-premium"></i>
                        </div>
                        <input type="text" name="search" value="{{ request('search') }}"
                            class="w-full pl-12 pr-6 py-4 bg-slate-50 border-none rounded-2xl text-base font-medium placeholder:text-slate-400 focus:ring-4 focus:ring-indigo-500/10 transition-premium"
                            placeholder="{{ __('Search name, phone, or email...') }}">
                    </div>
                </div>

                <div class="flex gap-3 w-full md:w-auto">
                    <button type="submit" class="flex-1 md:flex-none px-10 h-14 bg-slate-900 text-white rounded-2xl font-black text-xs uppercase tracking-[0.2em] hover:bg-indigo-600 shadow-xl shadow-slate-200 transition-premium">
                        {{ __('Apply Filter') }}
                    </button>
                    @if(request()->anyFilled(['search']))
                        <a href="{{ route('admin.platform.students') }}" class="flex-shrink-0 inline-flex items-center justify-center h-14 w-14 bg-slate-100 text-slate-500 rounded-2xl hover:bg-rose-50 hover:text-rose-600 transition-premium shadow-sm">
                            <i data-lucide="rotate-ccw" class="w-5 h-5"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Students List -->
        <div class="space-y-4">
            <!-- Mobile Cards (Visible on Mobile Only) -->
            <div class="grid grid-cols-1 gap-4 md:hidden">
                @forelse($students as $student)
                    <div class="premium-card p-5 space-y-4 bg-white">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-black text-lg">
                                    {{ strtoupper(substr($student->full_name ?? $student->user->name ?? '?', 0, 1)) }}
                                </div>
                                <div>
                                    <h3 class="font-black text-slate-900 leading-tight">{{ $student->full_name ?? $student->user->name }}</h3>
                                    <p class="text-[10px] font-bold text-slate-400 mt-1">ID: #{{ $student->id }}</p>
                                </div>
                            </div>
                            <a href="{{ route('admin.platform.students.show', $student) }}" class="p-2 text-indigo-600 bg-indigo-50 rounded-lg">
                                <i data-lucide="eye" class="w-4 h-4"></i>
                            </a>
                        </div>

                        <div class="grid grid-cols-2 gap-3 py-3 border-y border-slate-50">
                            <div class="col-span-2 pb-2">
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">{{ __('Account Info') }}</span>
                                <span class="text-xs font-black text-slate-900">{{ $student->user->email ?? 'N/A' }}</span>
                                <p class="text-[9px] text-slate-400">{{ $student->phone }}</p>
                            </div>
                            <div>
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">{{ __('Engagement') }}</span>
                                <span class="text-xs font-black text-emerald-600">{{ $student->subjects_count ?? 0 }} Subjects</span>
                            </div>
                            <div>
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">{{ __('Joined') }}</span>
                                <span class="text-xs font-black text-slate-900">{{ $student->created_at->format('M d, Y') }}</span>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="premium-card p-10 text-center bg-white">
                        <p class="text-slate-400 text-sm font-bold">{{ __('No students found.') }}</p>
                    </div>
                @endforelse
            </div>

            <!-- Desktop Table (Visible on Desktop Only) -->
            <div class="hidden md:block premium-card overflow-hidden bg-white">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1000px]">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-100">
                                <th class="px-8 py-4 text-start text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ __('Full Name') }}</th>
                                <th class="px-6 py-4 text-center text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ __('User Link') }}</th>
                                <th class="px-6 py-4 text-center text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ __('Engagement') }}</th>
                                <th class="px-8 py-4 text-end text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ __('Date Joined') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            @foreach($students as $student)
                                <tr class="hover:bg-indigo-50/30 transition-premium group">
                                    <td class="px-8 py-5">
                                        <div class="flex items-center gap-4">
                                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 font-black text-sm shadow-sm group-hover:scale-110 transition-transform">
                                                {{ strtoupper(substr($student->full_name ?? $student->user->name ?? '?', 0, 1)) }}
                                            </div>
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-black text-slate-900 leading-none">{{ $student->full_name ?? $student->user->name }}</p>
                                                <div class="mt-2 flex items-center gap-x-2">
                                                    <span class="text-[10px] font-bold text-slate-400">#{{ $student->id }}</span>
                                                    <span class="h-1 w-1 rounded-full bg-slate-300"></span>
                                                    <span class="text-[10px] font-bold text-slate-500">{{ $student->phone }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-5 text-center">
                                        <p class="text-xs font-black text-slate-900">{{ $student->user->email ?? 'N/A' }}</p>
                                        <p class="text-[9px] font-bold text-slate-400 uppercase tracking-tighter mt-1">{{ __('Auth Account') }}</p>
                                    </td>
                                    <td class="px-6 py-5 text-center">
                                        <div class="inline-flex items-center gap-2 rounded-xl bg-emerald-50 px-3.5 py-1.5 text-emerald-600 border border-emerald-100">
                                            <i data-lucide="book-open" class="h-3.5 w-3.5"></i>
                                            <span class="text-[11px] font-black">{{ $student->subjects_count ?? 0 }} {{ __('Subjects') }}</span>
                                        </div>
                                    </td>
                                    <td class="px-8 py-5">
                                        <div class="flex items-center justify-end gap-5">
                                            <div class="text-end">
                                                <p class="text-sm font-black text-slate-900 leading-none">{{ $student->created_at->format('M d, Y') }}</p>
                                                <p class="mt-1.5 text-[10px] font-bold text-slate-400 uppercase tracking-tighter">{{ $student->created_at->format('h:i A') }}</p>
                                            </div>
                                            <a href="{{ route('admin.platform.students.show', $student) }}" 
                                               class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-50 text-slate-400 hover:bg-indigo-600 hover:text-white transition-premium shadow-sm border border-slate-100">
                                                <i data-lucide="eye" class="h-5 w-5"></i>
                                            </a>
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
                {{ $students->links() }}
            </div>
        </div>
    </div>
@endsection
