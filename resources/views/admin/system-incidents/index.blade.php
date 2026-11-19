@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ __('Smart Incident Summaries') }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('Automated reports explaining system overloads and fail-safe triggers.') }}</p>
        </div>
    </div>

    <div class="relative border-l-2 border-slate-200 dark:border-slate-800 ml-3 md:ml-6 mt-8 space-y-8">
        @forelse($incidents as $incident)
            @php
                $color = match($incident->severity) {
                    'critical' => 'text-rose-600 bg-rose-100 border-rose-200 dark:bg-rose-500/10 dark:text-rose-400 dark:border-rose-500/20',
                    'fail-safe' => 'text-purple-600 bg-purple-100 border-purple-200 dark:bg-purple-500/10 dark:text-purple-400 dark:border-purple-500/20',
                    default => 'text-amber-600 bg-amber-100 border-amber-200 dark:bg-amber-500/10 dark:text-amber-400 dark:border-amber-500/20',
                };
                
                $icon = match($incident->severity) {
                    'critical' => 'alert-triangle',
                    'fail-safe' => 'shield-alert',
                    default => 'alert-circle',
                };
            @endphp

            <div class="relative pl-8 md:pl-10">
                <!-- Timeline Dot -->
                <div class="absolute -left-[17px] md:-left-[21px] top-4 flex h-8 w-8 md:h-10 md:w-10 items-center justify-center rounded-full bg-white dark:bg-slate-950 border-4 border-white dark:border-slate-950">
                    <div class="flex h-full w-full items-center justify-center rounded-full {{ $color }} border">
                        <i data-lucide="{{ $icon }}" class="h-3 w-3 md:h-4 md:w-4"></i>
                    </div>
                </div>

                <!-- Incident Card -->
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900 overflow-hidden transition-all hover:shadow-md">
                    <div class="p-5">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-4 mb-4">
                            <div>
                                <h3 class="text-lg font-bold text-slate-900 dark:text-white">{{ __($incident->title) }}</h3>
                                <div class="flex items-center gap-3 mt-1">
                                    <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium {{ $color }}">
                                        {{ strtoupper(__($incident->severity)) }}
                                    </span>
                                    <span class="text-xs text-slate-500 flex items-center gap-1">
                                        <i data-lucide="clock" class="h-3 w-3"></i>
                                        {{ $incident->created_at->format('Y-m-d H:i:s') }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <div>
                                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('The Impact') }}</h4>
                                <p class="text-sm font-medium text-slate-800 dark:text-slate-200">{{ __($incident->impact) }}</p>
                            </div>

                            <details class="group border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                                <summary class="flex cursor-pointer items-center justify-between p-4 text-sm font-medium text-slate-900 dark:text-white select-none hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors rounded-xl group-open:rounded-b-none">
                                    {{ __('View Technical Details & Resolution') }}
                                    <span class="transition duration-300 group-open:rotate-180">
                                        <i data-lucide="chevron-down" class="h-4 w-4 text-slate-500"></i>
                                    </span>
                                </summary>
                                <div class="border-t border-slate-200 dark:border-slate-800 p-4 text-sm text-slate-600 dark:text-slate-400 space-y-4">
                                    <div>
                                        <span class="font-semibold block text-slate-700 dark:text-slate-300 mb-1">{{ __('Root Cause:') }}</span>
                                        <code class="block rounded-lg bg-slate-100 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 p-3 text-xs font-mono text-pink-600 dark:text-pink-400">{{ $incident->cause }}</code>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div class="rounded-lg bg-indigo-50 dark:bg-indigo-500/10 p-3 border border-indigo-100 dark:border-indigo-500/20">
                                            <span class="font-semibold block text-indigo-900 dark:text-indigo-300 mb-1 flex items-center gap-1"><i data-lucide="cpu" class="h-3 w-3"></i> {{ __('System Response:') }}</span>
                                            <span class="text-indigo-800 dark:text-indigo-400">{{ __($incident->system_response) }}</span>
                                        </div>
                                        <div class="rounded-lg bg-emerald-50 dark:bg-emerald-500/10 p-3 border border-emerald-100 dark:border-emerald-500/20">
                                            <span class="font-semibold block text-emerald-900 dark:text-emerald-300 mb-1 flex items-center gap-1"><i data-lucide="check-circle-2" class="h-3 w-3"></i> {{ __('Outcome:') }}</span>
                                            <span class="text-emerald-800 dark:text-emerald-400">{{ __($incident->final_outcome) }}</span>
                                        </div>
                                    </div>
                                </div>
                            </details>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="pl-8 md:pl-10">
                <div class="rounded-2xl border border-slate-200 border-dashed bg-slate-50 p-12 text-center dark:border-slate-800 dark:bg-slate-900/50">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100 dark:bg-emerald-500/10">
                        <i data-lucide="check-circle" class="h-6 w-6 text-emerald-600 dark:text-emerald-400"></i>
                    </div>
                    <h3 class="mt-4 text-sm font-semibold text-slate-900 dark:text-white">{{ __('No Incidents Recorded') }}</h3>
                    <p class="mt-2 text-sm text-slate-500">{{ __('The system is running smoothly without any critical events.') }}</p>
                </div>
            </div>
        @endforelse
    </div>

    <div class="mt-6">
        {{ $incidents->links() }}
    </div>
</div>
@endsection
