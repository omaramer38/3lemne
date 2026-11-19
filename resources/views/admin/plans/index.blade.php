@extends('layouts.admin')

@section('content')
    <div class="space-y-8 animate-in fade-in duration-500 mb-20">
        
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <h1 class="text-3xl font-bold text-slate-900 dark:text-white tracking-tight">{{ __('Licensing Plans') }}</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">{{ __('Configure teacher-platform subscription tiers and limitations.') }}</p>
            </div>
            <a href="{{ route('admin.plans.create') }}"
                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-indigo-600 text-white rounded-xl font-bold text-xs uppercase tracking-wider hover:bg-indigo-700 transition-premium shadow-lg shadow-indigo-200 dark:shadow-none">
                <i data-lucide="plus" class="w-4 h-4"></i>
                {{ __('Add New Plan') }}
            </a>
        </div>

        <!-- Plans Table -->
        <div class="premium-card bg-white shadow-sm border border-slate-100">
            <div class="overflow-x-auto w-full">
                <table class="min-w-[1000px] w-full text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-slate-800/50 text-slate-500 border-b border-slate-100 dark:border-slate-800">
                        <tr>
                            <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider">{{ __('Plan Identity') }}</th>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('System Limits') }}</th>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Financials') }}</th>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Status') }}</th>
                            <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @forelse ($plans as $plan)
                            <tr class="hover:bg-slate-50 transition-premium">
                                <td class="px-8 py-5">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shadow-sm">
                                            <i data-lucide="package" class="w-5 h-5"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm font-bold text-slate-900 leading-tight">{{ $plan->name }}</p>
                                            <p class="text-[10px] text-slate-400 mt-1 max-w-[200px] truncate" title="{{ $plan->description }}">{{ $plan->description }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-5">
                                    <div class="flex flex-col items-center gap-1.5">
                                        <div class="flex items-center gap-2 px-3 py-1 bg-slate-50 rounded-full border border-slate-100">
                                            <i data-lucide="users" class="w-3 h-3 text-slate-400"></i>
                                            <span class="text-[10px] font-bold text-slate-700">{{ number_format($plan->max_students) }} {{ __('Users') }}</span>
                                        </div>
                                        <div class="flex items-center gap-2 px-3 py-1 bg-indigo-50/50 rounded-full border border-indigo-100">
                                            <i data-lucide="hard-drive" class="w-3 h-3 text-indigo-400"></i>
                                            <span class="text-[10px] font-bold text-indigo-600">{{ $plan->storage_limit_gb }} GB {{ __('Storage') }}</span>
                                        </div>
                                        <div class="flex items-center gap-2 px-3 py-1 bg-amber-50 rounded-full border border-amber-100">
                                            <i data-lucide="calendar" class="w-3 h-3 text-amber-500"></i>
                                            <span class="text-[10px] font-bold text-amber-700">{{ $plan->duration_days }} {{ __('Days') }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-5 text-center">
                                    <div class="inline-flex flex-col items-center px-4 py-1 bg-slate-50 rounded-lg border border-slate-100">
                                        <span class="text-sm font-black text-slate-900">{{ number_format($plan->price, 0) }}</span>
                                        <span class="text-[9px] text-slate-400 uppercase font-bold">EGP</span>
                                    </div>
                                </td>
                                <td class="px-6 py-5 text-center">
                                    <span class="px-3 py-1 rounded-full text-[9px] font-bold uppercase tracking-wider border {{ $plan->status === 'active' ? 'bg-emerald-50 text-emerald-600 border-emerald-200' : 'bg-slate-50 text-slate-500 border-slate-200' }}">
                                        {{ $plan->status === 'active' ? __('Active') : __('Inactive') }}
                                    </span>
                                </td>
                                <td class="px-8 py-5 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.plans.edit', $plan) }}" class="p-2 text-slate-400 hover:text-indigo-600 transition-premium bg-slate-50 rounded-lg">
                                            <i data-lucide="edit-3" class="w-4 h-4"></i>
                                        </a>
                                        <form action="{{ route('admin.plans.destroy', $plan) }}" method="POST" onsubmit="return confirm('{{ __('Are you sure?') }}')">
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
                                <td colspan="5" class="px-8 py-20 text-center text-slate-400 text-sm font-medium">
                                    <div class="flex flex-col items-center gap-2">
                                        <i data-lucide="package-x" class="w-8 h-8 opacity-20"></i>
                                        {{ __('No licensing plans configured.') }}
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($plans->hasPages())
                <div class="bg-slate-50/50 px-8 py-4 border-t border-slate-100">
                    {{ $plans->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
