@extends('layouts.admin')

@section('content')
<div class="space-y-10 animate-in fade-in duration-500">
    
    <!-- Dashboard Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <h1 class="text-3xl font-bold text-slate-900 dark:text-white tracking-tight">{{ __('Dashboard Overview') }}</h1>
            <p class="text-sm text-slate-600 dark:text-slate-400 mt-1">{{ __('Monitor platform activity and instructor metrics.') }}</p>
        </div>
        <a href="{{ route('admin.announcements.index') }}" class="flex items-center gap-2 px-6 py-3 bg-indigo-600 text-white rounded-xl text-sm font-semibold shadow-lg shadow-indigo-500/20 hover:bg-indigo-700 transition-premium">
            <i data-lucide="megaphone" class="w-4 h-4"></i>
            {{ __('Create Broadcast') }}
        </a>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-6 gap-4 sm:gap-6">
        <!-- New Teachers -->
        <div class="premium-card p-6 flex items-center gap-4 hover-lift bg-white">
            <div class="w-12 h-12 bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 rounded-xl flex items-center justify-center">
                <i data-lucide="user-plus" class="w-6 h-6"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Teachers') }}</p>
                <div class="flex items-baseline gap-2">
                    <span class="text-2xl font-bold text-slate-900 dark:text-white">{{ number_format($teachersCount) }}</span>
                </div>
            </div>
        </div>

        <!-- Subjects -->
        <div class="premium-card p-6 flex items-center gap-4 hover-lift bg-white">
            <div class="w-12 h-12 bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 rounded-xl flex items-center justify-center">
                <i data-lucide="book" class="w-6 h-6"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Subjects') }}</p>
                <p class="text-2xl font-bold text-slate-900 dark:text-white">{{ number_format($subjectsCount) }}</p>
            </div>
        </div>

        <!-- Playlists -->
        <div class="premium-card p-6 flex items-center gap-4 hover-lift bg-white">
            <div class="w-12 h-12 bg-blue-50 dark:bg-blue-500/10 text-blue-600 dark:text-blue-400 rounded-xl flex items-center justify-center">
                <i data-lucide="layers" class="w-6 h-6"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Playlists') }}</p>
                <p class="text-2xl font-bold text-slate-900 dark:text-white">{{ number_format($playlistsCount) }}</p>
            </div>
        </div>

        <!-- Video Views -->
        <div class="premium-card p-6 flex items-center gap-4 hover-lift bg-white border-b-4 border-rose-500">
            <div class="w-12 h-12 bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 rounded-xl flex items-center justify-center">
                <i data-lucide="play-circle" class="w-6 h-6"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Video Views') }}</p>
                <p class="text-2xl font-bold text-slate-900 dark:text-white">{{ number_format($videoViewsCount) }}</p>
            </div>
        </div>

        <!-- Total Students -->
        <div class="premium-card p-6 flex items-center gap-4 hover-lift bg-white">
            <div class="w-12 h-12 bg-amber-50 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400 rounded-xl flex items-center justify-center">
                <i data-lucide="users" class="w-6 h-6"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Students') }}</p>
                <p class="text-2xl font-bold text-slate-900 dark:text-white">{{ number_format($studentsCount) }}</p>
            </div>
        </div>

        <!-- Live Status -->
        <div class="premium-card p-6 flex items-center gap-4 hover-lift bg-white">
            <div class="w-12 h-12 bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 rounded-xl flex items-center justify-center">
                <i data-lucide="activity" class="w-6 h-6"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Taking Quizzes Now') }}</p>
                <div class="flex items-baseline gap-2">
                    <span class="text-2xl font-bold text-slate-900 dark:text-white">{{ number_format($liveStudentsCount) }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Grid Content -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Left Column (2/3) -->
        <div class="lg:col-span-2 space-y-8">
            <!-- Broadcast Banner -->
            @if($activeAnnouncement)
                <div class="bg-gradient-to-br from-indigo-600 to-violet-700 rounded-[1.5rem] p-5 sm:p-8 text-white relative overflow-hidden shadow-xl shadow-indigo-200 dark:shadow-none group">
                    <div class="relative z-10">
                        <div class="flex items-center gap-2 mb-4">
                            <span class="px-2.5 py-1 bg-white/20 rounded-lg text-[10px] font-bold uppercase tracking-wider">{{ __('Live Broadcast') }}</span>
                        </div>
                        <h2 class="text-2xl font-bold mb-2">"{{ $activeAnnouncement['message'] }}"</h2>
                        <div class="mt-6 flex items-center gap-4 text-[11px] font-bold text-indigo-100">
                            <span class="flex items-center gap-1.5"><i data-lucide="target" class="w-3.5 h-3.5"></i> {{ __(ucfirst($activeAnnouncement['target_type'])) }}</span>
                            @if(!empty($activeAnnouncement['created_at_formatted']))
                                <span class="w-1 h-1 bg-indigo-300 rounded-full"></span>
                                <span>{{ $activeAnnouncement['created_at_formatted'] }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="absolute top-[-20%] end-[-10%] w-64 h-64 bg-white/10 rounded-full blur-3xl group-hover:scale-110 transition-premium duration-1000"></div>
                </div>
            @else
                <div class="bg-slate-900 rounded-[1.5rem] p-5 sm:p-8 text-white relative overflow-hidden">
                    <div class="relative z-10 max-w-md">
                        <h2 class="text-xl font-bold mb-2">{{ __('Platform Broadcasts') }}</h2>
                        <p class="text-slate-400 text-sm mb-6">{{ __('No active global announcements. Use broadcasts to reach specific user groups.') }}</p>
                        <a href="{{ route('admin.announcements.index') }}" class="inline-flex items-center gap-2 px-6 py-2.5 bg-indigo-600 text-white rounded-xl text-xs font-bold hover:bg-indigo-700 transition-premium shadow-lg shadow-indigo-500/20">
                            <i data-lucide="plus-circle" class="w-4 h-4"></i>
                            {{ __('New Broadcast') }}
                        </a>
                    </div>
                </div>
            @endif

            <!-- Recent Activity List -->
            <div class="premium-card overflow-hidden bg-white">
                <div class="px-4 sm:px-8 py-5 sm:py-6 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                    <h2 class="font-bold text-slate-900 dark:text-white">{{ __('Recent Instructors') }}</h2>
                    <a href="{{ route('admin.teachers.index') }}" class="shrink-0 text-[10px] font-bold text-indigo-600 uppercase tracking-widest hover:underline">{{ __('View All') }}</a>
                </div>
                <div class="divide-y divide-slate-50 dark:divide-slate-800">
                    @forelse($recentTeachers as $teacher)
                        <div class="px-4 sm:px-8 py-4 flex items-center justify-between gap-3 hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-premium group">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 shrink-0 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 flex items-center justify-center font-bold text-sm group-hover:bg-indigo-600 group-hover:text-white transition-premium">
                                    {{ mb_strtoupper(mb_substr($teacher->name, 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-slate-900 dark:text-white group-hover:text-indigo-600 transition-premium truncate">{{ $teacher->name }}</p>
                                    <p class="text-[10px] text-slate-500 dark:text-slate-400 truncate">{{ $teacher->email }}</p>
                                </div>
                            </div>
                            <div class="text-end shrink-0">
                                <span class="inline-block px-3 py-1 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 rounded-full text-[10px] font-bold uppercase">
                                    {{ $teacher->plan->name ?? __('Standard') }}
                                </span>
                                <p class="text-[9px] text-slate-400 mt-1">{{ $teacher->created_at->diffForHumans() }}</p>
                            </div>
                        </div>
                    @empty
                        <div class="p-8 sm:p-12 text-center text-sm text-slate-500 font-medium">{{ __('No instructors registered yet.') }}</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Right Column (1/3) -->
        <div class="space-y-8">
            <!-- Health Card -->
            <div class="premium-card p-6 bg-white">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white mb-6 flex items-center gap-2">
                    <i data-lucide="shield-check" class="w-4 h-4 text-emerald-500"></i>
                    {{ __('System Health') }}
                </h2>
                <div class="space-y-6">
                    <div>
                        <div class="flex justify-between text-[11px] font-bold text-slate-500 dark:text-slate-400 mb-2 uppercase tracking-wider">
                            <span>{{ __('Available Plans') }}</span>
                            <span class="text-slate-900 dark:text-slate-200">{{ $activePlansCount }} / {{ $plansCount }}</span>
                        </div>
                        <div class="h-1.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                            <div class="h-full bg-indigo-500" style="width: {{ $plansCount > 0 ? ($activePlansCount/$plansCount)*100 : 0 }}%"></div>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="p-4 bg-slate-50 dark:bg-slate-800/50 rounded-xl border border-slate-100 dark:border-slate-700/50">
                            <p class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Sessions') }}</p>
                            <p class="text-lg font-bold text-slate-900 dark:text-white mt-1">{{ number_format($sessionsCount) }}</p>
                        </div>
                        <div class="p-4 bg-slate-50 dark:bg-slate-800/50 rounded-xl border border-slate-100 dark:border-slate-700/50">
                            <p class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Network') }}</p>
                            <p class="text-lg font-bold {{ $networkColorClass }} mt-1">{{ $networkLabel }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions Card -->
            <div class="premium-card p-6 bg-white overflow-hidden relative group border-t-4 border-indigo-500">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white mb-6 flex items-center gap-2">
                    <i data-lucide="zap" class="w-4 h-4 text-amber-500"></i>
                    {{ __('Quick Shortcuts') }}
                </h2>
                <div class="grid grid-cols-2 gap-3 relative z-10">
                    <a href="{{ route('admin.teachers.create') }}" class="p-4 bg-indigo-50 hover:bg-indigo-600 rounded-xl text-center transition-all duration-300 group/btn border border-indigo-100 hover:border-indigo-600">
                        <i data-lucide="user-plus" class="w-5 h-5 mx-auto mb-2 text-indigo-600 group-hover/btn:text-white group-hover/btn:scale-110 transition-premium"></i>
                        <span class="text-[9px] font-bold text-indigo-600 group-hover/btn:text-white uppercase tracking-wider">+ {{ __('Teacher') }}</span>
                    </a>
                    <a href="{{ route('admin.plans.index') }}" class="p-4 bg-amber-50 hover:bg-amber-500 rounded-xl text-center transition-all duration-300 group/btn border border-amber-100 hover:border-amber-500">
                        <i data-lucide="credit-card" class="w-5 h-5 mx-auto mb-2 text-amber-600 group-hover/btn:text-white group-hover/btn:scale-110 transition-premium"></i>
                        <span class="text-[9px] font-bold text-amber-600 group-hover/btn:text-white uppercase tracking-wider">{{ __('Plans') }}</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
