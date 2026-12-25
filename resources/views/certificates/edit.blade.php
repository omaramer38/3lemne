@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-6xl space-y-6 px-4 py-4 sm:py-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('certificates.index') }}" class="app-muted inline-flex items-center gap-1.5 text-xs font-bold hover:text-indigo-600">
                <i data-lucide="{{ app()->getLocale() === 'ar' ? 'arrow-right' : 'arrow-left' }}" class="h-4 w-4"></i>
                <span>{{ __('رجوع للشهادات') }}</span>
            </a>
            <h1 class="app-title mt-1 text-2xl font-black">{{ $template->title }}</h1>
        </div>
    </div>

    @if ($errors->any())
        <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-200">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[1.25fr_0.75fr]">
        {{-- Interactive Drag-and-Drop Preview Canvas (Sticky on desktop) --}}
        <div class="surface-elevated rounded-[1.5rem] p-4 sm:p-6 space-y-4 lg:sticky lg:top-6 lg:self-start">
            <div class="flex flex-wrap items-center gap-2">
                <span class="app-muted text-xs font-bold">{{ __('اسحب أي نص بالماوس مباشرة أو اختر الحقل واضغط على الصورة:') }}</span>
                <button type="button" data-pick="name" class="pick-btn rounded-xl bg-indigo-600 px-3 py-1.5 text-xs font-bold text-white">{{ __('اسم الطالب') }}</button>
                <button type="button" data-pick="teacher" class="pick-btn rounded-xl bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-200">{{ __('اسم المدرس') }}</button>
                <button type="button" data-pick="score" class="pick-btn rounded-xl bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-200">{{ __('الدرجة') }}</button>
                <button type="button" data-pick="date" class="pick-btn rounded-xl bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-200">{{ __('التاريخ') }}</button>
            </div>

            <div id="cert-stage" dir="ltr" class="relative w-full cursor-crosshair overflow-hidden rounded-xl border border-slate-200 bg-slate-100 select-none touch-none dark:border-slate-700" style="font-family: '{{ $template->custom_google_font ?: ($template->font_family ?: 'DejaVu Sans') }}', 'DejaVu Sans', sans-serif;">
                <img src="{{ route('certificates.background', $template) }}" alt="Certificate Preview" class="block w-full h-auto pointer-events-none">

                <div id="preview-name" data-drag-field="name"
                     class="draggable-field absolute -translate-x-1/2 -translate-y-1/2 cursor-grab active:cursor-grabbing whitespace-nowrap rounded px-1.5 py-0.5 font-bold ring-1 ring-indigo-400/50 bg-white/30 backdrop-blur-[1px]"
                     style="left: {{ $template->name_x }}%; top: {{ $template->name_y }}%; font-size: {{ $template->name_font_size }}px; color: {{ $template->name_color }};">
                    أحمد محمد علي
                </div>

                <div id="preview-teacher" data-drag-field="teacher"
                     class="draggable-field absolute -translate-x-1/2 -translate-y-1/2 cursor-grab active:cursor-grabbing whitespace-nowrap rounded px-1.5 py-0.5 font-bold ring-1 ring-sky-400/50 bg-white/30 backdrop-blur-[1px] {{ $template->show_teacher ? '' : 'hidden' }}"
                     style="left: {{ $template->teacher_x }}%; top: {{ $template->teacher_y }}%; font-size: {{ $template->teacher_font_size }}px; color: {{ $template->teacher_color }};">
                    {{ $template->teacher_label ?: auth()->user()->name }}
                </div>

                <div id="preview-score" data-drag-field="score"
                     class="draggable-field absolute -translate-x-1/2 -translate-y-1/2 cursor-grab active:cursor-grabbing whitespace-nowrap rounded px-1.5 py-0.5 font-bold ring-1 ring-emerald-400/50 bg-white/30 backdrop-blur-[1px] {{ $template->show_score ? '' : 'hidden' }}"
                     style="left: {{ $template->score_x }}%; top: {{ $template->score_y }}%; font-size: {{ $template->score_font_size }}px; color: {{ $template->score_color }};">
                    98 / 100
                </div>

                <div id="preview-date" data-drag-field="date"
                     class="draggable-field absolute -translate-x-1/2 -translate-y-1/2 cursor-grab active:cursor-grabbing whitespace-nowrap rounded px-1.5 py-0.5 font-bold ring-1 ring-slate-400/50 bg-white/30 backdrop-blur-[1px] {{ $template->show_date ? '' : 'hidden' }}"
                     style="left: {{ $template->date_x }}%; top: {{ $template->date_y }}%; font-size: {{ $template->date_font_size }}px; color: {{ $template->date_color }};">
                    {{ now()->format($template->date_format ?: 'd / m / Y') }}
                </div>
            </div>
        </div>

        {{-- Position & Style Settings Form --}}
        <form action="{{ route('certificates.update', $template) }}" method="POST" class="surface-card rounded-[1.5rem] p-5 space-y-4">
            @csrf @method('PUT')

            <h2 class="app-title text-base font-black">{{ __('إعدادات القالب') }}</h2>

            <div>
                <label class="mb-1 block text-xs font-bold">{{ __('اسم الشهادة') }}</label>
                <input type="text" name="title" maxlength="255" value="{{ old('title', $template->title) }}" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900" required>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="mb-1 block text-xs font-bold">{{ __('المادة') }}</label>
                    <select name="subject_id" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900">
                        <option value="">{{ __('كل المواد') }}</option>
                        @foreach($subjects as $subject)
                            <option value="{{ $subject->id }}" @selected(old('subject_id', $template->subject_id) == $subject->id)>{{ $subject->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold">{{ __('الاتجاه') }}</label>
                    <select id="orientation" name="orientation" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900">
                        <option value="landscape" @selected($template->orientation === 'landscape')>{{ __('أفقي') }}</option>
                        <option value="portrait" @selected($template->orientation === 'portrait')>{{ __('رأسي') }}</option>
                    </select>
                </div>
            </div>

            {{-- Font selection & Google Font --}}
            <div class="surface-card-muted rounded-xl p-3.5 space-y-2.5">
                <p class="text-xs font-black text-purple-600 dark:text-purple-400">{{ __('نوع الخط (أو Google Font)') }}</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <div>
                        <label class="text-[11px] app-muted">{{ __('اختر خط جاهز') }}</label>
                        @php
                            $fonts = [
                                'DejaVu Sans' => 'DejaVu Sans (الافتراضي المضمون)',
                                'Cairo' => 'Cairo (عربي عصري)',
                                'Amiri' => 'Amiri (عربي تقليدي)',
                                'Tajawal' => 'Tajawal (عربي ناعم)',
                                'Changa' => 'Changa (عربي عريض)',
                                'Playfair Display' => 'Playfair Display (إنجليزي كلاسيك)',
                                'DejaVu Serif' => 'DejaVu Serif (إنجليزي رسمي)',
                                'Courier' => 'Courier (رقمي)',
                            ];
                            $curFont = old('font_family', $template->font_family ?? 'DejaVu Sans');
                        @endphp
                        <select id="font_family" name="font_family" class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-xs dark:border-slate-700 dark:bg-slate-900">
                            @foreach($fonts as $val => $label)
                                <option value="{{ $val }}" @selected($curFont === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-[11px] app-muted">{{ __('أو اسم خط من Google Fonts') }}</label>
                        <input id="custom_google_font" type="text" name="custom_google_font" dir="ltr" maxlength="100" value="{{ old('custom_google_font', $template->custom_google_font) }}" placeholder="e.g. Reem Kufi, Montserrat" class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-xs dark:border-slate-700 dark:bg-slate-900">
                    </div>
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

            {{-- Teacher Name controls --}}
            <div class="surface-card-muted rounded-xl p-3.5 space-y-2.5">
                <label class="flex items-center gap-2 text-xs font-black text-sky-600 dark:text-sky-400 cursor-pointer">
                    <input id="show_teacher" type="checkbox" name="show_teacher" value="1" @checked($template->show_teacher)>
                    <span>{{ __('إظهار اسم المدرس') }}</span>
                </label>
                <div>
                    <label class="text-[11px] app-muted">{{ __('الاسم المطبوع للمدرس (اختياري)') }}</label>
                    <input id="teacher_label" type="text" name="teacher_label" value="{{ old('teacher_label', $template->teacher_label) }}" placeholder="{{ auth()->user()->name }}">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div><label class="text-[11px] app-muted">X %</label><input id="teacher_x" type="number" step="0.1" min="0" max="100" name="teacher_x" value="{{ $template->teacher_x }}"></div>
                    <div><label class="text-[11px] app-muted">Y %</label><input id="teacher_y" type="number" step="0.1" min="0" max="100" name="teacher_y" value="{{ $template->teacher_y }}"></div>
                    <div><label class="text-[11px] app-muted">{{ __('حجم الخط') }}</label><input id="teacher_font_size" type="number" min="10" max="80" name="teacher_font_size" value="{{ $template->teacher_font_size }}"></div>
                    <div><label class="text-[11px] app-muted">{{ __('اللون') }}</label><input id="teacher_color" type="color" name="teacher_color" value="{{ $template->teacher_color }}" class="h-10 w-full rounded-xl border border-slate-200 p-1"></div>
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
                <div>
                    <label class="text-[11px] app-muted">{{ __('صيغة التاريخ') }}</label>
                    @php
                        $curDateFmt = old('date_format', $template->date_format ?? 'd / m / Y');
                        $dateFormats = [
                            'd / m / Y' => now()->format('d / m / Y') . ' (يوم / شهر / سنة)',
                            'Y / m / d' => now()->format('Y / m / d') . ' (سنة / شهر / يوم)',
                            'd-m-Y' => now()->format('d-m-Y'),
                            'd M Y' => now()->format('d M Y') . ' (English)',
                            'M d, Y' => now()->format('M d, Y') . ' (English)',
                        ];
                    @endphp
                    <select id="date_format" name="date_format">
                        @foreach($dateFormats as $fmt => $lbl)
                            <option value="{{ $fmt }}" @selected($curDateFmt === $fmt)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <button id="save-layout-btn" type="submit" class="w-full rounded-2xl bg-indigo-600 px-5 py-3 text-sm font-black text-white shadow-md transition hover:bg-indigo-700">
                {{ __('حفظ الأماكن والتنسيق') }}
            </button>
            <p id="unsaved-warning" class="hidden text-center text-xs font-bold text-amber-600 dark:text-amber-400">
                {{ __('⚠️ لديك تعديلات لم تُحفظ بعد — اضغط حفظ قبل إصدار الشهادات.') }}
            </p>
        </form>
    </div>

    {{-- Issue Certificates to Students --}}
    <div class="surface-elevated rounded-[1.5rem] p-5 sm:p-7">
        <h2 class="app-title text-lg font-black">{{ __('إصدار الشهادة للطلاب') }}</h2>
        <p class="app-muted mt-1 text-xs">{{ __('اختار طالب أو أكثر واضغط إصدار — بيتم وضع الشهادات في الـ Queue وتوليد ملفات الـ PDF في الخلفية وإظهارها في بروفايل كل طالب.') }}</p>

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
                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                    <label class="block text-xs font-bold">{{ __('اختر الطلاب') }} (<span id="selected-students-count">0</span> / {{ $students->count() }})</label>
                    <div class="flex items-center gap-2">
                        <input id="cert-student-filter" type="text" placeholder="{{ __('بحث سريع...') }}" class="rounded-xl border border-slate-200 bg-white px-3 py-1 text-xs dark:border-slate-700 dark:bg-slate-900">
                        <button type="button" id="toggle-all-students" class="rounded-xl bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-200">{{ __('تحديد الكل') }}</button>
                    </div>
                </div>
                <div id="cert-students-grid" class="grid max-h-60 gap-2 overflow-y-auto rounded-2xl border border-slate-200 p-3 dark:border-slate-700 sm:grid-cols-2 lg:grid-cols-3">
                    @forelse($students as $student)
                        <label class="cert-student-item flex cursor-pointer items-center gap-2 rounded-xl border border-slate-100 px-3 py-2 text-sm hover:bg-indigo-50/50 dark:border-slate-800" data-name="{{ mb_strtolower($student->full_name) }}">
                            <input type="checkbox" name="student_ids[]" value="{{ $student->id }}" class="cert-student-checkbox rounded border-slate-300 text-indigo-600">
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
    let draggingField = null;
    const stage = document.getElementById('cert-stage');

    function setActivePick(field) {
        activeField = field;
        document.querySelectorAll('.pick-btn').forEach((b) => {
            const isAct = b.dataset.pick === field;
            b.className = isAct
                ? 'pick-btn rounded-xl bg-indigo-600 px-3 py-1.5 text-xs font-bold text-white'
                : 'pick-btn rounded-xl bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-200';
        });
    }

    document.querySelectorAll('.pick-btn').forEach((btn) => {
        btn.addEventListener('click', () => setActivePick(btn.dataset.pick));
    });

    function getPreviewScale() {
        const orientation = document.getElementById('orientation')?.value || @json($template->orientation);
        const targetWidth = orientation === 'portrait' ? 794 : 1122;
        const rect = stage.getBoundingClientRect();
        return rect.width > 0 ? Math.min(1, rect.width / targetWidth) : 1;
    }

    function syncPreview(prefix) {
        const el = document.getElementById('preview-' + prefix);
        if (!el) return;
        const x = document.getElementById(prefix + '_x').value;
        const y = document.getElementById(prefix + '_y').value;
        const size = parseFloat(document.getElementById(prefix + '_font_size').value) || 20;
        const color = document.getElementById(prefix + '_color').value;
        const scaledSize = Math.max(8, size * getPreviewScale());
        el.style.left = x + '%';
        el.style.top = y + '%';
        el.style.fontSize = scaledSize.toFixed(1) + 'px';
        el.style.color = color;
        const toggle = document.getElementById('show_' + prefix);
        if (toggle) {
            el.classList.toggle('hidden', !toggle.checked);
        }
    }

    function syncAllPreviews() {
        ['name', 'teacher', 'score', 'date'].forEach(syncPreview);
    }

    function markDirty() {
        const warn = document.getElementById('unsaved-warning');
        const btn = document.getElementById('save-layout-btn');
        if (warn) warn.classList.remove('hidden');
        if (btn) {
            btn.classList.remove('bg-indigo-600', 'hover:bg-indigo-700');
            btn.classList.add('bg-amber-600', 'hover:bg-amber-700');
        }
    }

    function updatePositionFromClient(field, clientX, clientY) {
        const rect = stage.getBoundingClientRect();
        const x = Math.max(0, Math.min(100, ((clientX - rect.left) / rect.width) * 100)).toFixed(1);
        const y = Math.max(0, Math.min(100, ((clientY - rect.top) / rect.height) * 100)).toFixed(1);
        document.getElementById(field + '_x').value = x;
        document.getElementById(field + '_y').value = y;
        syncPreview(field);
        markDirty();
    }

    // Drag-and-drop directly on any text element (mouse + touch)
    document.querySelectorAll('.draggable-field').forEach((el) => {
        el.addEventListener('pointerdown', (e) => {
            e.stopPropagation();
            draggingField = el.dataset.dragField;
            setActivePick(draggingField);
            el.setPointerCapture?.(e.pointerId);
        });
    });

    window.addEventListener('pointermove', (e) => {
        if (!draggingField) return;
        updatePositionFromClient(draggingField, e.clientX, e.clientY);
    });

    window.addEventListener('pointerup', () => {
        draggingField = null;
    });

    // Click anywhere on background to place currently active field
    stage.addEventListener('click', (e) => {
        if (e.target.closest('.draggable-field')) return;
        updatePositionFromClient(activeField, e.clientX, e.clientY);
    });

    // Live sync teacher label preview
    const teacherLabelInput = document.getElementById('teacher_label');
    if (teacherLabelInput) {
        teacherLabelInput.addEventListener('input', () => {
            const el = document.getElementById('preview-teacher');
            if (el) el.textContent = teacherLabelInput.value.trim() || @json(auth()->user()->name);
        });
    }

    // Live Google Font preview loader (strictly sanitized against CSS injection)
    function applyPreviewFont() {
        const rawCustom = document.getElementById('custom_google_font')?.value?.trim() || '';
        const custom = rawCustom.replace(/[^a-zA-Z0-9\s\-]/g, '').trim();
        const selected = document.getElementById('font_family')?.value || 'DejaVu Sans';
        const fontName = custom || selected;
        const builtIn = ['DejaVu Sans', 'DejaVu Serif', 'Courier'];

        if (!builtIn.includes(fontName)) {
            const linkId = 'cert-google-font-link';
            let linkEl = document.getElementById(linkId);
            if (!linkEl) {
                linkEl = document.createElement('link');
                linkEl.id = linkId;
                linkEl.rel = 'stylesheet';
                document.head.appendChild(linkEl);
            }
            linkEl.href = 'https://fonts.googleapis.com/css2?family=' + encodeURIComponent(fontName).replace(/%20/g, '+') + ':wght@400;700&display=swap';
        }
        stage.style.fontFamily = `'${fontName}', 'DejaVu Sans', sans-serif`;
    }

    document.getElementById('font_family')?.addEventListener('change', () => { applyPreviewFont(); markDirty(); });
    document.getElementById('custom_google_font')?.addEventListener('input', () => { applyPreviewFont(); markDirty(); });
    applyPreviewFont();

    const datePreviewMap = {
        'd / m / Y': @json(now()->format('d / m / Y')),
        'Y / m / d': @json(now()->format('Y / m / d')),
        'd-m-Y': @json(now()->format('d-m-Y')),
        'd M Y': @json(now()->format('d M Y')),
        'M d, Y': @json(now()->format('M d, Y')),
    };
    document.getElementById('date_format')?.addEventListener('change', (e) => {
        const el = document.getElementById('preview-date');
        if (el && datePreviewMap[e.target.value]) {
            el.textContent = datePreviewMap[e.target.value];
        }
        markDirty();
    });

    ['name', 'teacher', 'score', 'date'].forEach((prefix) => {
        ['x', 'y', 'font_size', 'color'].forEach((prop) => {
            document.getElementById(prefix + '_' + prop)?.addEventListener('input', () => { syncPreview(prefix); markDirty(); });
        });
        document.getElementById('show_' + prefix)?.addEventListener('change', () => { syncPreview(prefix); markDirty(); });
    });

    document.getElementById('orientation')?.addEventListener('change', () => { syncAllPreviews(); markDirty(); });
    window.addEventListener('resize', syncAllPreviews);
    syncAllPreviews();

    // Quick search & select-all inside student checkbox list
    const studentFilter = document.getElementById('cert-student-filter');
    const toggleAllBtn = document.getElementById('toggle-all-students');
    const selectedCountEl = document.getElementById('selected-students-count');

    function updateSelectedCount() {
        if (!selectedCountEl) return;
        selectedCountEl.textContent = document.querySelectorAll('.cert-student-checkbox:checked').length;
    }

    studentFilter?.addEventListener('input', () => {
        const q = studentFilter.value.trim().toLowerCase();
        document.querySelectorAll('.cert-student-item').forEach((item) => {
            const name = item.dataset.name || '';
            item.classList.toggle('hidden', q !== '' && !name.includes(q));
        });
    });

    toggleAllBtn?.addEventListener('click', () => {
        const visibleBoxes = Array.from(document.querySelectorAll('.cert-student-item:not(.hidden) .cert-student-checkbox'));
        const shouldCheck = visibleBoxes.some((cb) => !cb.checked);
        visibleBoxes.forEach((cb) => { cb.checked = shouldCheck; });
        updateSelectedCount();
    });

    document.querySelectorAll('.cert-student-checkbox').forEach((cb) => {
        cb.addEventListener('change', updateSelectedCount);
    });
</script>
@endsection
