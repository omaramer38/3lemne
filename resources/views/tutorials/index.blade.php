@extends('layouts.app')

@section('content')
    @php
        $isAr = app()->getLocale() === 'ar';
        $supportPhone = \App\Models\Setting::get('support_phone', '01067855817');
        $supportWhatsapp = \App\Models\Setting::get('support_whatsapp', '201067855817');
    @endphp
    <div class="space-y-10 pb-24 animate-in fade-in duration-700">
        <!-- Page Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <h1 class="text-3xl font-black text-slate-900 dark:text-white tracking-tight">{{ __('System Tutorials') }}</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-2">{{ $isAr ? 'تعلّم كيف تستخدم جميع مميزات المنصة بكفاءة.' : __('Learn how to use the platform features effectively.') }}</p>
            </div>
            <a href="https://wa.me/{{ preg_replace('/\D+/', '', (string) $supportWhatsapp) }}" target="_blank" rel="noopener noreferrer"
                class="flex items-center gap-4 px-6 py-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm hover:border-emerald-300 transition">
                <div class="p-2 bg-emerald-100 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300 rounded-lg">
                    <i data-lucide="help-circle" class="w-5 h-5"></i>
                </div>
                <div>
                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 leading-none mb-1">{{ $isAr ? 'تحتاج مساعدة؟' : __('Need more help?') }}</p>
                    <p class="text-sm font-bold text-slate-700 dark:text-slate-200" dir="ltr">{{ $supportPhone }}</p>
                </div>
            </a>
        </div>

        @if($tutorials->count() > 0)
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                @foreach($tutorials as $tutorial)
                    @php
                        $safeUrl = is_string($tutorial->video_url) && preg_match('/^https?:\/\//i', $tutorial->video_url)
                            ? $tutorial->video_url
                            : null;
                    @endphp
                    <div class="bg-white dark:bg-slate-900 rounded-[2rem] border border-slate-100 dark:border-slate-800 overflow-hidden shadow-sm hover:shadow-xl hover:-translate-y-1 transition-premium group">
                        <!-- Video Container -->
                        <div class="aspect-video bg-slate-100 dark:bg-slate-800 relative overflow-hidden">
                            @if($tutorial->youtube_id)
                                <iframe 
                                    src="https://www.youtube.com/embed/{{ $tutorial->youtube_id }}?rel=0" 
                                    loading="lazy"
                                    class="absolute inset-0 w-full h-full" 
                                    frameborder="0" 
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                                    allowfullscreen>
                                </iframe>
                            @else
                                <div class="absolute inset-0 flex items-center justify-center">
                                    <i data-lucide="video-off" class="w-12 h-12 text-slate-300"></i>
                                </div>
                            @endif
                        </div>

                        <!-- Content -->
                        <div class="p-6 md:p-8">
                            <div class="flex items-start justify-between gap-4">
                                <h3 class="text-xl font-black text-slate-900 dark:text-white group-hover:text-indigo-600 transition-colors">
                                    {{ $tutorial->title }}
                                </h3>
                                <span class="px-3 py-1 bg-slate-100 dark:bg-slate-800 rounded-lg text-[10px] font-black text-slate-500 uppercase tracking-widest">
                                    {{ $isAr ? 'الخطوة' : __('Step') }} {{ $loop->iteration }}
                                </span>
                            </div>
                            <p class="mt-4 text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
                                {{ $tutorial->description }}
                            </p>

                            @if($safeUrl)
                                <div class="mt-6 flex items-center gap-4">
                                    <a href="{{ $safeUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 text-xs font-bold text-indigo-600 hover:text-indigo-700 transition-colors">
                                        <i data-lucide="external-link" class="w-4 h-4"></i>
                                        {{ $isAr ? 'افتح على يوتيوب' : __('Open on YouTube') }}
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="bg-white dark:bg-slate-900 rounded-[3rem] p-16 text-center border border-dashed border-slate-300 dark:border-slate-700">
                <div class="w-20 h-20 bg-slate-50 dark:bg-slate-800/50 rounded-3xl flex items-center justify-center mx-auto mb-6">
                    <i data-lucide="video" class="w-10 h-10 text-slate-300"></i>
                </div>
                <h3 class="text-xl font-bold text-slate-900 dark:text-white">{{ $isAr ? 'لا توجد شروحات متاحة حالياً.' : __('No tutorials available yet.') }}</h3>
                <p class="text-slate-500 mt-2">{{ $isAr ? 'ستظهر الفيديوهات التعليمية هنا قريباً.' : __('Instructional videos will appear here soon.') }}</p>
            </div>
        @endif
    </div>
@endsection
