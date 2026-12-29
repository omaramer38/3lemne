@extends('layouts.admin')

@section('content')
    <div class="space-y-8 animate-in fade-in duration-500">

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="flex items-center gap-4">
                <a href="{{ route('admin.platform.playlists.index') }}"
                    class="p-2 bg-white border border-slate-200 rounded-xl text-slate-500 hover:text-indigo-600 transition-premium"
                    title="{{ __('Back to Playlists') }}">
                    <i data-lucide="arrow-left" class="w-5 h-5"></i>
                </a>
                <div>
                    <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">{{ $playlist->name }}</h1>
                    <p class="text-sm text-slate-600 dark:text-slate-400 mt-1">{{ __('Managing content for ') }} <span
                            class="font-bold text-indigo-600">{{ $playlist->subject->user->name }}</span></p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <form action="{{ route('admin.platform.playlists.toggle', $playlist) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                        class="px-6 py-3 rounded-xl font-bold text-sm transition-premium shadow-md {{ $playlist->is_active ? 'bg-rose-600 text-white hover:bg-rose-700' : 'bg-emerald-600 text-white hover:bg-emerald-700' }}">
                        @if($playlist->is_active)
                            <i data-lucide="shield-off" class="w-4 h-4 inline-block mr-2"></i> {{ __('Stop Playlist Access') }}
                        @else
                            <i data-lucide="shield-check" class="w-4 h-4 inline-block mr-2"></i>
                            {{ __('Restore Playlist Access') }}
                        @endif
                    </button>
                </form>
            </div>
        </div>

        @php
            $eligibleStudents = $playlist->eligibleStudents();
            $paidStudents = $playlist->students->where('pivot.has_paid', true)->values();
        @endphp

        <div class="grid gap-4 lg:grid-cols-5">
            <div class="premium-card bg-white p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('Price') }}</p>
                <p class="mt-3 text-lg font-bold text-slate-900">{{ number_format($playlist->price ?? 0) }} {{ __('EGP') }}
                </p>
            </div>
            <div class="premium-card bg-white p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('Added') }}</p>
                <p class="mt-3 text-lg font-bold text-slate-900">{{ $playlist->created_at->format('M d, Y') }}</p>
            </div>
            <div class="premium-card bg-white p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('Videos Count') }}</p>
                <p class="mt-3 text-lg font-bold text-slate-900">{{ $playlist->materials_count }}</p>
            </div>
            <div class="premium-card bg-white p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('Total Views') }}</p>
                <p class="mt-3 text-lg font-bold text-slate-900">{{ $playlist->views_count }}</p>
            </div>
            <div class="premium-card bg-white p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('Subscribed Students') }}</p>
                <p class="mt-3 text-lg font-bold text-indigo-600">{{ $playlist->students_count }}</p>
            </div>
        </div>

        <div class="grid gap-4 lg:grid-cols-4">
            <div class="premium-card bg-white p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Access Scope</p>
                <p class="mt-3 text-lg font-bold text-slate-900">{{ ucfirst($playlist->access_scope) }}</p>
            </div>
            <div class="premium-card bg-white p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Payment Mode</p>
                <p class="mt-3 text-lg font-bold text-slate-900">
                    {{ $playlist->requires_payment ? 'Playlist payment' : 'Monthly subscription' }}</p>
            </div>
            <div class="premium-card bg-white p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Eligible Students</p>
                <p class="mt-3 text-lg font-bold text-slate-900">{{ $eligibleStudents->count() }}</p>
            </div>
            <div class="premium-card bg-white p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Paid Students</p>
                <p class="mt-3 text-lg font-bold text-emerald-600">{{ $paidStudents->count() }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-[1.2fr_0.8fr]">
            <div class="premium-card bg-white p-6">
                <h3 class="font-bold text-slate-900">{{ __('Student Access Overview') }}</h3>
                <p class="mt-1 text-sm text-slate-500">
                    {{ __('Students who match this playlist scope and the ones already marked as paid.') }}</p>

                <div class="mt-5 space-y-3">
                    @forelse($eligibleStudents as $student)
                        <div class="flex items-center justify-between rounded-2xl border border-slate-200 px-4 py-3">
                            <div>
                                <p class="text-sm font-bold text-slate-900">{{ $student->full_name }}</p>
                                <p class="text-xs text-slate-500">{{ $student->phone }}</p>
                            </div>
                            <span
                                class="rounded-full px-3 py-1 text-[10px] font-bold uppercase {{ in_array($student->id, $paidStudents->pluck('id')->all()) ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                {{ in_array($student->id, $paidStudents->pluck('id')->all()) ? 'Paid' : 'Pending' }}
                            </span>
                        </div>
                    @empty
                        <div
                            class="rounded-2xl border border-dashed border-slate-300 px-4 py-8 text-center text-sm text-slate-500">
                            No students currently match this playlist scope.
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="premium-card bg-white p-6">
                <h3 class="font-bold text-slate-900">{{ __('Sharing & Targeting') }}</h3>
                <p class="mt-1 text-sm text-slate-500">
                    {{ __('The student can open the shared playlist link and verify access using the saved phone number.') }}
                </p>

                <div class="mt-5 rounded-2xl border border-slate-200 bg-slate-50 p-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Teacher</p>
                    <p class="mt-2 text-sm font-semibold text-slate-900">{{ $playlist->subject->user->name }}</p>
                </div>

                <div class="mt-4 rounded-2xl border border-slate-200 bg-slate-50 p-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Subject</p>
                    <p class="mt-2 text-sm font-semibold text-slate-900">{{ $playlist->subject->name }}</p>
                </div>

                @if($playlist->groups->isNotEmpty())
                    <div class="mt-4 rounded-2xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('Target Groups') }}</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach($playlist->groups as $group)
                                <span
                                    class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-slate-700 border border-slate-200">{{ $group->name }}</span>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="mt-4 rounded-2xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('Target Groups') }}</p>
                        <p class="mt-3 text-sm text-slate-700">{{ __('All groups') }}</p>
                    </div>
                @endif
            </div>
        </div>

        <div class="premium-card bg-white p-6">
            <div class="flex items-center justify-between gap-3 mb-4">
                <div>
                    <h3 class="font-bold text-slate-900">{{ __('Student Watchers') }}</h3>
                    <p class="mt-1 text-sm text-slate-500">{{ __('Who watched this playlist and how many times.') }}</p>
                </div>
            </div>

            <div class="responsive-table-container">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 text-slate-500 border-b border-slate-100">
                        <tr>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider">{{ __('Student') }}</th>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider">{{ __('Phone') }}</th>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider">{{ __('Group') }}</th>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">
                                {{ __('Views') }}</th>
                            <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider text-right">
                                {{ __('Last Watched') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @forelse($watchers as $watcher)
                            <tr class="hover:bg-slate-50 transition-premium">
                                <td class="px-6 py-5 text-sm font-bold text-slate-900">{{ $watcher->full_name }}</td>
                                <td class="px-6 py-5 text-sm text-slate-500">{{ $watcher->phone }}</td>
                                <td class="px-6 py-5 text-sm text-slate-500">{{ $watcher->group_name ?? __('Unknown') }}</td>
                                <td class="px-6 py-5 text-center text-slate-900 font-bold">{{ $watcher->views_count }}</td>
                                <td class="px-8 py-5 text-right text-sm text-slate-500">
                                    {{ \Carbon\Carbon::parse($watcher->last_watched_at)->format('M d, Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-slate-400 text-sm font-medium">
                                    {{ __('No watchers found yet for this playlist.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($watchers->hasPages())
                <div class="mt-4 pt-4 border-t border-slate-100 dark:border-slate-800">
                    {{ $watchers->links() }}
                </div>
            @endif
        </div>

        <!-- Playlist Content -->
        <div class="grid grid-cols-1 gap-6">
            <div class="premium-card bg-white">
                <div class="px-8 py-6 border-b border-slate-100">
                    <h3 class="font-bold text-slate-900">{{ __('Videos in this Playlist') }}</h3>
                </div>
                <div class="responsive-table-container">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-slate-50 text-slate-500 border-b border-slate-100">
                            <tr>
                                <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider">{{ __('Video Title') }}
                                </th>
                                <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">
                                    {{ __('Student Views') }}</th>
                                <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">
                                    {{ __('Access Status') }}</th>
                                <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider text-right">
                                    {{ __('Control') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            @forelse($playlist->materials as $video)
                                <tr class="hover:bg-slate-50 transition-premium">
                                    <td class="px-8 py-5">
                                        <div class="flex items-center gap-3">
                                            <div
                                                class="w-8 h-8 rounded-lg flex items-center justify-center bg-rose-50 text-rose-500">
                                                <i data-lucide="play-circle" class="w-4 h-4"></i>
                                            </div>
                                            <div>
                                                <p class="text-sm font-bold text-slate-900 leading-tight">{{ $video->name }}</p>
                                                <p class="text-[9px] text-slate-400 mt-1 uppercase tracking-tighter">
                                                    {{ __('Added on') }} {{ $video->created_at->format('M d, Y') }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-5 text-center">
                                        <div class="inline-flex flex-col items-center px-4 py-2 bg-slate-50 rounded-xl">
                                            <span
                                                class="text-lg font-bold text-slate-900">{{ $video->unique_views_count }}</span>
                                            <span
                                                class="text-[8px] text-slate-500 uppercase font-bold">{{ __('Unique Students') }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-5 text-center">
                                        <span
                                            class="px-2.5 py-1 rounded-full text-[9px] font-bold uppercase {{ $video->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                            {{ $video->is_active ? __('Live') : __('Access Denied') }}
                                        </span>
                                    </td>
                                    <td class="px-8 py-5 text-right">
                                        <form action="{{ route('admin.platform.materials.toggle', $video) }}" method="POST"
                                            class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                title="{{ $video->is_active ? __('Pause Video Access') : __('Resume Video Access') }}"
                                                class="p-2 rounded-lg {{ $video->is_active ? 'bg-rose-50 text-rose-600 hover:bg-rose-100' : 'bg-emerald-50 text-emerald-600 hover:bg-emerald-100' }} transition-premium">
                                                <i data-lucide="{{ $video->is_active ? 'pause' : 'play' }}" class="w-4 h-4"></i>
                                            </button>
                                        </form>
                                        <a href="{{ url('/v/' . $video->public_token) }}" target="_blank"
                                            title="{{ __('Open Public Video Link') }}"
                                            class="p-2 text-slate-400 hover:text-indigo-600 transition-premium">
                                            <i data-lucide="external-link" class="w-4 h-4"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-8 py-12 text-center text-slate-400 text-sm font-medium">
                                        {{ __('No videos in this playlist yet.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection