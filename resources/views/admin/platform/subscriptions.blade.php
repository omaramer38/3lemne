@extends('layouts.admin')

@section('content')
    <div class="space-y-8 animate-in fade-in duration-500">
        
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <h1 class="text-3xl font-bold text-slate-900 dark:text-white tracking-tight">{{ __('Billing Ledger') }}</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">{{ __('Financial oversight of platform licensing agreements.') }}</p>
            </div>
            <div class="premium-card px-8 py-4 flex flex-col items-end border-l-4 border-emerald-500">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">{{ __('Total Revenue') }}</span>
                <span class="text-2xl font-bold text-slate-900 dark:text-white">{{ number_format($totalRevenue, 0) }} <span class="text-emerald-500 text-xs ml-1">EGP</span></span>
            </div>
        </div>

        <!-- Filters -->
        <div class="premium-card p-4 bg-white dark:bg-slate-900 shadow-sm">
            <form action="{{ route('admin.platform.subscriptions') }}" method="GET" class="grid grid-cols-1 md:grid-cols-6 gap-4">
                <div class="relative md:col-span-2">
                    <div class="absolute inset-y-0 left-3 flex items-center text-slate-500">
                        <i data-lucide="search" class="w-4 h-4"></i>
                    </div>
                    <input type="text" name="search" value="{{ request('search') }}"
                        class="w-full pl-10 pr-4 py-3 bg-slate-50 dark:bg-slate-800 border-none rounded-xl text-xs font-semibold focus:ring-2 focus:ring-indigo-500 text-slate-900 dark:text-white transition-premium"
                        placeholder="{{ __('Teacher name or email...') }}">
                </div>

                <select name="plan_id" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border-none rounded-xl text-xs font-semibold text-slate-900 dark:text-white appearance-none focus:ring-2 focus:ring-indigo-500 transition-premium">
                    <option value="">{{ __('All Plans') }}</option>
                    @foreach($plans as $plan)
                        <option value="{{ $plan->id }}" @selected(request('plan_id') == $plan->id)>{{ $plan->name }}</option>
                    @endforeach
                </select>

                <select name="status" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border-none rounded-xl text-xs font-semibold text-slate-900 dark:text-white appearance-none focus:ring-2 focus:ring-indigo-500 transition-premium">
                    <option value="">{{ __('All Statuses') }}</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status }}" @selected(request('status') == $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>

                <input type="{{ request('date_from') ? 'date' : 'text' }}" name="date_from" value="{{ request('date_from') }}"
                    onfocus="(this.type='date')" onblur="if(!this.value)this.type='text'"
                    placeholder="{{ __('Date') }}"
                    class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border-none rounded-xl text-xs font-semibold text-slate-900 dark:text-white focus:ring-2 focus:ring-indigo-500 transition-premium">

                <div class="flex gap-2">
                    <button type="submit" class="flex-1 h-[46px] bg-indigo-600 text-white rounded-xl font-bold text-[10px] uppercase tracking-wider hover:bg-indigo-700 transition-premium shadow-md">
                        {{ __('Filter') }}
                    </button>
                    @if(request()->anyFilled(['search', 'plan_id', 'status', 'date_from']))
                        <a href="{{ route('admin.platform.subscriptions') }}" class="h-[46px] w-[46px] flex items-center justify-center bg-slate-100 dark:bg-slate-800 text-slate-500 rounded-xl hover:bg-slate-200 transition-premium">
                            <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Subscriptions List -->
        <div class="space-y-4">
            <!-- Mobile Cards (Visible on Mobile Only) -->
            <div class="grid grid-cols-1 gap-4 md:hidden">
                @forelse($subscriptions as $sub)
                    <div class="premium-card p-5 space-y-4 bg-white">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-black text-lg">
                                    {{ substr($sub->user->name, 0, 1) }}
                                </div>
                                <div>
                                    <h3 class="font-black text-slate-900 leading-tight">{{ $sub->user->name }}</h3>
                                    <p class="text-[10px] font-bold text-slate-400 mt-1">{{ $sub->user->email }}</p>
                                </div>
                            </div>
                            @php
                                $statusStyle = match($sub->status) {
                                    'paid' => 'bg-emerald-100 text-emerald-600 border-emerald-200',
                                    'pending' => 'bg-amber-100 text-amber-600 border-amber-200',
                                    'failed' => 'bg-rose-100 text-rose-600 border-rose-200',
                                    default => 'bg-slate-100 text-slate-600 border-slate-200'
                                };
                            @endphp
                            <span class="px-2.5 py-1 rounded-full text-[9px] font-black uppercase tracking-wider border {{ $statusStyle }}">
                                {{ __($sub->status) }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-3 py-3 border-y border-slate-50">
                            <div>
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">{{ __('Plan') }}</span>
                                <span class="text-xs font-black text-indigo-600">{{ $sub->plan->name }}</span>
                            </div>
                            <div>
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">{{ __('Amount') }}</span>
                                <span class="text-xs font-black text-emerald-600">{{ number_format($sub->amount) }} EGP</span>
                            </div>
                            <div>
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">{{ __('Method') }}</span>
                                <span class="text-xs font-black text-slate-900">{{ $sub->method === 'instapay' ? 'InstaPay' : ($sub->method === 'vodafone_cash' ? 'Vodafone Cash' : ucfirst($sub->method)) }}</span>
                                @if($sub->sender_reference)
                                    <span class="block text-[10px] text-slate-400 mt-0.5">{{ $sub->sender_reference }}</span>
                                @endif
                            </div>
                            <div>
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">{{ __('Expiry') }}</span>
                                <span class="text-xs font-black text-rose-600">{{ $sub->ended_at?->format('d/m/Y') ?? 'N/A' }}</span>
                            </div>
                        </div>

                        @if($sub->receipt_path || $sub->status === 'pending')
                            <div class="flex flex-wrap gap-2">
                                @if($sub->receipt_path)
                                    <a href="{{ route('admin.platform.subscriptions.receipt', $sub) }}" target="_blank" class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-xl bg-slate-100 px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-200">
                                        <i data-lucide="image" class="w-3.5 h-3.5"></i>
                                        {{ __('Receipt') }}
                                    </a>
                                @endif
                                @if($sub->status === 'pending')
                                    <form action="{{ route('admin.platform.subscriptions.approve', $sub) }}" method="POST" class="flex-1" onsubmit="return confirm('{{ __('Activate this teacher account?') }}')">
                                        @csrf
                                        <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-2 text-xs font-bold text-white hover:bg-emerald-700">
                                            <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                            {{ __('Activate') }}
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.platform.subscriptions.reject', $sub) }}" method="POST" class="flex-1" onsubmit="return confirm('{{ __('Reject this subscription?') }}')">
                                        @csrf
                                        <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-rose-600 px-3 py-2 text-xs font-bold text-white hover:bg-rose-700">
                                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                            {{ __('Reject') }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endif

                        <div class="flex items-center justify-between pt-1">
                            <span class="text-[10px] font-bold text-slate-400">ID: #{{ $sub->id }}</span>
                            <span class="text-[10px] font-bold text-slate-400">{{ $sub->created_at->format('M d, Y H:i') }}</span>
                        </div>
                    </div>
                @empty
                    <div class="premium-card p-10 text-center bg-white">
                        <p class="text-slate-400 text-sm font-bold">{{ __('No transactions found.') }}</p>
                    </div>
                @endforelse
            </div>

            <!-- Desktop Table (Visible on Desktop Only) -->
            <div class="hidden md:block premium-card overflow-hidden bg-white">
                <div class="overflow-x-auto w-full">
                    <table class="min-w-[1100px] w-full text-left border-collapse">
                        <thead class="bg-slate-50 text-slate-500 border-b border-slate-100">
                            <tr>
                                <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider">{{ __('Instructor') }}</th>
                                <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider">{{ __('Plan') }}</th>
                                <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Amount') }}</th>
                                <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Status') }}</th>
                                <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Method') }}</th>
                                <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Receipt / Action') }}</th>
                                <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Validity') }}</th>
                                <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider text-right">{{ __('Date') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            @foreach($subscriptions as $sub)
                                <tr class="hover:bg-slate-50 transition-premium">
                                    <td class="px-8 py-5">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold text-sm shadow-sm">
                                                {{ substr($sub->user->name, 0, 1) }}
                                            </div>
                                            <div>
                                                <p class="text-sm font-bold text-slate-900 leading-tight">{{ $sub->user->name }}</p>
                                                <p class="text-[11px] text-slate-400 mt-0.5">{{ $sub->user->email }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-5">
                                        <div class="flex flex-col">
                                            <span class="text-xs font-bold text-indigo-600">{{ $sub->plan->name }}</span>
                                            <span class="text-[9px] text-slate-400 uppercase tracking-tighter mt-1 font-medium">ID: #{{ $sub->id }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-5 text-center">
                                        <span class="text-sm font-black text-slate-900">{{ number_format($sub->amount, 0) }} <span class="text-[9px] text-slate-400">EGP</span></span>
                                    </td>
                                    <td class="px-6 py-5 text-center">
                                        @php
                                            $statusStyle = match($sub->status) {
                                                'paid' => 'bg-emerald-100 text-emerald-600 border-emerald-200',
                                                'pending' => 'bg-amber-100 text-amber-600 border-amber-200',
                                                'failed' => 'bg-rose-100 text-rose-600 border-rose-200',
                                                default => 'bg-slate-100 text-slate-600 border-slate-200'
                                            };
                                        @endphp
                                        <span class="px-2.5 py-1 rounded-full text-[9px] font-black uppercase tracking-wider border {{ $statusStyle }}">
                                            {{ __($sub->status) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-5 text-center">
                                        <span class="px-3 py-1 rounded-full text-[9px] font-bold uppercase tracking-wider border border-slate-100 bg-slate-50 text-slate-600">
                                            {{ $sub->method === 'instapay' ? 'InstaPay' : ($sub->method === 'vodafone_cash' ? 'Vodafone Cash' : $sub->method) }}
                                        </span>
                                        @if($sub->sender_reference)
                                            <p class="text-[10px] text-slate-400 mt-1">{{ $sub->sender_reference }}</p>
                                        @endif
                                    </td>
                                    <td class="px-6 py-5 text-center">
                                        <div class="flex flex-wrap items-center justify-center gap-1.5">
                                            @if($sub->receipt_path)
                                                <a href="{{ route('admin.platform.subscriptions.receipt', $sub) }}" target="_blank" class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1.5 text-[10px] font-bold text-slate-700 hover:bg-slate-200">
                                                    <i data-lucide="image" class="w-3 h-3"></i>
                                                    {{ __('View') }}
                                                </a>
                                            @endif
                                            @if($sub->status === 'pending')
                                                <form action="{{ route('admin.platform.subscriptions.approve', $sub) }}" method="POST" onsubmit="return confirm('{{ __('Activate this teacher account?') }}')">
                                                    @csrf
                                                    <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1.5 text-[10px] font-bold text-white hover:bg-emerald-700">
                                                        <i data-lucide="check" class="w-3 h-3"></i>
                                                        {{ __('Activate') }}
                                                    </button>
                                                </form>
                                                <form action="{{ route('admin.platform.subscriptions.reject', $sub) }}" method="POST" onsubmit="return confirm('{{ __('Reject this subscription?') }}')">
                                                    @csrf
                                                    <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-rose-600 px-2.5 py-1.5 text-[10px] font-bold text-white hover:bg-rose-700">
                                                        <i data-lucide="x" class="w-3 h-3"></i>
                                                        {{ __('Reject') }}
                                                    </button>
                                                </form>
                                            @elseif(!$sub->receipt_path)
                                                <span class="text-[10px] text-slate-400">—</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-5 text-center">
                                        <span class="text-[10px] font-black text-rose-600 bg-rose-50 px-2 py-1 rounded-lg">{{ $sub->ended_at?->format('d/m/Y') ?? 'N/A' }}</span>
                                    </td>
                                    <td class="px-8 py-5 text-right">
                                        <div class="flex flex-col items-end">
                                            <span class="text-sm font-bold text-slate-900">{{ $sub->created_at->format('M d, Y') }}</span>
                                            <span class="text-[9px] text-slate-400 mt-1 uppercase font-medium">{{ $sub->created_at->format('H:i') }}</span>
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
                {{ $subscriptions->links() }}
            </div>
        </div>
    </div>
@endsection
