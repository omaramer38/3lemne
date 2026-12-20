@extends('layouts.public-quiz')

@section('content')
<div class="space-y-8 pb-20">
    <!-- Top Back Navigation -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        @if (empty($isPublicAccess))
            <a href="{{ route('student.subjects.show', $playlist->subject_id) }}"
                class="inline-flex items-center gap-2 rounded-2xl border border-white/10 bg-white/5 px-4 py-2.5 text-sm font-bold text-slate-200 transition hover:border-indigo-400/50 hover:bg-white/10 hover:text-white">
                <i data-lucide="arrow-right" class="h-4 w-4 ltr:rotate-180"></i>
                <span>{{ __('العودة للمادة') }}</span>
            </a>
            <a href="{{ route('student.dashboard') }}"
                class="inline-flex items-center gap-2 rounded-2xl border border-white/10 bg-white/5 px-4 py-2.5 text-xs font-bold text-slate-300 transition hover:bg-white/10 hover:text-white">
                <i data-lucide="layout-dashboard" class="h-4 w-4"></i>
                <span>{{ __('لوحة الطالب') }}</span>
            </a>
        @else
            <button type="button" onclick="window.history.length > 1 ? window.history.back() : window.location.href='{{ route('student.login') }}'"
                class="inline-flex items-center gap-2 rounded-2xl border border-white/10 bg-white/5 px-4 py-2.5 text-sm font-bold text-slate-200 transition hover:bg-white/10 hover:text-white">
                <i data-lucide="arrow-right" class="h-4 w-4 ltr:rotate-180"></i>
                <span>{{ __('رجوع') }}</span>
            </button>
        @endif
    </div>

    <!-- Playlist Header -->
    <div class="rounded-[2rem] border border-white/10 bg-white/5 p-8 shadow-2xl backdrop-blur">
        <div class="flex flex-col gap-6 lg:flex-row lg:items-start lg:justify-between">
            <div class="flex items-start gap-5">
                <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-lg">
                    <i data-lucide="folder-video" class="h-8 w-8"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2 text-xs font-black uppercase tracking-[0.2em] text-emerald-400">
                        <i data-lucide="shield-check" class="h-3 w-3"></i>
                        {{ __('Access Verified') }} • {{ $student->full_name }}
                    </div>
                    <h1 class="mt-2 text-3xl font-black text-white lg:text-4xl">{{ $playlist->name }}</h1>
                    <p class="mt-2 text-slate-300 font-medium">{{ $playlist->subject->name }}</p>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <div class="rounded-2xl border border-white/10 bg-slate-900/50 px-5 py-3 text-center">
                    <p class="text-[10px] uppercase tracking-widest text-slate-400">{{ __('Videos') }}</p>
                    <p class="mt-1 text-xl font-black text-white">{{ $playlist->materials->count() }}</p>
                </div>
                <div class="rounded-2xl border border-white/10 bg-slate-900/50 px-5 py-3 text-center">
                    <p class="text-[10px] uppercase tracking-widest text-slate-400">{{ __('Phone') }}</p>
                    <p class="mt-1 text-sm font-black text-slate-200">{{ $student->phone }}</p>
                </div>
            </div>
        </div>

        @if($playlist->description)
            <div class="mt-8 rounded-2xl border border-white/5 bg-slate-950/40 p-5 text-slate-300 leading-relaxed">
                {{ $playlist->description }}
            </div>
        @endif
    </div>

    <!-- Videos Grid -->
    <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
        @forelse($playlist->materials as $material)
            @php $isWatched = in_array($material->id, $watchedMaterialIds); @endphp
            <div class="group relative overflow-hidden rounded-[2rem] border {{ $isWatched ? 'border-emerald-500/30 bg-emerald-500/5' : 'border-white/10 bg-white/5' }} p-6 transition-all duration-300 hover:border-emerald-500/50 hover:bg-white/10 hover:shadow-2xl hover:shadow-emerald-500/10">
                <div class="flex items-start justify-between">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl {{ $material->isVideo() ? ($isWatched ? 'bg-emerald-500/20 text-emerald-400' : 'bg-rose-500/20 text-rose-400') : 'bg-sky-500/20 text-sky-400' }}">
                        <i data-lucide="{{ $material->isVideo() ? 'play' : 'file-text' }}" class="h-7 w-7"></i>
                    </div>
                    <div class="flex flex-col items-end gap-2">
                        @if($material->isVideo())
                            <div class="flex items-center gap-1.5 rounded-full bg-emerald-500/20 px-2.5 py-1 text-[10px] font-black uppercase tracking-widest text-emerald-400">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 {{ $isWatched ? '' : 'animate-pulse' }}"></span>
                                {{ $material->isBunnyVideo() ? __('فيديو محمي') : __('فيديو') }}
                            </div>
                        @endif
                        @if($isWatched)
                            <div class="flex items-center gap-1.5 rounded-full bg-green-500 px-2.5 py-1 text-[10px] font-black uppercase tracking-widest text-white shadow-lg shadow-green-500/20">
                                <i data-lucide="check-circle-2" class="h-3 w-3"></i>
                                {{ __('تمت المشاهدة') }}
                            </div>
                        @endif
                    </div>
                </div>

                <div class="mt-6">
                    <h3 class="text-xl font-bold text-white group-hover:text-emerald-400 transition-colors">{{ $material->name }}</h3>
                    <p class="mt-2 text-sm text-slate-400 line-clamp-2">
                        @if($isWatched)
                            {{ __('لقد شاهدت هذا الدرس بالفعل.') }}
                        @else
                            {{ $material->isVideo() ? __('شاهد وتابع شرح الدرس.') : __('تحميل ملفات ومرفقات الدرس.') }}
                        @endif
                    </p>
                </div>

                <div class="mt-8">
                    @if($material->isVideo())
                        <a href="{{ route('student.materials.watch', $material) }}" class="flex w-full items-center justify-center gap-2 rounded-2xl {{ $isWatched ? 'bg-emerald-500 text-white' : 'bg-white text-slate-900' }} px-6 py-4 text-sm font-black transition-all hover:bg-emerald-400 hover:scale-[1.02] active:scale-95">
                            <i data-lucide="{{ $isWatched ? 'refresh-cw' : 'play-circle' }}" class="h-5 w-5"></i>
                            {{ $isWatched ? __('مشاهدة مرة أخرى') : __('مشاهدة الآن') }}
                        </a>
                    @else
                        <a href="{{ asset('storage/' . $material->file_path) }}" download class="flex w-full items-center justify-center gap-2 rounded-2xl bg-white/10 px-6 py-4 text-sm font-black text-white transition-all hover:bg-white/20">
                            <i data-lucide="download" class="h-5 w-5"></i>
                            {{ __('Download') }}
                        </a>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-full py-20 text-center">
                <div class="mx-auto h-20 w-20 flex items-center justify-center rounded-3xl bg-white/5 text-slate-500">
                    <i data-lucide="video-off" class="h-10 w-10"></i>
                </div>
                <h3 class="mt-6 text-xl font-bold text-white">{{ __('No videos yet') }}</h3>
                <p class="mt-2 text-slate-400">{{ __('Check back later for new content.') }}</p>
            </div>
        @endforelse
    </div>
</div>

<style>
    .public-shell {
        background: radial-gradient(circle at top right, #1e1b4b, #0f172a, #020617);
    }
</style>
@endsection
