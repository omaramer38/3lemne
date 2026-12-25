@extends('layouts.app')

@section('content')
    <div class="space-y-8 pb-32">
        <!-- Breadcrumbs & Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-sm text-gray-500 mb-1">
                    <a href="{{ route('subjects.show', $subject) }}" class="hover:text-blue-600 transition">{{ $subject->name }}</a>
                    <span>/</span>
                    <a href="{{ route('assignments.index', $subject) }}" class="hover:text-blue-600 transition">{{ __('الواجبات') }}</a>
                    <span>/</span>
                    <span class="text-gray-700 font-semibold">{{ $assignment->title }}</span>
                </div>
                <h1 class="text-3xl font-extrabold text-gray-900">{{ $assignment->title }}</h1>
                <p class="text-gray-500 mt-1">{{ __('مراجعة تسليمات الطلاب والتصحيح التلقائي وتعديل الدرجات يدوياً.') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                @include('assignments._guide_modal')
                <a href="{{ route('assignments.index', $subject) }}" class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl font-medium transition flex items-center gap-2">
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    <span>{{ __('العودة للواجبات') }}</span>
                </a>
                <a href="{{ route('assignments.edit', [$subject, $assignment]) }}" class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl font-medium transition flex items-center gap-2">
                    <i data-lucide="edit-3" class="w-4 h-4"></i>
                    <span>{{ __('تعديل الواجب') }}</span>
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl flex items-center gap-3">
                <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600"></i>
                <p class="font-medium text-sm">{{ session('success') }}</p>
            </div>
        @endif

        @if (session('error'))
            <div class="p-4 bg-red-50 border border-red-200 text-red-800 rounded-xl flex items-center gap-3">
                <i data-lucide="alert-circle" class="w-5 h-5 text-red-600"></i>
                <p class="font-medium text-sm">{{ session('error') }}</p>
            </div>
        @endif

        @if (!empty($batchStatus) && is_array($batchStatus))
            @php
                $bState = $batchStatus['state'] ?? '';
                $bTotal = (int) ($batchStatus['total'] ?? 0);
                $bProcessed = (int) ($batchStatus['processed'] ?? 0);
                $bGraded = (int) ($batchStatus['graded'] ?? 0);
                $bManual = (int) ($batchStatus['manual_review'] ?? 0);
                $bFailed = (int) ($batchStatus['failed'] ?? 0);
            @endphp
            @if (in_array($bState, ['queued', 'running'], true))
                <div class="p-4 bg-indigo-50 border border-indigo-200 text-indigo-900 rounded-xl flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="w-2.5 h-2.5 rounded-full bg-indigo-600 animate-pulse shrink-0"></span>
                        <p class="font-bold text-sm">
                            {{ $bState === 'queued' ? __('التصحيح الجماعي في طابور الانتظار...') : __('جاري التصحيح الجماعي بالذكاء الاصطناعي...') }}
                            <span class="font-normal text-indigo-700" dir="ltr">({{ $bProcessed }} / {{ $bTotal }})</span>
                        </p>
                    </div>
                    <a href="{{ route('assignments.show', [$subject, $assignment]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-indigo-200 text-indigo-700 rounded-lg text-xs font-bold hover:bg-indigo-100 transition">
                        <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                        <span>{{ __('تحديث الحالة') }}</span>
                    </a>
                </div>
            @elseif ($bState === 'completed')
                <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-900 rounded-xl flex items-center gap-3">
                    <i data-lucide="check-circle-2" class="w-5 h-5 text-emerald-600 shrink-0"></i>
                    <p class="font-medium text-sm">
                        {{ __('آخر دفعة تصحيح اكتملت:') }}
                        <strong class="mx-1">{{ $bGraded }}</strong> {{ __('مصحح بالذكاء الاصطناعي') }}
                        • <strong class="mx-1">{{ $bManual }}</strong> {{ __('بانتظار مراجعة يدوية (صور/ملفات غير نصية)') }}
                        @if ($bFailed > 0)
                            • <strong class="mx-1 text-rose-700">{{ $bFailed }}</strong> <span class="text-rose-700">{{ __('تعذر تصحيحه — يمكنك إعادة المحاولة') }}</span>
                        @endif
                    </p>
                </div>
            @elseif ($bState === 'failed')
                <div class="p-4 bg-rose-50 border border-rose-200 text-rose-900 rounded-xl flex items-center gap-3">
                    <i data-lucide="alert-triangle" class="w-5 h-5 text-rose-600 shrink-0"></i>
                    <p class="font-medium text-sm">{{ $batchStatus['message'] ?? __('تعذر إكمال التصحيح الجماعي، يرجى المحاولة مرة أخرى.') }}</p>
                </div>
            @endif
        @endif

        <!-- Assignment Info Banner -->
        <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                <div>
                    <span class="text-xs text-gray-400 block mb-1">{{ __('حالة الواجب:') }}</span>
                    @if ($assignment->isOpen())
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            {{ __('متاح للتسليم حالياً') }}
                        </span>
                    @elseif($assignment->isClosed())
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-red-50 text-red-700 border border-red-200">
                            {{ __('مغلق (انتهى وقت التسليم)') }}
                        </span>
                    @else
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                            {{ __('قادم قريباً') }}
                        </span>
                    @endif
                </div>

                <div>
                    <span class="text-xs text-gray-400 block mb-1">{{ __('المواعيد:') }}</span>
                    <p class="text-xs text-gray-700 font-medium">{{ __('البدء:') }} {{ $assignment->start_time->format('Y-m-d h:i A') }}</p>
                    <p class="text-xs text-red-600 font-bold">{{ __('الانتهاء:') }} {{ $assignment->due_time->format('Y-m-d h:i A') }}</p>
                </div>

                <div>
                    <span class="text-xs text-gray-400 block mb-1">{{ __('الدرجة العظمى وشروط الملف:') }}</span>
                    <p class="text-sm font-black text-gray-900">{{ number_format($assignment->total_points, 1) }} {{ __('درجة') }}</p>
                    <p class="text-xs text-gray-500">{{ $assignment->allowed_file_types }} ({{ __('أقصى حجم:') }} {{ $assignment->max_file_size_mb }}MB)</p>
                    <div class="mt-1">
                        @if ($assignment->requires_monthly_payment)
                            <span class="inline-flex items-center gap-1 text-[11px] font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded-md border border-indigo-200">
                                <i data-lucide="shield-check" class="w-3 h-3 text-indigo-600"></i>
                                {{ __('يشترط سداد اشتراك الشهر') }}
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 text-[11px] font-medium text-gray-600 bg-gray-100 px-2 py-0.5 rounded-md">
                                {{ __('متاح لجميع الطلاب') }}
                            </span>
                        @endif
                    </div>
                </div>

                <div>
                    <span class="text-xs text-gray-400 block mb-1">{{ __('الملف المرفق من المدرس:') }}</span>
                    @if ($assignment->attachment_path)
                        <a href="{{ route('assignments.attachment.download', [$subject, $assignment]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 rounded-lg text-xs font-bold transition">
                            <i data-lucide="download" class="w-3.5 h-3.5"></i>
                            <span>{{ __('تحميل ورقة الأسئلة') }}</span>
                        </a>
                    @else
                        <span class="text-xs text-gray-400">{{ __('لا يوجد ملف مرفق') }}</span>
                    @endif
                </div>
            </div>

            @if ($assignment->description)
                <div class="mt-4 pt-4 border-t border-gray-100">
                    <span class="text-xs font-bold text-gray-500 block mb-1">{{ __('نص الواجب / التعليمات:') }}</span>
                    <p class="text-sm text-gray-700 whitespace-pre-line">{{ $assignment->description }}</p>
                </div>
            @endif
        </div>

        <!-- Teacher Grading Guide -->
        <div class="bg-indigo-50/60 border border-indigo-200/80 rounded-2xl p-5">
            <div class="flex items-center gap-2 mb-3">
                <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0" style="background-color:#4f46e5;color:#ffffff;">
                    <i data-lucide="help-circle" class="w-4 h-4"></i>
                </span>
                <h2 class="text-sm sm:text-base font-extrabold text-indigo-950">{{ __('دليل سريع: كيف تتعامل مع تصحيح الواجب؟') }}</h2>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs text-indigo-950/90 leading-relaxed">
                <div class="bg-white/90 border border-indigo-100 rounded-xl p-3.5">
                    <p class="font-bold text-indigo-900 mb-1">1) {{ __('التصحيح الجماعي بالذكاء الاصطناعي') }}</p>
                    <p class="text-gray-600">{{ __('اضغط «تصحيح الكل بالذكاء الاصطناعي» لتجميع تسليمات الطلاب النصية (Word .docx وPDF النصي) وإرسالها في دفعات (6 طلاب لكل طلب مع تقسيم تلقائي عند الفشل) بدون إرسال أسماء الطلاب لحماية الخصوصية.') }}</p>
                </div>
                <div class="bg-white/90 border border-indigo-100 rounded-xl p-3.5">
                    <p class="font-bold text-indigo-900 mb-1">2) {{ __('الصور وPDF المصوّر (مراجعة يدوية)') }}</p>
                    <p class="text-gray-600">{{ __('الصور (JPG/PNG/WEBP) وملفات PDF المصوّرة أو .doc لا يُعطى لها أي درجة تلقائية. تبقى «بانتظار المراجعة» حتى تضغط «معاينة وتصحيح» وتعتمد الدرجة بنفسك.') }}</p>
                </div>
                <div class="bg-white/90 border border-indigo-100 rounded-xl p-3.5">
                    <p class="font-bold text-indigo-900 mb-1">3) {{ __('الدرجة اليدوية وتوفير المساحة') }}</p>
                    <p class="text-gray-600">{{ __('أي درجة تعدّلها يدوياً تُعتمد كقرار نهائي ولا يستبدلها الذكاء الاصطناعي تلقائياً. وبعد التصحيح يمكنك تنظيف الملفات لتوفير المساحة مع بقاء الدرجات كاملة.') }}</p>
                </div>
            </div>
        </div>

        <!-- Submissions Table -->
        <div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="p-6 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h2 class="text-xl font-bold text-gray-900">{{ __('قائمة تسليمات الطلاب') }}</h2>
                    <p class="text-sm text-gray-500 mt-0.5">{{ __('إجمالي الطلاب المؤهلين:') }} {{ $eligibleStudents->total() }} {{ __('طالب') }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($pendingAiCount > 0)
                        <form method="POST" action="{{ route('assignments.batch-grade', [$subject, $assignment]) }}"
                              onsubmit="return confirm('{{ __('سيتم إرسال :count تسليم إلى طابور التصحيح الذكي في دفعات (حتى 6 طلاب لكل طلب مع تقسيم تلقائي عند الفشل). الصور والملفات غير النصية ستبقى للمراجعة اليدوية بدون درجات تلقائية. هل تريد البدء؟', ['count' => $pendingAiCount]) }}')">
                            @csrf
                            <button type="submit" style="background-color:#4f46e5;color:#ffffff;"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-xs sm:text-sm font-bold shadow-sm transition hover:opacity-95">
                                <i data-lucide="sparkles" class="w-4 h-4"></i>
                                <span>{{ __('تصحيح الكل بالذكاء الاصطناعي') }} ({{ $pendingAiCount }})</span>
                            </button>
                        </form>
                    @endif
                    @if ($cleanableFilesCount > 0)
                        <form method="POST" action="{{ route('assignments.clean-files', [$subject, $assignment]) }}"
                            onsubmit="return confirm('{{ __('سيتم حذف جميع ملفات التسليمات المصحّحة لهذا الواجب لتوفير المساحة مع الاحتفاظ بالدرجات وملاحظات الـ AI كاملة. هل تريد المتابعة؟') }}')">
                            @csrf
                            <button type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-xs sm:text-sm font-bold text-amber-800 transition hover:bg-amber-100">
                                <i data-lucide="hard-drive" class="w-4 h-4"></i>
                                <span>{{ __('تنظيف ملفات الواجب المصححة') }} ({{ $cleanableFilesCount }})</span>
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-right text-sm">
                    <thead class="bg-gray-50 border-b border-gray-200 text-gray-600 text-xs font-bold uppercase">
                        <tr>
                            <th class="px-6 py-4">{{ __('الطالب') }}</th>
                            <th class="px-6 py-4">{{ __('حالة التسليم') }}</th>
                            <th class="px-6 py-4">{{ __('الملف المرفوع') }}</th>
                            <th class="px-6 py-4">{{ __('الدرجة') }}</th>
                            <th class="px-6 py-4">{{ __('ملاحظات وتغذية راجعة') }}</th>
                            <th class="px-6 py-4 text-center">{{ __('الإجراءات') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($eligibleStudents as $student)
                            @php
                                $sub = $submissions->get($student->id);
                                $displayName = $student->pivot->student_name ?: $student->full_name;
                            @endphp
                            <tr class="hover:bg-gray-50/50 transition">
                                <!-- Student Name & Phone -->
                                <td class="px-6 py-4">
                                    <div class="font-bold text-gray-900">{{ $displayName }}</div>
                                    <div class="text-xs text-gray-500 font-mono" dir="ltr">{{ $student->phone }}</div>
                                </td>

                                <!-- Status -->
                                <td class="px-6 py-4">
                                    @if ($sub)
                                        @if ($sub->status === 'graded')
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <i data-lucide="check" class="w-3 h-3"></i>
                                                {{ __('تم التصحيح') }}
                                            </span>
                                            @if ($sub->is_manually_graded)
                                                <span class="block text-[10px] text-amber-700 font-medium mt-0.5">{{ __('(تعديل يدوي)') }}</span>
                                            @endif
                                        @elseif ($sub->status === 'missed')
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-red-50 text-red-700 border border-red-200">
                                                {{ __('لم يسلم (صفر)') }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                                {{ __('تم التسليم (قيد التصحيح)') }}
                                            </span>
                                        @endif
                                        <div class="text-[11px] text-gray-400 mt-1">
                                            {{ $sub->submitted_at ? $sub->submitted_at->format('Y-m-d h:i A') : '' }}
                                        </div>
                                    @else
                                        @if ($assignment->isClosed())
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-red-50 text-red-700 border border-red-200">
                                                {{ __('لم يسلّم (صفر)') }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-600">
                                                {{ __('لم يسلّم بعد') }}
                                            </span>
                                        @endif
                                    @endif
                                </td>

                                <!-- Uploaded File & Space Saving Actions -->
                                <td class="px-6 py-4">
                                    @if ($sub && $sub->hasFile())
                                        @php
                                            $previewUrl = route('assignments.submissions.preview', [$subject, $assignment, $sub]);
                                            $downloadUrl = route('assignments.submissions.download', [$subject, $assignment, $sub]);
                                            $isImage = in_array(strtolower($sub->file_type), ['jpg', 'jpeg', 'png', 'webp']);
                                            $isPdf = strtolower($sub->file_type) === 'pdf';
                                        @endphp
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <!-- Preview button -->
                                            <a href="{{ $previewUrl }}" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 rounded-lg text-xs font-bold transition" title="{{ __('معاينة الملف في نافذة جديدة') }}">
                                                <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                                <span>{{ __('معاينة') }}</span>
                                            </a>
                                            <!-- Download button -->
                                            <a href="{{ $downloadUrl }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 rounded-lg text-xs font-bold transition" title="{{ __('تحميل الملف') }}">
                                                <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                                <span>{{ Str::limit($sub->original_filename ?: 'الملف', 12) }}</span>
                                            </a>
                                            <!-- Delete file to save space button -->
                                            <form action="{{ route('assignments.submissions.deleteFile', [$subject, $assignment, $sub]) }}" method="POST" onsubmit="return confirm('{{ __('هل تريد حذف الملف الفعلي من السيرفر لتوفير المساحة؟ ستظل درجة الطالب وملاحظاته وبياناته محفوظة بالكامل دون أي تغيير.') }}');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-1.5 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition" title="{{ __('حذف الملف لتوفير المساحة مع بقاء الدرجة') }}">
                                                    <i data-lucide="trash" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        </div>
                                        <div class="text-[10px] text-gray-400 mt-1">
                                            {{ strtoupper($sub->file_type) }} • {{ $sub->file_size_kb }} KB
                                        </div>
                                    @elseif ($sub && $sub->is_file_deleted)
                                        <span class="inline-flex items-center gap-1 text-xs text-gray-500 bg-gray-50 px-2.5 py-1 rounded-lg border border-gray-200" title="{{ __('تم تفريغ مساحة السيرفر مع بقاء الدرجة') }}">
                                            <i data-lucide="hard-drive" class="w-3.5 h-3.5 text-gray-400"></i>
                                            <span>{{ __('حُذف لتوفير المساحة') }}</span>
                                        </span>
                                    @else
                                        <span class="text-xs text-gray-400">—</span>
                                    @endif
                                </td>

                                <!-- Score -->
                                <td class="px-6 py-4">
                                    @if ($sub && $sub->score !== null)
                                        <div class="font-black text-base {{ $sub->score >= ($assignment->total_points * 0.5) ? 'text-emerald-600' : 'text-red-600' }}">
                                            {{ number_format($sub->score, 1) }} <span class="text-xs text-gray-400 font-normal">/ {{ number_format($assignment->total_points, 1) }}</span>
                                        </div>
                                    @else
                                        <span class="text-xs text-gray-400">—</span>
                                    @endif
                                </td>

                                <!-- Feedback -->
                                <td class="px-6 py-4 max-w-xs">
                                    @if ($sub)
                                        @if ($sub->teacher_feedback)
                                            <p class="text-xs font-semibold text-gray-800 line-clamp-2" title="{{ $sub->teacher_feedback }}">
                                                <span class="text-blue-600 font-bold">{{ __('المعلم:') }}</span> {{ $sub->teacher_feedback }}
                                            </p>
                                        @endif
                                        @if ($sub->ai_feedback)
                                            <p class="text-xs text-gray-500 line-clamp-2 mt-0.5" title="{{ $sub->ai_feedback }}">
                                                <span class="text-indigo-600 font-medium">{{ __('AI:') }}</span> {{ $sub->ai_feedback }}
                                            </p>
                                        @endif
                                    @else
                                        <span class="text-xs text-gray-400">—</span>
                                    @endif
                                </td>

                                <!-- Actions -->
                                <td class="px-6 py-4 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        @if ($sub)
                                            @php
                                                $subHasFile = $sub->hasFile();
                                                $subPreviewUrl = $subHasFile ? route('assignments.submissions.preview', [$subject, $assignment, $sub]) : '';
                                                $subDownloadUrl = $subHasFile ? route('assignments.submissions.download', [$subject, $assignment, $sub]) : '';
                                                $subFileType = $subHasFile ? strtolower($sub->file_type) : '';
                                            @endphp
                                            <!-- Manual Override & Preview Modal Button -->
                                            <button type="button"
                                                    data-submission-id="{{ $sub->id }}"
                                                    data-student-name="{{ $displayName }}"
                                                    data-score="{{ $sub->score ?? 0 }}"
                                                    data-feedback="{{ $sub->teacher_feedback ?? '' }}"
                                                    data-preview-url="{{ $subPreviewUrl }}"
                                                    data-download-url="{{ $subDownloadUrl }}"
                                                    data-file-type="{{ $subFileType }}"
                                                    data-file-name="{{ $sub->original_filename ?? '' }}"
                                                    onclick="openOverrideModalFromButton(this)"
                                                    style="background-color:#4f46e5;color:#ffffff;"
                                                    class="px-3 py-1.5 font-bold text-xs rounded-lg transition flex items-center gap-1 shadow-sm hover:opacity-95"
                                                    title="{{ __('معاينة الحل وتعديل الدرجة يدوياً') }}">
                                                <i data-lucide="sliders" class="w-3.5 h-3.5"></i>
                                                <span>{{ __('معاينة وتصحيح') }}</span>
                                            </button>

                                            @if ($sub->hasFile())
                                                <!-- Re-grade AI Button -->
                                                <form action="{{ route('assignments.submissions.regrade', [$subject, $assignment, $sub]) }}" method="POST"
                                                      @if($sub->is_manually_graded) onsubmit="return confirm('{{ __('تم تصحيح هذا التسليم يدوياً من قبل. هل تريد استبدال درجتك اليدوية وإعادة التصحيح بالذكاء الاصطناعي؟') }}')" @endif>
                                                    @csrf
                                                    @if ($sub->is_manually_graded)
                                                        <input type="hidden" name="force" value="1">
                                                    @endif
                                                    <button type="submit" class="p-1.5 text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition" title="{{ $sub->is_manually_graded ? __('إعادة التصحيح بالذكاء الاصطناعي (سيستبدل الدرجة اليدوية بعد التأكيد)') : __('إعادة التصحيح بالذكاء الاصطناعي') }}">
                                                        <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        @else
                                            <span class="text-xs text-gray-400">—</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                    {{ __('لا يوجد طلاب مسجلين في هذا الواجب حالياً.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($eligibleStudents->hasPages())
                <div class="px-6 py-4 border-t border-gray-100">
                    {{ $eligibleStudents->links() }}
                </div>
            @endif
        </div>
    </div>

    <!-- Comprehensive Preview & Grade Override Modal -->
    <div id="overrideModal" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-5xl w-full max-h-[92vh] shadow-2xl flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-200">
            <!-- Modal Header -->
            <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between bg-gray-50/80">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold">
                        <i data-lucide="file-check" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold text-gray-900">{{ __('معاينة حل الواجب وتصحيحه يدوياً') }}</h3>
                        <p class="text-xs text-gray-500">{{ __('الطالب:') }} <span id="modalStudentName" class="font-bold text-gray-800"></span></p>
                    </div>
                </div>
                <button type="button" onclick="closeOverrideModal()" class="text-gray-400 hover:text-gray-600 p-1.5 rounded-lg hover:bg-gray-200 transition">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- Modal Body: Two Columns (Preview + Grading) -->
            <div class="flex-1 overflow-y-auto p-6 grid grid-cols-1 lg:grid-cols-12 gap-6">
                <!-- Left/Main Column: File Preview -->
                <div class="lg:col-span-7 bg-gray-50 rounded-2xl border border-gray-200 p-4 flex flex-col min-h-[350px]">
                    <div class="flex items-center justify-between pb-3 border-b border-gray-200 mb-3 text-xs font-bold text-gray-700">
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="eye" class="w-4 h-4 text-blue-600"></i>
                            <span>{{ __('ورقة / ملف إجابة الطالب') }}</span>
                        </span>
                        <div id="modalFileActions" class="flex items-center gap-2">
                            <!-- Dynamic open/download buttons -->
                        </div>
                    </div>

                    <!-- Dynamic Container for Image, PDF, or Doc -->
                    <div id="modalPreviewContainer" class="flex-1 flex items-center justify-center overflow-auto rounded-xl bg-white border border-gray-200/80 p-2 min-h-[300px]">
                        <!-- Rendered by JavaScript -->
                    </div>
                </div>

                <!-- Right Column: Grading Form -->
                <div class="lg:col-span-5 flex flex-col justify-between">
                    <form id="overrideForm" method="POST" action="" class="space-y-4">
                        @csrf
                        <div class="p-3 bg-blue-50/70 border border-blue-200 rounded-xl text-xs space-y-1">
                            <div class="flex justify-between">
                                <span class="text-blue-700">{{ __('الدرجة الكلية للواجب:') }}</span>
                                <span class="font-black text-blue-900">{{ number_format($assignment->total_points, 1) }} {{ __('درجة') }}</span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-gray-800 mb-1">
                                {{ __('الدرجة المستحقة للطالب') }} <span class="text-red-500">*</span>
                            </label>
                            <input type="number" step="0.5" min="0" max="{{ $assignment->total_points }}" id="modalScore" name="score" required
                                   class="w-full px-4 py-2.5 rounded-xl border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 font-bold text-base">
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-gray-800 mb-1">{{ __('ملاحظات وتوجيهات المعلم للطالب') }}</label>
                            <textarea id="modalTeacherFeedback" name="teacher_feedback" rows="5" placeholder="اكتب للطالب توجيهك أو الأخطاء التي وقع فيها لتحسين مستواه..."
                                      class="w-full px-4 py-2.5 rounded-xl border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm"></textarea>
                            <p class="text-[11px] text-gray-400 mt-1">{{ __('ستظهر هذه الملاحظات في حساب الطالب عند استعراض نتيجة هذا الواجب.') }}</p>
                        </div>

                        <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-2">
                            <button type="button" onclick="closeOverrideModal()" class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl font-medium text-sm transition">
                                {{ __('إلغاء') }}
                            </button>
                            <button type="submit" style="background-color:#4f46e5;color:#ffffff;" class="px-6 py-2.5 rounded-xl font-bold text-sm transition shadow-sm flex items-center gap-1.5 hover:opacity-95">
                                <i data-lucide="check" class="w-4 h-4"></i>
                                <span>{{ __('اعتماد وحفظ الدرجة') }}</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function openOverrideModalFromButton(btn) {
            const d = btn.dataset;
            openOverrideModal(
                d.submissionId || '',
                d.studentName || '',
                d.score || '0',
                d.feedback || '',
                d.previewUrl || '',
                d.downloadUrl || '',
                d.fileType || '',
                d.fileName || ''
            );
        }

        function openOverrideModal(submissionId, studentName, currentScore, currentFeedback, previewUrl, downloadUrl, fileType, fileName) {
            const form = document.getElementById('overrideForm');
            form.action = `{{ url("/subjects/{$subject->id}/assignments/{$assignment->id}/submissions") }}/${encodeURIComponent(submissionId)}/override`;
            document.getElementById('modalStudentName').textContent = studentName;
            document.getElementById('modalScore').value = currentScore;
            document.getElementById('modalTeacherFeedback').value = currentFeedback;

            const previewContainer = document.getElementById('modalPreviewContainer');
            const fileActions = document.getElementById('modalFileActions');
            fileActions.innerHTML = '';
            previewContainer.innerHTML = '';

            if (!previewUrl) {
                previewContainer.innerHTML = `
                    <div class="text-center p-6 text-gray-400">
                        <i data-lucide="file-x" class="w-10 h-10 mx-auto mb-2 text-gray-300"></i>
                        <p class="text-sm font-medium">{{ __('لا يوجد ملف متاح للمعاينة أو تم حذفه مسبقاً لتوفير المساحة.') }}</p>
                    </div>`;
            } else {
                const openLink = document.createElement('a');
                openLink.href = previewUrl;
                openLink.target = '_blank';
                openLink.rel = 'noopener noreferrer';
                openLink.className = 'px-2.5 py-1 bg-white hover:bg-gray-100 text-gray-700 border border-gray-200 rounded-lg text-xs font-semibold flex items-center gap-1 transition';
                openLink.innerHTML = `<i data-lucide="external-link" class="w-3.5 h-3.5 text-indigo-600"></i><span>{{ __('فتح في نافذة جديدة') }}</span>`;

                const dlLink = document.createElement('a');
                dlLink.href = downloadUrl;
                dlLink.className = 'px-2.5 py-1 bg-white hover:bg-gray-100 text-gray-700 border border-gray-200 rounded-lg text-xs font-semibold flex items-center gap-1 transition';
                dlLink.innerHTML = `<i data-lucide="download" class="w-3.5 h-3.5 text-indigo-600"></i><span>{{ __('تحميل') }}</span>`;

                fileActions.appendChild(openLink);
                fileActions.appendChild(dlLink);

                const cleanType = (fileType || '').toLowerCase();
                if (['jpg', 'jpeg', 'png', 'webp', 'gif'].includes(cleanType)) {
                    const wrap = document.createElement('div');
                    wrap.className = 'w-full h-full flex items-center justify-center p-2';
                    const img = document.createElement('img');
                    img.src = previewUrl;
                    img.alt = 'Student solution';
                    img.className = 'max-h-[460px] max-w-full object-contain rounded-lg shadow-sm border border-gray-100 cursor-zoom-in';
                    img.addEventListener('click', () => window.open(previewUrl, '_blank', 'noopener,noreferrer'));
                    wrap.appendChild(img);
                    previewContainer.appendChild(wrap);
                } else if (cleanType === 'pdf') {
                    const iframe = document.createElement('iframe');
                    iframe.src = `${previewUrl}#toolbar=0`;
                    iframe.className = 'w-full h-[460px] rounded-lg border-0';
                    iframe.title = 'PDF Solution';
                    previewContainer.appendChild(iframe);
                } else {
                    const box = document.createElement('div');
                    box.className = 'text-center p-8';
                    box.innerHTML = `
                        <div class="w-14 h-14 bg-indigo-50 text-indigo-600 rounded-2xl flex items-center justify-center mx-auto mb-3">
                            <i data-lucide="file-text" class="w-7 h-7"></i>
                        </div>
                        <p class="js-file-name text-sm font-bold text-gray-800 mb-1"></p>
                        <p class="text-xs text-gray-500 mb-4">{{ __('هذا الملف بصيغة Word / نصية، يمكنك تحميله أو فتحه مباشرة.') }}</p>
                        <a class="js-dl-btn inline-flex items-center gap-1.5 px-4 py-2 text-white font-bold text-xs rounded-xl shadow-sm transition" style="background-color:#4f46e5;color:#ffffff;">
                            <i data-lucide="download" class="w-4 h-4"></i>
                            <span>{{ __('تحميل وفتح الملف') }}</span>
                        </a>`;
                    box.querySelector('.js-file-name').textContent = fileName || 'مستند إجابة الطالب';
                    box.querySelector('.js-dl-btn').href = downloadUrl;
                    previewContainer.appendChild(box);
                }
            }

            document.getElementById('overrideModal').classList.remove('hidden');
            if (window.lucide) {
                lucide.createIcons();
            }
        }

        function closeOverrideModal() {
            document.getElementById('overrideModal').classList.add('hidden');
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeOverrideModal();
            }
        });

        document.getElementById('overrideModal')?.addEventListener('click', (e) => {
            if (e.target.id === 'overrideModal') {
                closeOverrideModal();
            }
        });
    </script>
@endsection
