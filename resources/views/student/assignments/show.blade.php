@extends('layouts.app')

@section('content')
@php
    $isAr = app()->getLocale() === 'ar';
    $t = fn (string $en, string $ar) => $isAr ? $ar : $en;
    $allowedExts = $assignment->allowedExtensions();
    $acceptAttr = implode(',', array_map(fn ($ext) => '.' . ltrim(strtolower($ext), '.'), $allowedExts));
    $maxPoints = (float) ($assignment->total_points ?? 0);
    $scoreVal = ($submission && $submission->score !== null) ? (float) $submission->score : null;
    $isPassing = $scoreVal !== null && ($maxPoints > 0 ? $scoreVal >= ($maxPoints * 0.5) : true);
    $isMissedSub = $submission && $submission->status === 'missed';
    [$backUrl, $backLabel] = match (request('from')) {
        'dashboard-grades' => [route('student.dashboard') . '#grades', $t('Back to Grades', 'العودة لدرجاتي')],
        'dashboard-assignments' => [route('student.dashboard') . '#assignments', $t('Back to My Assignments', 'العودة لواجباتي')],
        'profile' => [route('student.profile'), $t('Back to Profile', 'العودة لبروفايلي')],
        'subject' => [route('student.subjects.show', $subject), $t('Back to Subject', 'العودة للمادة')],
        default => [route('student.assignments.index', $subject), $t('Back to Assignments', 'العودة لقائمة الواجبات')],
    };
