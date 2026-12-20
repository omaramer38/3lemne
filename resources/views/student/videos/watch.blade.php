@extends('layouts.public-quiz')

@section('content')
<div class="space-y-6 pb-20">
    <!-- Breadcrumb & Title -->
    <div class="flex items-center justify-between">
        <a href="{{ $material->playlist ? route('student.playlists.show', $material->playlist) : '#' }}" class="group flex items-center gap-2 text-sm font-bold text-slate-400 transition-colors hover:text-white">
            <i data-lucide="arrow-left" class="h-5 w-5 transition-transform group-hover:-translate-x-1 rtl:group-hover:translate-x-1"></i>
            {{ __('Back to Playlist') }}
        </a>
        <div class="flex items-center gap-2">
            <span class="h-2 w-2 rounded-full bg-rose-500 animate-pulse"></span>
            <span class="text-[10px] font-black uppercase tracking-widest text-rose-400">Secure Playback</span>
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
                    src="https://www.youtube-nocookie.com/embed/{{ $material->file_path }}?rel=0&modestbranding=1&showinfo=0&iv_load_policy=3&controls=1"
                    title="{{ $material->name }}"
                    frameborder="0"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    allowfullscreen>
                </iframe>

                <!-- Security Overlays (blocks YouTube share/logo links) -->
                <div class="absolute top-0 left-0 w-full h-[80px] z-10 bg-transparent"></div>
                <div class="absolute top-0 right-0 w-[80px] h-full z-10 bg-transparent"></div>
                <div class="absolute bottom-0 right-0 w-[150px] h-[70px] z-10 bg-transparent"></div>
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
                    <p class="mt-1 text-sm font-medium text-slate-400">{{ $material->subject->name }} • {{ $material->playlist?->name }}</p>
                </div>
                <div class="flex items-center gap-4 rounded-2xl bg-white/5 p-4 border border-white/5">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-500/20 text-emerald-400">
                        <i data-lucide="user-check" class="h-5 w-5"></i>
                    </div>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-widest text-slate-500">{{ __('Verified Student') }}</p>
                        <p class="text-xs font-bold text-slate-200">{{ $student->full_name }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Security Warning -->
    <div class="rounded-2xl border border-rose-500/20 bg-rose-500/5 p-4 text-center text-xs font-medium text-rose-300">
        <i data-lucide="alert-triangle" class="inline-block h-3.5 w-3.5 mr-1 -mt-0.5"></i>
        هذا الفيديو محمي. مشاركة الرابط أو تصوير الشاشة يعرض حسابك للإغلاق التلقائي.
    </div>
</div>

<script>
    // Security layer
    document.addEventListener('contextmenu', e => e.preventDefault());
    document.addEventListener('keydown', e => {
        if (e.keyCode === 123 || (e.ctrlKey && e.shiftKey && [73, 74].includes(e.keyCode)) || (e.ctrlKey && e.keyCode === 85)) {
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
