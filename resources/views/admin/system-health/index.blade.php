@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ __('System Health & Observability') }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('Live monitoring of system resources, queues, and Redis cache.') }}</p>
        </div>
        <div class="flex items-center gap-2">
            @php
                $isQuizPaused = app(\App\Services\SystemLoadMonitor::class)->isQuizPaused();
            @endphp

            @if($isQuizPaused)
                <form action="{{ route('admin.system-health.resume') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-500">
                        <i data-lucide="play" class="h-4 w-4"></i>
                        {{ __('Resume Quiz Entry') }}
                    </button>
                </form>
            @else
                <form action="{{ route('admin.system-health.pause') }}" method="POST" class="inline" onsubmit="return confirm('{{ __('Are you sure you want to pause all new quiz entries?') }}')">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-rose-500">
                        <i data-lucide="pause" class="h-4 w-4"></i>
                        {{ __('Pause Quiz Entry') }}
                    </button>
                </form>
            @endif

            <button id="btn-refresh" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-all hover:bg-indigo-500">
                <i data-lucide="refresh-cw" class="h-4 w-4"></i>
                {{ __('Refresh') }}
            </button>
        </div>
    </div>

    @php
        $statusColors = [
            'normal' => 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-400 dark:border-emerald-500/20',
            'high' => 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-500/10 dark:text-amber-400 dark:border-amber-500/20',
            'critical' => 'bg-rose-100 text-rose-800 border-rose-200 dark:bg-rose-500/10 dark:text-rose-400 dark:border-rose-500/20',
        ];
        $statusColor = $statusColors[$healthDto->status] ?? $statusColors['normal'];

        $guidance = [
            'normal' => __('System is stable.'),
            'high' => __('System under load, monitor closely.'),
            'critical' => __('System is under heavy load. Consider delaying quizzes or reducing traffic.'),
        ];
        $currentGuidance = $guidance[$healthDto->status] ?? $guidance['normal'];
    @endphp

    <div id="status-card" class="rounded-2xl border {{ $statusColor }} border p-5 shadow-sm transition-colors duration-300">
        <div class="flex items-center gap-3">
            <i data-lucide="activity" class="h-6 w-6"></i>
            <div>
                <h3 id="val-status" class="text-sm font-bold uppercase tracking-wider">{{ __('System Status:') }} {{ strtoupper($healthDto->status) }}</h3>
                <p id="val-guidance" class="mt-1 text-sm font-medium">{{ $currentGuidance }}</p>
                @if($healthDto->last_warning)
                    <p id="val-warning" class="mt-1 text-xs font-medium">{{ __('Last Warning:') }} {{ $healthDto->last_warning }}</p>
                @endif
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
        <!-- CPU Load -->
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-100 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400">
                    <i data-lucide="cpu" class="h-5 w-5"></i>
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ __('CPU Load (Estimated)') }}</p>
                    <p id="val-cpu" class="text-2xl font-bold text-slate-900 dark:text-white">{{ $healthDto->cpu }}%</p>
                </div>
            </div>
            <div class="mt-4 h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                <div id="bar-cpu" class="h-full bg-blue-500 transition-all duration-500" style="width: {{ min($healthDto->cpu, 100) }}%"></div>
            </div>
        </div>

        <!-- Redis Memory -->
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-purple-100 text-purple-600 dark:bg-purple-500/10 dark:text-purple-400">
                    <i data-lucide="database" class="h-5 w-5"></i>
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ __('Redis Memory') }}</p>
                    <p id="val-redis_memory" class="text-2xl font-bold text-slate-900 dark:text-white">{{ $healthDto->redis_memory }}%</p>
                </div>
            </div>
            <div class="mt-4 h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                <div id="bar-redis_memory" class="h-full bg-purple-500 transition-all duration-500" style="width: {{ min($healthDto->redis_memory, 100) }}%"></div>
            </div>
        </div>

        <!-- Queue Size -->
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-orange-100 text-orange-600 dark:bg-orange-500/10 dark:text-orange-400">
                    <i data-lucide="layers" class="h-5 w-5"></i>
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ __('Queue Length') }}</p>
                    <p id="val-queue_size" class="text-2xl font-bold text-slate-900 dark:text-white">{{ $healthDto->queue_size }}</p>
                </div>
            </div>
        </div>

        <!-- Redis Latency -->
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                    <i data-lucide="zap" class="h-5 w-5"></i>
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ __('Redis Latency') }}</p>
                    <p id="val-redis_latency" class="text-2xl font-bold text-slate-900 dark:text-white">{{ $healthDto->redis_latency }} ms</p>
                </div>
            </div>
        </div>

        <!-- Active Users (Sessions) -->
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-pink-100 text-pink-600 dark:bg-pink-500/10 dark:text-pink-400">
                    <i data-lucide="users" class="h-5 w-5"></i>
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ __('Active Sessions (5m)') }}</p>
                    <p id="val-active_users" class="text-2xl font-bold text-slate-900 dark:text-white">{{ $healthDto->active_users }}</p>
                </div>
            </div>
        </div>
        
        <!-- Cache Hit Ratio -->
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-100 text-teal-600 dark:bg-teal-500/10 dark:text-teal-400">
                    <i data-lucide="target" class="h-5 w-5"></i>
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ __('Cache Hit Ratio') }}</p>
                    <p id="val-cache_hit_ratio" class="text-2xl font-bold text-slate-900 dark:text-white">{{ $healthDto->cache_hit_ratio }}%</p>
                </div>
            </div>
            <div class="mt-4 h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                <div id="bar-cache_hit_ratio" class="h-full bg-teal-500 transition-all duration-500" style="width: {{ min($healthDto->cache_hit_ratio, 100) }}%"></div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const btnRefresh = document.getElementById('btn-refresh');
    const refreshIcon = btnRefresh.querySelector('i');
    
    // Translation guidance for JS mapping
    const guidanceMessages = {
        'normal': '{{ __("System is stable.") }}',
        'high': '{{ __("System under load, monitor closely.") }}',
        'critical': '{{ __("System is under heavy load. Consider delaying quizzes or reducing traffic.") }}'
    };

    const statusColorsMap = {
        'normal': 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-400 dark:border-emerald-500/20',
        'high': 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-500/10 dark:text-amber-400 dark:border-amber-500/20',
        'critical': 'bg-rose-100 text-rose-800 border-rose-200 dark:bg-rose-500/10 dark:text-rose-400 dark:border-rose-500/20',
    };

    btnRefresh.addEventListener('click', function() {
        // Prevent multiple clicks
        if (btnRefresh.disabled) return;
        
        btnRefresh.disabled = true;
        btnRefresh.classList.add('opacity-75');
        refreshIcon.classList.add('animate-spin');

        // Fetch new metrics lightly
        fetch('{{ route('admin.system-health') }}', {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            // Update Text Values
            document.getElementById('val-cpu').innerText = data.cpu + '%';
            document.getElementById('val-redis_memory').innerText = data.redis_memory + '%';
            document.getElementById('val-queue_size').innerText = data.queue_size;
            document.getElementById('val-redis_latency').innerText = data.redis_latency + ' ms';
            document.getElementById('val-active_users').innerText = data.active_users;
            document.getElementById('val-cache_hit_ratio').innerText = data.cache_hit_ratio + '%';
            
            // Update Progress Bars
            document.getElementById('bar-cpu').style.width = Math.min(data.cpu, 100) + '%';
            document.getElementById('bar-redis_memory').style.width = Math.min(data.redis_memory, 100) + '%';
            document.getElementById('bar-cache_hit_ratio').style.width = Math.min(data.cache_hit_ratio, 100) + '%';

            // Update Status & Guidance
            document.getElementById('val-status').innerText = '{{ __("System Status:") }} ' + data.status.toUpperCase();
            document.getElementById('val-guidance').innerText = guidanceMessages[data.status] || guidanceMessages['normal'];
            
            if(data.last_warning && document.getElementById('val-warning')) {
                document.getElementById('val-warning').innerText = '{{ __("Last Warning:") }} ' + data.last_warning;
            }

            // Update Status Box Color
            const statusCard = document.getElementById('status-card');
            statusCard.className = 'rounded-2xl border p-5 shadow-sm transition-colors duration-300 ' + (statusColorsMap[data.status] || statusColorsMap['normal']);
        })
        .catch(error => {
            console.error('Failed to fetch system health:', error);
            alert('{{ __("Failed to refresh system metrics. Please try again.") }}');
        })
        .finally(() => {
            // Reset button state
            btnRefresh.disabled = false;
            btnRefresh.classList.remove('opacity-75');
            refreshIcon.classList.remove('animate-spin');
        });
    });
});
</script>
@endsection
