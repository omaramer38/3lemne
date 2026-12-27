@extends('layouts.public-quiz')

@section('portal_label', app()->getLocale() === 'ar' ? 'بوابة الدروس' : __('Video Portal'))
@section('page_title', $material->name)

@section('content')
@php
    $isAr = app()->getLocale() === 'ar';
    $backUrl = $material->playlist
        ? route('student.playlists.show', $material->playlist)
        : (auth('student')->check() ? route('student.subjects.show', $material->subject_id) : route('student.login'));
    $backLabel = $material->playlist
        ? ($isAr ? 'العودة للقائمة' : __('Back to Playlist'))
        : ($isAr ? 'العودة للمادة' : __('Back to Subject'));
    $safeYoutubeId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $material->file_path) ?? '';
@endphp
<div class="space-y-6 pb-20">
    <!-- Breadcrumb & Title -->
    <div class="flex items-center justify-between">
        <a href="{{ $backUrl }}" class="group flex items-center gap-2 text-sm font-bold text-slate-400 transition-colors hover:text-white">
            <i data-lucide="{{ $isAr ? 'arrow-right' : 'arrow-left' }}" class="h-5 w-5 transition-transform {{ $isAr ? 'group-hover:translate-x-1' : 'group-hover:-translate-x-1' }}"></i>
            {{ $backLabel }}
        </a>
        <div class="flex items-center gap-2">
            <span class="h-2 w-2 rounded-full bg-rose-500 animate-pulse"></span>
            <span class="text-[10px] font-black uppercase tracking-widest text-rose-400">{{ $isAr ? 'بث محمي' : __('Secure Playback') }}</span>
        </div>
    </div>

    <!-- Video Container -->
    <div class="overflow-hidden rounded-[2.5rem] border border-white/10 bg-black shadow-2xl ring-1 ring-white/5 relative group">
        <div class="relative w-full pb-[56.25%]">
            @if ($material->isBunnyVideo() && !empty($signedEmbedUrl))
                <iframe
                    id="player"
                    class="absolute left-0 top-0 h-full w-full"
                    src="{{ $signedEmbedUrl }}"
                    loading="lazy"
                    title="{{ $material->name }}"
                    frameborder="0"
                    allow="accelerometer; gyroscope; encrypted-media; picture-in-picture"
                    allowfullscreen>
                </iframe>
            @else
                <iframe
                    id="player"
                    class="absolute left-0 top-0 h-full w-full"
                    src="https://www.youtube-nocookie.com/embed/{{ $safeYoutubeId }}?rel=0&modestbranding=1&showinfo=0&iv_load_policy=3&controls=1"
                    title="{{ $material->name }}"
                    frameborder="0"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    allowfullscreen>
                </iframe>

                <!-- Lightweight top overlay (blocks YouTube share/title link without blocking Fullscreen/Settings controls) -->
                <div class="absolute top-0 left-0 w-full h-[64px] z-10 bg-transparent"></div>
            @endif

            <!-- Anti-Copy Dynamic Watermark (Student Name + Phone) -->
            <div id="watermark" class="pointer-events-none absolute left-[10%] top-[10%] z-50 select-none rounded-lg bg-black/45 px-3 py-1.5 text-[11px] font-mono text-white/50 backdrop-blur-sm transition-all duration-[2000ms] ease-in-out">
                {{ $student->full_name }} • {{ $student->phone }}
            </div>
        </div>
        
        <div class="border-t border-white/10 bg-slate-900/90 p-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1">
                        @if ($material->isBunnyVideo())
                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/20 border border-emerald-500/30 px-2.5 py-0.5 text-[10px] font-black text-emerald-300">
                                <i data-lucide="shield-check" class="h-3 w-3"></i>
                                {{ __('بث مشفّر ومحمي') }}
                            </span>
                        @endif
                        @if (!empty($maxViews) && $maxViews > 0)
                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-500/20 border border-amber-500/30 px-2.5 py-0.5 text-[10px] font-black text-amber-300">
                                <i data-lucide="eye" class="h-3 w-3"></i>
                                {{ __('مشاهداتك:') }} {{ $usedViews ?? 1 }} / {{ $maxViews }}
                            </span>
                            @if (!empty($sessionWindowHours))
                                <span class="text-[11px] font-medium text-slate-400">
                                    ({{ __('العودة أو تحديث الصفحة خلال') }} {{ $sessionWindowHours }} {{ __('ساعات لا يُخصم') }})
                                </span>
                            @endif
                        @endif
                    </div>
                    <h1 class="text-2xl font-black text-white">{{ $material->name }}</h1>
                    <p class="mt-1 text-sm font-medium text-slate-400">
                        {{ $material->subject?->name }}@if($material->playlist) • {{ $material->playlist->name }}@endif
                    </p>
                </div>
                <div class="flex items-center gap-4 rounded-2xl bg-white/5 p-4 border border-white/5">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-500/20 text-emerald-400">
                        <i data-lucide="user-check" class="h-5 w-5"></i>
                    </div>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-widest text-slate-500">{{ $isAr ? 'طالب موثّق' : __('Verified Student') }}</p>
                        <p class="text-xs font-bold text-slate-200">{{ $student->full_name }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Security Warning -->
    <div class="rounded-2xl border border-rose-500/20 bg-rose-500/5 p-4 text-center text-xs font-medium text-rose-300">
        <i data-lucide="alert-triangle" class="inline-block h-3.5 w-3.5 me-1 -mt-0.5"></i>
        {{ $isAr ? 'هذا الفيديو محمي. مشاركة الرابط أو تصوير الشاشة يعرض حسابك للإغلاق التلقائي.' : __('This video is protected. Sharing or screen recording may result in account suspension.') }}
    </div>
</div>

<script>
    // Security layer
    document.addEventListener('contextmenu', e => e.preventDefault());
    document.addEventListener('keydown', e => {
        const key = (e.key || '').toUpperCase();
        if (key === 'F12' || (e.ctrlKey && e.shiftKey && ['I', 'J'].includes(key)) || (e.ctrlKey && key === 'U')) {
            e.preventDefault();
        }
    });

    // Moving Watermark
    const watermark = document.getElementById('watermark');
    if (watermark) {
        const moveWatermark = () => {
            const x = Math.floor(Math.random() * 60) + 10;
            const y = Math.floor(Math.random() * 60) + 10;
            watermark.style.left = `${x}%`;
            watermark.style.top = `${y}%`;
            watermark.style.opacity = (Math.random() * 0.4 + 0.2).toString();
        };
        setInterval(moveWatermark, 6000);
        moveWatermark();
    }
</script>

<style>
    .public-shell {
        background: radial-gradient(circle at top right, #1e1b4b, #0f172a, #020617);
    }
</style>
@endsection