@endphp
    <div class="max-w-4xl mx-auto space-y-6 sm:space-y-8 pb-24">
        <!-- Header & Back Link -->
        <div class="space-y-2 min-w-0">
            <a href="{{ $backUrl }}"
               class="inline-flex items-center gap-1.5 text-sm font-bold text-indigo-600 hover:text-indigo-700 dark:text-indigo-400 dark:hover:text-indigo-300 transition">
                <i data-lucide="{{ $isAr ? 'arrow-right' : 'arrow-left' }}" class="w-4 h-4"></i>
                <span>{{ $backLabel }}</span>
            </a>
            <h1 class="app-title text-2xl sm:text-3xl font-extrabold break-words">{{ $assignment->title }}</h1>
            <p class="app-muted text-sm">{{ $subject->name }}</p>
        </div>

        <!-- Assignment Details & Instructions Card -->
        <div class="surface-card border border-slate-200 dark:border-slate-700 rounded-2xl p-5 sm:p-6 shadow-sm space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 border-b border-slate-100 dark:border-slate-700/80 pb-4">
                <div>
                    <span class="text-xs app-muted block mb-1">{{ $t('Due Date:', 'آخر موعد للتسليم:') }}</span>
                    <p class="text-sm font-bold text-rose-600 dark:text-rose-400">
                        <span dir="ltr" class="inline-block">{{ $assignment->due_time?->format('Y-m-d h:i A') ?? '—' }}</span>
                    </p>
                </div>
                <div>
                    <span class="text-xs app-muted block mb-1">{{ $t('Total Score:', 'الدرجة الكلية:') }}</span>
                    <p class="text-sm font-black app-title">{{ number_format($maxPoints, 1) }} {{ $t('pts', 'درجة') }}</p>
                </div>
                <div>
                    <span class="text-xs app-muted block mb-1">{{ $t('File Rules:', 'شروط الملف:') }}</span>
                    <p class="text-xs app-title font-semibold">
                        <span dir="ltr" class="inline-block">{{ strtoupper($assignment->allowed_file_types) }}</span>
                        ({{ $t('Max', 'حد أقصى') }} {{ $assignment->max_file_size_mb }}MB)
                    </p>
                </div>
            </div>

            @if ($assignment->description)
                <div>
                    <h3 class="text-sm font-bold app-title mb-2">{{ $t('Assignment Instructions:', 'نص الواجب والأسئلة المطلوبة:') }}</h3>
                    <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-200 text-sm whitespace-pre-line leading-relaxed break-words">
                        {{ $assignment->description }}
                    </div>
                </div>
            @endif

            @if ($assignment->attachment_path)
                <div class="p-4 bg-blue-50 border border-blue-200 dark:bg-blue-500/10 dark:border-blue-500/30 rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <i data-lucide="file-text" class="w-6 h-6 shrink-0 text-blue-600 dark:text-blue-400"></i>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-blue-900 dark:text-blue-200">{{ $t('Teacher Worksheet Attachment', 'ورقة أسئلة / شيت الواجب المرفق من المعلم') }}</p>
                            <p class="text-xs text-blue-700 dark:text-blue-300/90">{{ $t('Download the attached sheet to view the questions.', 'قم بتحميل الملف المرفق للاطلاع على الأسئلة وحلها.') }}</p>
                        </div>
                    </div>
                    <a href="{{ route('student.assignments.attachment', [$subject, $assignment]) }}"
                       class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold transition inline-flex items-center justify-center gap-1.5 shrink-0">
                        <i data-lucide="download" class="w-4 h-4"></i>
                        <span>{{ $t('Download File', 'تحميل الملف') }}</span>
                    </a>
                </div>
            @endif
        </div>

        <!-- Submission Status & Upload Section -->
        @if ($submission)
            <!-- Already Submitted / Graded / Missed Card -->
            <div class="surface-card border border-slate-200 dark:border-slate-700 rounded-2xl p-5 sm:p-6 shadow-sm space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-700/80 pb-4">
                    <h2 class="text-lg sm:text-xl font-bold app-title flex items-center gap-2">
                        <i data-lucide="{{ $isMissedSub ? 'x-circle' : 'file-check' }}" class="w-6 h-6 {{ $isMissedSub ? 'text-rose-500' : 'text-emerald-600 dark:text-emerald-400' }}"></i>
                        <span>{{ $t('Submission Status', 'حالة تسليمك للواجب') }}</span>
                    </h2>
                    @if ($submission->status === 'graded')
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30">
                            {{ $t('Graded', 'تم التصحيح واحتساب الدرجة') }}
                        </span>
                    @elseif ($isMissedSub)
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30">
                            {{ $t('Missed Deadline', 'انتهى الموعد دون تسليم') }}
                        </span>
                    @else
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-700 border border-blue-200 dark:bg-blue-500/15 dark:text-blue-300 dark:border-blue-500/30">
                            {{ $t('Submitted (Pending Review)', 'تم التسليم (جاري التصحيح)') }}
                        </span>
                    @endif
                </div>

                <!-- Score Banner if Graded -->
                @if (! $isMissedSub && $scoreVal !== null)
                    <div class="p-5 sm:p-6 rounded-2xl {{ $isPassing ? 'bg-emerald-50 border border-emerald-200 dark:bg-emerald-500/10 dark:border-emerald-500/30' : 'bg-rose-50 border border-rose-200 dark:bg-rose-500/10 dark:border-rose-500/30' }} flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <span class="text-xs font-bold {{ $isPassing ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-700 dark:text-rose-300' }} block mb-1">
                                {{ $t('Your Score:', 'الدرجة المحققة في الواجب:') }}
                            </span>
                            <div class="text-3xl font-black {{ $isPassing ? 'text-emerald-800 dark:text-emerald-200' : 'text-rose-800 dark:text-rose-200' }}">
                                <span dir="ltr" class="inline-block">{{ number_format($scoreVal, 1) }} <span class="text-lg font-normal opacity-75">/ {{ number_format($maxPoints, 1) }}</span></span>
                            </div>
                        </div>
                        @if ($submission->graded_at)
                            <div class="text-start sm:text-end text-xs app-muted">
                                <span class="block mb-0.5">{{ $t('Graded At:', 'تاريخ التصحيح:') }}</span>
                                <span dir="ltr" class="inline-block font-semibold app-title">{{ $submission->graded_at->format('Y-m-d h:i A') }}</span>
                            </div>
                        @endif
                    </div>
                @endif

                <!-- Structured Instant Grading Breakdown -->
                @if (!empty($submission->structured_result['details']))
                    <div class="p-4 bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold app-title">{{ $t('Instant Auto-Grading Result:', 'نتيجة التصحيح التلقائي الفوري:') }}</span>
                            <span class="text-xs font-black text-indigo-600 dark:text-indigo-400" dir="ltr">
                                {{ $submission->structured_result['correct'] ?? 0 }} / {{ $submission->structured_result['total'] ?? 0 }}
                            </span>
                        </div>
                        <div class="grid gap-1.5">
                            @foreach ($submission->structured_result['details'] as $item)
                                <div class="flex items-center justify-between gap-3 px-3 py-2 rounded-lg text-xs {{ ($item['is_correct'] ?? false) ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-rose-50 text-rose-800 dark:bg-rose-500/10 dark:text-rose-300' }}">
                                    <span class="font-bold">#{{ $item['index'] ?? $loop->iteration }}</span>
                                    <span class="font-mono font-bold" dir="auto">{{ ($item['submitted'] ?? '') !== '' ? $item['submitted'] : '—' }}</span>
                                    <span class="font-black">{{ ($item['is_correct'] ?? false) ? '✓' : '✗' }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Teacher Feedback -->
                @if ($submission->teacher_feedback)
                    <div class="p-4 bg-amber-50 border border-amber-200 dark:bg-amber-500/10 dark:border-amber-500/30 rounded-xl space-y-1">
                        <span class="text-xs font-bold text-amber-800 dark:text-amber-300 flex items-center gap-1.5">
                            <i data-lucide="message-square" class="w-4 h-4"></i>
                            {{ $t('Teacher Feedback:', 'ملاحظات وتوجيهات المعلم:') }}
                        </span>
                        <p class="text-sm text-amber-900 dark:text-amber-100 leading-relaxed font-medium whitespace-pre-line break-words">{{ $submission->teacher_feedback }}</p>
                    </div>
                @endif

                <!-- AI Feedback -->
                @if ($submission->ai_feedback)
                    <div class="p-4 bg-indigo-50 border border-indigo-200 dark:bg-indigo-500/10 dark:border-indigo-500/30 rounded-xl space-y-1">
                        <span class="text-xs font-bold text-indigo-800 dark:text-indigo-300 flex items-center gap-1.5">
                            <i data-lucide="bot" class="w-4 h-4"></i>
                            {{ $t('Grading Report (AI Feedback):', 'تقرير التصحيح الذكي (AI Feedback):') }}
                        </span>
                        <p class="text-sm text-indigo-900 dark:text-indigo-100 leading-relaxed whitespace-pre-line break-words">{{ $submission->ai_feedback }}</p>
                    </div>
                @endif

                <!-- Submission metadata -->
                @if (! $isMissedSub)
                    <div class="text-xs app-muted pt-3 flex flex-wrap items-center justify-between gap-4 border-t border-slate-100 dark:border-slate-700/80">
                        <div class="flex flex-wrap gap-4">
                            <span>{{ $t('File:', 'الملف المسلم:') }} <strong class="app-title">{{ $submission->original_filename ?: $t('Assignment File', 'ملف الواجب') }}</strong></span>
                            <span>{{ $t('Uploaded At:', 'تاريخ الرفع:') }} <strong dir="ltr" class="inline-block app-title">{{ $submission->submitted_at?->format('Y-m-d h:i A') ?? '—' }}</strong></span>
                            @if ($submission->file_size_kb)
                                <span>{{ $t('Size:', 'الحجم:') }} <strong dir="ltr" class="inline-block app-title">{{ $submission->file_size_kb }} KB</strong></span>
                            @endif
                        </div>
                        @if ($submission->hasFile())
                            <a href="{{ route('student.assignments.my-submission', [$subject, $assignment]) }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 dark:bg-indigo-500/15 dark:hover:bg-indigo-500/25 dark:text-indigo-300 font-bold rounded-xl transition text-xs">
                                <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                <span>{{ $t('View My Submission', 'معاينة الملف الذي قمت بتسليمه') }}</span>
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        @elseif ($assignment->requires_monthly_payment && !($paidThisMonth ?? false))
            <!-- Payment Required Warning Card -->
            <div class="bg-amber-50 border border-amber-200 dark:bg-amber-500/10 dark:border-amber-500/30 rounded-2xl p-8 text-center space-y-3">
                <div class="w-14 h-14 bg-amber-100 text-amber-600 dark:bg-amber-500/20 dark:text-amber-300 rounded-2xl flex items-center justify-center mx-auto shadow-sm">
                    <i data-lucide="lock" class="w-7 h-7"></i>
                </div>
                <h3 class="text-xl font-bold text-amber-900 dark:text-amber-200">{{ $t('Monthly payment required to submit', 'يلزم سداد اشتراك الشهر لتسليم هذا الواجب') }}</h3>
                <p class="text-sm text-amber-800 dark:text-amber-300/90 max-w-md mx-auto leading-relaxed">
                    {{ $isAr
                        ? 'هذا الواجب يتطلب سداد اشتراك الشهر الحالي لمادة (' . $subject->name . '). يرجى مراجعة المعلم لتأكيد سداد الاشتراك حتى يتاح لك رفع الحل.'
                        : __('This assignment requires an active monthly subscription for ') . $subject->name . '.' }}
                </p>
                <div class="pt-2">
                    <a href="{{ route('student.subjects.show', $subject) }}"
                       class="inline-flex items-center gap-2 px-5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white font-bold rounded-xl text-sm transition shadow-sm">
                        <i data-lucide="{{ $isAr ? 'arrow-right' : 'arrow-left' }}" class="w-4 h-4"></i>
                        <span>{{ $t('Back to Subject', 'العودة لصفحة المادة') }}</span>
                    </a>
                </div>
            </div>
        @elseif ($assignment->isOpen())
            @php
                $isStructured = ($assignment->grading_mode ?? 'manual') === 'structured'
                    && trim((string) ($assignment->structured_answer_key ?? '')) !== '';
            @endphp
            <!-- Submission Form Card -->
            <form action="{{ route('student.assignments.submit', [$subject, $assignment]) }}" method="POST" enctype="multipart/form-data"
                  class="surface-card border border-slate-200 dark:border-slate-700 rounded-2xl p-5 sm:p-6 shadow-sm space-y-6">
                @csrf
                <div class="border-b border-slate-100 dark:border-slate-700/80 pb-4">
                    <h2 class="text-lg sm:text-xl font-bold app-title flex items-center gap-2">
                        <i data-lucide="upload-cloud" class="w-6 h-6 text-indigo-600 dark:text-indigo-400"></i>
                        <span>{{ $t('Submit Solution', 'تسليم حل الواجب') }}</span>
                    </h2>
                    <p class="text-xs app-muted mt-1">
                        {{ $isStructured
                            ? $t('Write each answer on a separate line in order. Your score will be calculated immediately.', 'اكتب كل إجابة في سطر مستقل بنفس الترتيب وسيتم تصحيحك فوراً.')
                            : $t('Upload your solution file matching the allowed formats below.', 'ارفع ملف الحل بصيغة مطابقة للصيغ المسموح بها أدناه.') }}
                    </p>
                </div>

                @if ($isStructured)
                    @if ($assignment->answer_format_hint)
                        <div class="p-3.5 rounded-xl bg-indigo-50 border border-indigo-200 dark:bg-indigo-500/10 dark:border-indigo-500/30 text-xs sm:text-sm font-medium text-indigo-900 dark:text-indigo-200">
                            <strong class="block mb-0.5">{{ $t('Answer Format Instructions:', 'تعليمات تنسيق الإجابة:') }}</strong>
                            <span>{{ $assignment->answer_format_hint }}</span>
                        </div>
                    @endif

                    <div>
                        <label for="student_answers" class="block text-sm font-bold app-title mb-2">
                            {{ $t('Your Answers (one per line)', 'إجاباتك (كل إجابة في سطر مستقل)') }} <span class="text-rose-500">*</span>
                        </label>
                        <textarea id="student_answers" name="student_answers" rows="6" required maxlength="5000" dir="auto"
                                  placeholder="1&#10;3.14&#10;a&#10;34N"
                                  class="w-full rounded-xl text-sm font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                                  style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); padding: 0.75rem 1rem !important; min-height: 140px;">{{ old('student_answers') }}</textarea>
                        @error('student_answers')
                            <p class="mt-2 text-xs font-bold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                        <p class="text-xs app-muted mt-1.5">{{ $t('Leave a blank line if you want to skip a question without shifting the rest.', 'اترك سطراً فارغاً إذا أردت تخطي سؤال بدون تحريك ترتيب باقي الإجابات.') }}</p>
                    </div>
                @endif

                <div>
                    <label for="submission_file" class="block text-sm font-bold app-title mb-2">
                        {{ $isStructured
                            ? $t('Solution photo / file (optional)', 'صورة خطوات الحل (اختياري)')
                            : $t('Choose file from device', 'اختر ملف الحل من جهازك') }}
                        @unless($isStructured)
                            <span class="text-rose-500">*</span>
                        @endunless
                    </label>
                    <input type="file" id="submission_file" name="submission_file" @unless($isStructured) required @endunless accept="{{ $acceptAttr }}"
                           class="w-full text-sm app-muted file:me-4 file:py-2.5 file:px-5 file:rounded-xl file:border-0 file:text-sm file:font-bold file:bg-indigo-600 file:text-white hover:file:bg-indigo-700 transition cursor-pointer">
                    @error('submission_file')
                        <p class="mt-2 text-xs font-bold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                    <p class="text-xs app-muted mt-2">
                        {{ $t('Allowed formats:', 'الصيغ المقبولة:') }} <span dir="ltr" class="inline-block">{{ strtoupper($assignment->allowed_file_types) }}</span> •
                        {{ $t('Max size:', 'أقصى حجم:') }} <span dir="ltr" class="inline-block">{{ $assignment->max_file_size_mb }}MB</span>
                    </p>
                </div>

                <div class="pt-4 border-t border-slate-100 dark:border-slate-700/80 flex items-center justify-end">
                    <button type="submit" class="w-full sm:w-auto px-8 py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl transition shadow-md inline-flex items-center justify-center gap-2">
                        <i data-lucide="upload" class="w-5 h-5"></i>
                        <span>{{ $t('Submit Assignment', 'تسليم الواجب وتأكيد الإرسال') }}</span>
                    </button>
                </div>
            </form>
        @else
            <!-- Closed without submission Card -->
            <div class="bg-rose-50 border border-rose-200 dark:bg-rose-500/10 dark:border-rose-500/30 rounded-2xl p-8 text-center space-y-3">
                <div class="w-12 h-12 bg-rose-100 text-rose-600 dark:bg-rose-500/20 dark:text-rose-300 rounded-xl flex items-center justify-center mx-auto">
                    <i data-lucide="lock" class="w-6 h-6"></i>
                </div>
                <h3 class="text-lg font-bold text-rose-900 dark:text-rose-200">{{ $t('Submission deadline passed', 'انتهى وقت تسليم هذا الواجب') }}</h3>
                <p class="text-sm text-rose-700 dark:text-rose-300/90 max-w-md mx-auto">
                    {{ $t('The deadline has passed:', 'الموعد النهائي المحدد لتسليم الواجب انتهى في:') }}
                    <strong dir="ltr" class="inline-block">{{ $assignment->due_time?->format('Y-m-d h:i A') ?? '—' }}</strong>
                </p>
            </div>
        @endif
    </div>
@endsection
