@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-6xl space-y-6 px-4 py-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('certificates.index') }}" class="app-muted inline-flex items-center gap-1.5 text-xs font-bold hover:text-indigo-600">
                <i data-lucide="arrow-right" class="h-4 w-4"></i>
                <span>{{ __('رجوع للشهادات') }}</span>
            </a>
            <h1 class="app-title mt-1 text-2xl font-black">{{ $template->title }}</h1>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-[1.25fr_0.75fr]">
        {{-- Interactive Preview Canvas --}}
        <div class="surface-elevated rounded-[1.5rem] p-4 sm:p-6 space-y-4">
            <div class="flex flex-wrap items-center gap-2">
                <span class="app-muted text-xs font-bold">{{ __('اختر الحقل ثم اضغط على الصورة لتحديد مكانه:') }}</span>
                <button type="button" data-pick="name" class="pick-btn rounded-xl bg-indigo-600 px-3 py-1.5 text-xs font-bold text-white">{{ __('اسم الطالب') }}</button>
                <button type="button" data-pick="score" class="pick-btn rounded-xl bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-200">{{ __('الدرجة') }}</button>
                <button type="button" data-pick="date" class="pick-btn rounded-xl bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-200">{{ __('التاريخ') }}</button>
            </div>

            <div id="cert-stage" class="relative w-full cursor-crosshair overflow-hidden rounded-xl border border-slate-200 bg-slate-100 select-none dark:border-slate-700">
                <img src="{{ route('certificates.background', $template) }}" alt="Certificate Preview" class="block w-full h-auto pointer-events-none">

                <div id="preview-name" class="pointer-events-none absolute -translate-x-1/2 -translate-y-1/2 whitespace-nowrap font-bold"
                     style="left: {{ $template->name_x }}%; top: {{ $template->name_y }}%; font-size: {{ $template->name_font_size }}px; color: {{ $template->name_color }};">
                    أحمد محمد علي
                </div>

                <div id="preview-score" class="pointer-events-none absolute -translate-x-1/2 -translate-y-1/2 whitespace-nowrap font-bold {{ $template->show_score ? '' : 'hidden' }}"
                     style="left: {{ $template->score_x }}%; top: {{ $template->score_y }}%; font-size: {{ $template->score_font_size }}px; color: {{ $template->score_color }};">
                    98 / 100
                </div>

                <div id="preview-date" class="pointer-events-none absolute -translate-x-1/2 -translate-y-1/2 whitespace-nowrap font-bold {{ $template->show_date ? '' : 'hidden' }}"
                     style="left: {{ $template->date_x }}%; top: {{ $template->date_y }}%; font-size: {{ $template->date_font_size }}px; color: {{ $template->date_color }};">
                    {{ now()->format('d / m / Y') }}
                </div>
            </div>
        </div>

        {{-- Position & Style Settings Form --}}
        <form action="{{ route('certificates.update', $template) }}" method="POST" class="surface-card rounded-[1.5rem] p-5 space-y-4">
            @csrf @method('PUT')

            <h2 class="app-title text-base font-black">{{ __('إعدادات القالب') }}</h2>

            <div>
                <label class="mb-1 block text-xs font-bold">{{ __('اسم الشهادة') }}</label>
                <input type="text" name="title" value="{{ old('title', $template->title) }}" required>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="mb-1 block text-xs font-bold">{{ __('المادة') }}</label>
                    <select name="subject_id">
                        <option value="">{{ __('كل المواد') }}</option>
                        @foreach($subjects as $subject)
                            <option value="{{ $subject->id }}" @selected(old('subject_id', $template->subject_id) == $subject->id)>{{ $subject->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold">{{ __('الاتجاه') }}</label>
                    <select name="orientation">
                        <option value="landscape" @selected($template->orientation === 'landscape')>{{ __('أفقي') }}</option>
                        <option value="portrait" @selected($template->orientation === 'portrait')>{{ __('رأسي') }}</option>
                    </select>
                </div>
            </div>

            {{-- Name controls --}}
            <div class="surface-card-muted rounded-xl p-3.5 space-y-2.5">
                <p class="text-xs font-black text-indigo-600 dark:text-indigo-400">{{ __('اسم الطالب') }}</p>
                <div class="grid grid-cols-2 gap-2">
                    <div><label class="text-[11px] app-muted">X %</label><input id="name_x" type="number" step="0.1" min="0" max="100" name="name_x" value="{{ $template->name_x }}"></div>
                    <div><label class="text-[11px] app-muted">Y %</label><input id="name_y" type="number" step="0.1" min="0" max="100" name="name_y" value="{{ $template->name_y }}"></div>
                    <div><label class="text-[11px] app-muted">{{ __('حجم الخط') }}</label><input id="name_font_size" type="number" min="10" max="96" name="name_font_size" value="{{ $template->name_font_size }}"></div>
                    <div><label class="text-[11px] app-muted">{{ __('اللون') }}</label><input id="name_color" type="color" name="name_color" value="{{ $template->name_color }}" class="h-10 w-full rounded-xl border border-slate-200 p-1"></div>
                </div>
            </div>

            {{-- Score controls --}}
            <div class="surface-card-muted rounded-xl p-3.5 space-y-2.5">
                <label class="flex items-center gap-2 text-xs font-black text-emerald-600 dark:text-emerald-400 cursor-pointer">
                    <input id="show_score" type="checkbox" name="show_score" value="1" @checked($template->show_score)>
                    <span>{{ __('إظهار الدرجة / التقدير') }}</span>
                </label>
                <div class="grid grid-cols-2 gap-2">
                    <div><label class="text-[11px] app-muted">X %</label><input id="score_x" type="number" step="0.1" min="0" max="100" name="score_x" value="{{ $template->score_x }}"></div>
                    <div><label class="text-[11px] app-muted">Y %</label><input id="score_y" type="number" step="0.1" min="0" max="100" name="score_y" value="{{ $template->score_y }}"></div>
                    <div><label class="text-[11px] app-muted">{{ __('حجم الخط') }}</label><input id="score_font_size" type="number" min="10" max="80" name="score_font_size" value="{{ $template->score_font_size }}"></div>
                    <div><label class="text-[11px] app-muted">{{ __('اللون') }}</label><input id="score_color" type="color" name="score_color" value="{{ $template->score_color }}" class="h-10 w-full rounded-xl border border-slate-200 p-1"></div>
                </div>
            </div>

            {{-- Date controls --}}
            <div class="surface-card-muted rounded-xl p-3.5 space-y-2.5">
                <label class="flex items-center gap-2 text-xs font-black text-slate-600 dark:text-slate-300 cursor-pointer">
                    <input id="show_date" type="checkbox" name="show_date" value="1" @checked($template->show_date)>
                    <span>{{ __('إظهار التاريخ') }}</span>
                </label>
                <div class="grid grid-cols-2 gap-2">
                    <div><label class="text-[11px] app-muted">X %</label><input id="date_x" type="number" step="0.1" min="0" max="100" name="date_x" value="{{ $template->date_x }}"></div>
                    <div><label class="text-[11px] app-muted">Y %</label><input id="date_y" type="number" step="0.1" min="0" max="100" name="date_y" value="{{ $template->date_y }}"></div>
                    <div><label class="text-[11px] app-muted">{{ __('حجم الخط') }}</label><input id="date_font_size" type="number" min="8" max="60" name="date_font_size" value="{{ $template->date_font_size }}"></div>
                    <div><label class="text-[11px] app-muted">{{ __('اللون') }}</label><input id="date_color" type="color" name="date_color" value="{{ $template->date_color }}" class="h-10 w-full rounded-xl border border-slate-200 p-1"></div>
                </div>
            </div>

            <button type="submit" class="w-full rounded-2xl bg-indigo-600 px-5 py-3 text-sm font-black text-white shadow-md transition hover:bg-indigo-700">
                {{ __('حفظ الأماكن والتنسيق') }}
            </button>
        </form>
    </div>

    {{-- Issue Certificates to Students --}}
    <div class="surface-elevated rounded-[1.5rem] p-5 sm:p-7">
        <h2 class="app-title text-lg font-black">{{ __('إصدار الشهادة للطلاب') }}</h2>
        <p class="app-muted mt-1 text-xs">{{ __('اختار طالب أو أكثر واضغط إصدار — هيتم تجهيز ملفات الـ PDF في الخلفية عبر الـ Queue وإظهارها في بروفايل كل طالب.') }}</p>

        <form action="{{ route('certificates.issue', $template) }}" method="POST" class="mt-4 space-y-4">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-xs font-bold">{{ __('الدرجة أو التقدير (اختياري)') }}</label>
                    <input type="text" name="score_text" placeholder="مثال: 98/100 أو ممتاز">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-bold">{{ __('المادة (اختياري)') }}</label>
                    <select name="subject_id">
                        <option value="">{{ $template->subject?->name ?? __('بدون مادة محددة') }}</option>
                        @foreach($subjects as $subject)
                            <option value="{{ $subject->id }}" @selected($template->subject_id == $subject->id)>{{ $subject->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="mb-2 block text-xs font-bold">{{ __('اختر الطلاب') }} ({{ $students->count() }})</label>
                <div class="grid max-h-60 gap-2 overflow-y-auto rounded-2xl border border-slate-200 p-3 dark:border-slate-700 sm:grid-cols-2 lg:grid-cols-3">
                    @forelse($students as $student)
                        <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-100 px-3 py-2 text-sm hover:bg-indigo-50/50 dark:border-slate-800">
                            <input type="checkbox" name="student_ids[]" value="{{ $student->id }}" class="rounded border-slate-300 text-indigo-600">
                            <span class="truncate font-semibold app-title">{{ $student->full_name }}</span>
                        </label>
                    @empty
                        <p class="col-span-full py-4 text-center text-xs app-muted">{{ __('لا يوجد طلاب متاحين.') }}</p>
                    @endforelse
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center gap-2 rounded-2xl bg-emerald-600 px-6 py-3 text-sm font-black text-white shadow-md transition hover:bg-emerald-700">
                    <i data-lucide="award" class="h-4 w-4"></i>
                    <span>{{ __('إصدار الشهادات المختارة') }}</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    let activeField = 'name';
    const stage = document.getElementById('cert-stage');

    document.querySelectorAll('.pick-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            activeField = btn.dataset.pick;
            document.querySelectorAll('.pick-btn').forEach((b) => {
                const isAct = b === btn;
                b.className = isAct
                    ? 'pick-btn rounded-xl bg-indigo-600 px-3 py-1.5 text-xs font-bold text-white'
                    : 'pick-btn rounded-xl bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-200';
            });
        });
    });

    function syncPreview(prefix) {
        const el = document.getElementById('preview-' + prefix);
        if (!el) return;
        const x = document.getElementById(prefix + '_x').value;
        const y = document.getElementById(prefix + '_y').value;
        const size = document.getElementById(prefix + '_font_size').value;
        const color = document.getElementById(prefix + '_color').value;
        el.style.left = x + '%';
        el.style.top = y + '%';
        el.style.fontSize = size + 'px';
        el.style.color = color;
        const toggle = document.getElementById('show_' + prefix);
        if (toggle) {
            el.classList.toggle('hidden', !toggle.checked);
        }
    }

    stage.addEventListener('click', (e) => {
        const rect = stage.getBoundingClientRect();
        const x = Math.max(0, Math.min(100, ((e.clientX - rect.left) / rect.width) * 100)).toFixed(1);
        const y = Math.max(0, Math.min(100, ((e.clientY - rect.top) / rect.height) * 100)).toFixed(1);
        document.getElementById(activeField + '_x').value = x;
        document.getElementById(activeField + '_y').value = y;
        syncPreview(activeField);
    });

    ['name', 'score', 'date'].forEach((prefix) => {
        ['x', 'y', 'font_size', 'color'].forEach((prop) => {
            document.getElementById(prefix + '_' + prop)?.addEventListener('input', () => syncPreview(prefix));
        });
        document.getElementById('show_' + prefix)?.addEventListener('change', () => syncPreview(prefix));
    });
</script>
@endsection
