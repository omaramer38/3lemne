@extends('layouts.public-quiz')

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">
        <div class="flex items-center justify-between mb-4">
            <div>
                <p class="text-sm uppercase tracking-[0.3em] text-red-400">Viewing as: {{ $student->full_name }}</p>
                <h1 class="mt-1 text-2xl font-bold">{{ $material->name }}</h1>
            </div>
            <a href="https://3lemne.com" class="text-sm text-slate-400 hover:text-white transition">
                &larr; Back to Platform
            </a>
        </div>

        <div class="rounded-3xl border border-white/10 bg-slate-900 overflow-hidden shadow-2xl relative">
            
            <!-- Video Player Wrapper to maintain aspect ratio -->
            <div class="relative w-full pb-[56.25%]"> <!-- 16:9 aspect ratio -->
                <!-- 
                     rel=0: Only show related videos from the same channel
                     modestbranding=1: Hide YouTube logo
                     showinfo=0: Deprecated but helps on older players
                     fs=1: Allow fullscreen
                -->
                <iframe 
                    class="absolute top-0 left-0 w-full h-full"
                    src="https://www.youtube.com/embed/{{ $material->file_path }}?rel=0&modestbranding=1&showinfo=0&fs=1&iv_load_policy=3" 
                    title="{{ $material->name }}" 
                    frameborder="0" 
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                    allowfullscreen>
                </iframe>

                <!-- Anti-Piracy Watermark -->
                <div id="watermark" class="absolute top-10 left-10 pointer-events-none opacity-20 select-none z-10 transition-all duration-1000">
                    <p class="text-white text-xs font-mono bg-black/40 px-2 py-1 rounded">
                        {{ $student->full_name }} ({{ $student->phone }}) - {{ now()->format('Y-m-d H:i') }}
                    </p>
                </div>
            </div>

            <div class="p-6 bg-white/5 backdrop-blur border-t border-white/10">
                <p class="text-slate-300 text-sm">
                    <i data-lucide="info" class="w-4 h-4 inline mr-1"></i>
                    This video is restricted and provided exclusively for students registered in <strong>{{ $material->subject->name }}</strong>. Please do not attempt to share this link.
                </p>
            </div>
        </div>
    </div>

    <!-- Ensure lucide icons load if used -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        lucide.createIcons();
        
        // Anti-inspect/copy measures (basic)
        document.addEventListener('contextmenu', event => event.preventDefault());
        document.addEventListener('keydown', function(e) {
            // Prevent F12, Ctrl+Shift+I, Ctrl+Shift+J, Ctrl+U
            if (e.keyCode == 123 || 
               (e.ctrlKey && e.shiftKey && (e.keyCode == 73 || e.keyCode == 74)) || 
               (e.ctrlKey && e.keyCode == 85)) {
                e.preventDefault();
                return false;
            }
        });

        // Watermark movement
        const watermark = document.getElementById('watermark');
        if (watermark) {
            setInterval(() => {
                const maxX = 70; // %
                const maxY = 70; // %
                const x = Math.floor(Math.random() * maxX) + 5;
                const y = Math.floor(Math.random() * maxY) + 5;
                watermark.style.left = x + '%';
                watermark.style.top = y + '%';
            }, 5000);
        }
    </script>
@endsection
