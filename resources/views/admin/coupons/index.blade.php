@extends('layouts.admin')

@section('content')
    <div class="space-y-8 animate-in fade-in duration-500">
        <div class="flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
            <div>
                <h1 class="text-3xl font-bold text-slate-900 dark:text-white tracking-tight">{{ __('Coupons') }}</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">{{ __('Create discount codes for teacher subscriptions with one-use-per-teacher protection and total redemption limits.') }}</p>
            </div>
            <a href="{{ route('admin.coupons.create') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-xs font-bold uppercase tracking-wider text-white shadow-lg shadow-indigo-500/20 transition hover:bg-indigo-700">
                <i data-lucide="ticket-plus" class="h-4 w-4"></i>
                {{ __('Add Coupon') }}
            </a>
        </div>

        <div class="premium-card overflow-hidden bg-white">
            <div class="responsive-table-container overflow-x-auto">
                <table class="min-w-[900px] w-full text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-slate-800/50 text-slate-500 border-b border-slate-100 dark:border-slate-800">
                        <tr>
                            <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider">{{ __('Coupon') }}</th>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Discount') }}</th>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Usage') }}</th>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Expiry') }}</th>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Status') }}</th>
                            <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @forelse ($coupons as $coupon)
                            <tr class="hover:bg-slate-50 transition-premium">
                                <td class="px-8 py-5">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300">
                                            <i data-lucide="ticket" class="h-5 w-5"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm font-bold text-slate-900 dark:text-white">{{ $coupon->name }}</p>
                                            <p class="mt-1 text-[11px] font-black uppercase tracking-[0.18em] text-indigo-600 dark:text-indigo-300">{{ $coupon->code }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-5 text-center">
                                    <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-black text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300">
                                        {{ rtrim(rtrim(number_format($coupon->discount_percentage, 1), '0'), '.') }}%
                                    </span>
                                </td>
                                <td class="px-6 py-5 text-center">
                                    <div class="text-sm font-black text-slate-900 dark:text-white">{{ $coupon->successfulRedemptionsCount() }} / {{ $coupon->max_redemptions }}</div>
                                    <div class="text-[11px] text-slate-400">{{ __('One use per teacher') }}</div>
                                </td>
                                <td class="px-6 py-5 text-center">
                                    <div class="text-sm font-bold text-slate-900 dark:text-white">{{ $coupon->expires_at?->format('M d, Y') ?? __('No expiry') }}</div>
                                </td>
                                <td class="px-6 py-5 text-center">
                                    <span class="px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $coupon->isActive() ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-300' }}">
                                        {{ $coupon->isActive() ? __('Active') : __('Inactive') }}
                                    </span>
                                </td>
                                <td class="px-8 py-5 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.coupons.edit', $coupon) }}" class="p-2 text-slate-400 hover:text-indigo-600 transition-colors" title="{{ __('Edit Coupon') }}">
                                            <i data-lucide="edit-3" class="h-4 w-4"></i>
                                        </a>
                                        <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-2 text-slate-400 hover:text-rose-600 transition-colors" title="{{ __('Delete Coupon') }}" onclick="return confirm('{{ __('Are you sure?') }}')">
                                                <i data-lucide="trash-2" class="h-4 w-4"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-8 py-20 text-center text-slate-400 text-sm font-medium">{{ __('No coupons created yet.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="bg-slate-50/50 dark:bg-slate-800/20 px-8 py-4 border-t border-slate-100 dark:border-slate-800">
                {{ $coupons->links() }}
            </div>
        </div>
    </div>
@endsection
