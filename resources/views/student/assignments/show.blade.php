@extends('layouts.app')

@section('content')
    <div class="max-w-4xl mx-auto space-y-8 pb-32">
        <!-- Header & Breadcrumbs -->
        <div class="flex items-center justify-between">
            <div>
                <a href="{{ route('student.assignments.index', $subject) }}" class="text-sm font-semibold text-blue-600 hover:text-blue-700 flex items-center gap-1 mb-2">
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    <span>{{ __('العودة لقائمة الواجبات') }}</span>
                </a>
                <h1 class="text-3xl font-extrabold text-gray-900">{{ $assignment->title }}</h1>
                <p class="text-gray-500 mt-1">{{ $subject->name }}</p>
            </div>
            <a href="{{ route('student.assignments.index', $subject) }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl font-medium text-sm transition">
                {{ __('جميع الواجبات') }}
            </a>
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

        <!-- Assignment Details & Instructions Card -->
        <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b pb-4">
                <div>
                    <span class="text-xs text-gray-400 block mb-1">{{ __('آخر موعد للتسليم:') }}</span>
                    <p class="text-sm font-bold text-red-600">{{ $assignment->due_time->format('Y-m-d h:i A') }}</p>
                </div>
                <div>
                    <span class="text-xs text-gray-400 block mb-1">{{ __('الدرجة الكلية:') }}</span>
                    <p class="text-sm font-black text-gray-900">{{ number_format($assignment->total_points, 1) }} {{ __('درجة') }}</p>
                </div>
                <div>
                    <span class="text-xs text-gray-400 block mb-1">{{ __('شروط الملف:') }}</span>
                    <p class="text-xs text-gray-600 font-medium">{{ strtoupper($assignment->allowed_file_types) }} ({{ __('حد أقصى') }} {{ $assignment->max_file_size_mb }}MB)</p>
                </div>
            </div>

            @if ($assignment->description)
                <div>
                    <h3 class="text-sm font-bold text-gray-800 mb-2">{{ __('نص الواجب والأسئلة المطلوبة:') }}</h3>
                    <div class="p-4 bg-gray-50 rounded-xl text-gray-700 text-sm whitespace-pre-line leading-relaxed">
                        {{ $assignment->description }}
                    </div>
                </div>
            @endif

            @if ($assignment->attachment_path)
                <div class="p-4 bg-blue-50 border border-blue-200 rounded-xl flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <i data-lucide="file-text" class="w-6 h-6 text-blue-600"></i>
                        <div>
                            <p class="text-sm font-bold text-blue-900">{{ __('ورقة أسئلة / شيت الواجب المرفق من المعلم') }}</p>
                            <p class="text-xs text-blue-700">{{ __('قم بتحميل الملف المرفق للاطلاع على الأسئلة وحلها.') }}</p>
                        </div>
                    </div>
                    <a href="{{ route('student.assignments.attachment', [$subject, $assignment]) }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold transition flex items-center gap-1.5 shrink-0">
                        <i data-lucide="download" class="w-4 h-4"></i>
                        <span>{{ __('تحميل الملف') }}</span>
                    </a>
                </div>
            @endif
        </div>

        <!-- Submission Status & Upload Section -->
        @if ($submission)
            <!-- Already Submitted Card -->
            <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm space-y-6">
                <div class="flex items-center justify-between border-b pb-4">
                    <h2 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                        <i data-lucide="file-check" class="w-6 h-6 text-emerald-600"></i>
                        <span>{{ __('حالة تسليمك للواجب') }}</span>
                    </h2>
                    @if ($submission->status === 'graded')
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            {{ __('تم التصحيح واحتساب الدرجة') }}
                        </span>
                    @elseif ($submission->status === 'missed')
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-red-50 text-red-700 border border-red-200">
                            {{ __('انتهى الموعد دون تسليم') }}
                        </span>
                    @else
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                            {{ __('تم التسليم (جاري التصحيح)') }}
                        </span>
                    @endif
                </div>

                <!-- Score Banner if Graded -->
                @if ($submission->score !== null)
                    <div class="p-6 rounded-2xl {{ $submission->score >= ($assignment->total_points * 0.5) ? 'bg-emerald-50 border border-emerald-200' : 'bg-red-50 border border-red-200' }} flex items-center justify-between">
                        <div>
                            <span class="text-xs font-bold {{ $submission->score >= ($assignment->total_points * 0.5) ? 'text-emerald-700' : 'text-red-700' }} block mb-1">
                                {{ __('الدرجة المحققة في الواجب:') }}
                            </span>
                            <div class="text-3xl font-black {{ $submission->score >= ($assignment->total_points * 0.5) ? 'text-emerald-800' : 'text-red-800' }}">
                                {{ number_format($submission->score, 1) }} <span class="text-lg font-normal text-gray-500">/ {{ number_format($assignment->total_points, 1) }}</span>
                            </div>
                        </div>
                        <div class="text-left text-xs text-gray-500">
                            <span>{{ __('تاريخ التصحيح:') }}</span><br>
                            <span class="font-medium text-gray-700">{{ $submission->graded_at ? $submission->graded_at->format('Y-m-d h:i A') : '' }}</span>
                        </div>
                    </div>
                @endif

                <!-- Feedback Section -->
                @if ($submission->teacher_feedback)
                    <div class="p-4 bg-amber-50 border border-amber-200 rounded-xl space-y-1">
                        <span class="text-xs font-bold text-amber-800 block flex items-center gap-1">
                            <i data-lucide="message-square" class="w-4 h-4 text-amber-600"></i>
                            {{ __('ملاحظات وتوجيهات المعلم:') }}
                        </span>
                        <p class="text-sm text-amber-900 leading-relaxed font-medium">{{ $submission->teacher_feedback }}</p>
                    </div>
                @endif

                @if ($submission->ai_feedback)
                    <div class="p-4 bg-indigo-50 border border-indigo-200 rounded-xl space-y-1">
                        <span class="text-xs font-bold text-indigo-800 block flex items-center gap-1">
                            <i data-lucide="bot" class="w-4 h-4 text-indigo-600"></i>
                            {{ __('تقرير التصحيح الذكي (AI Feedback):') }}
                        </span>
                        <p class="text-sm text-indigo-900 leading-relaxed">{{ $submission->ai_feedback }}</p>
                    </div>
                @endif

                <!-- Submission metadata -->
                <div class="text-xs text-gray-500 pt-2 flex flex-wrap items-center justify-between gap-4 border-t border-gray-100">
                    <div class="flex flex-wrap gap-4">
                        <span>{{ __('الملف المسلم:') }} <strong class="text-gray-700">{{ $submission->original_filename ?: 'ملف الواجب' }}</strong></span>
                        <span>{{ __('تاريخ الرفع:') }} <strong class="text-gray-700">{{ $submission->submitted_at ? $submission->submitted_at->format('Y-m-d h:i A') : '—' }}</strong></span>
                        @if ($submission->file_size_kb)
                            <span>{{ __('الحجم:') }} <strong class="text-gray-700">{{ $submission->file_size_kb }} KB</strong></span>
                        @endif
                    </div>
                    @if ($submission->hasFile())
                        <a href="{{ asset('storage/' . $submission->file_path) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold rounded-lg transition text-xs">
                            <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                            <span>{{ __('معاينة الملف الذي قمت بتسليمه') }}</span>
                        </a>
                    @endif
                </div>
            </div>
        @elseif ($assignment->requires_monthly_payment && !($paidThisMonth ?? false))
            <!-- Payment Required Warning Card -->
            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-8 text-center space-y-3">
                <div class="w-14 h-14 bg-amber-100 text-amber-600 rounded-2xl flex items-center justify-center mx-auto shadow-sm">
                    <i data-lucide="lock" class="w-7 h-7"></i>
                </div>
                <h3 class="text-xl font-bold text-amber-900">{{ __('يلزم سداد اشتراك الشهر لتسليم هذا الواجب') }}</h3>
                <p class="text-sm text-amber-800 max-w-md mx-auto leading-relaxed">
                    {{ __('هذا الواجب يتطلب سداد اشتراك الشهر الحالي لمادة (') . $subject->name . __('). يرجى مراجعة المعلم لتأكيد سداد الاشتراك حتى يتاح لك رفع الحل.') }}
                </p>
                <div class="pt-2">
                    <a href="{{ route('student.subjects.show', $subject) }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white font-bold rounded-xl text-sm transition shadow-sm">
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        <span>{{ __('العودة لصفحة المادة') }}</span>
                    </a>
                </div>
            </div>
        @elseif ($assignment->isOpen())
            <!-- Upload Form Card -->
            <form action="{{ route('student.assignments.submit', [$subject, $assignment]) }}" method="POST" enctype="multipart/form-data" class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm space-y-6">
                @csrf
                <div class="border-b pb-4">
                    <h2 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                        <i data-lucide="upload-cloud" class="w-6 h-6 text-blue-600"></i>
                        <span>{{ __('رفع حل الواجب') }}</span>
                    </h2>
                    <p class="text-xs text-gray-500 mt-1">{{ __('ارفع ملف الحل بصيغة PDF أو Word أو صورة واضحة لورقة الإجابة.') }}</p>
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">{{ __('اختر ملف الحل من جهازك') }} <span class="text-red-500">*</span></label>
                    <input type="file" name="submission_file" required accept=".pdf,.doc,.docx,.png,.jpg,.jpeg"
                           class="w-full text-sm text-gray-500 file:mr-4 file:py-3 file:px-6 file:rounded-xl file:border-0 file:text-sm file:font-bold file:bg-blue-600 file:text-white hover:file:bg-blue-700 transition cursor-pointer">
                    <p class="text-xs text-gray-500 mt-2">
                        {{ __('الصيغ المقبولة:') }} {{ $assignment->allowed_file_types }} • {{ __('أقصى حجم:') }} {{ $assignment->max_file_size_mb }}MB
                    </p>
                </div>

                <div class="pt-4 border-t flex items-center justify-end">
                    <button type="submit" class="px-8 py-3 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl transition shadow-md flex items-center gap-2">
                        <i data-lucide="upload" class="w-5 h-5"></i>
                        <span>{{ __('تسليم الواجب وتأكيد الإرسال') }}</span>
                    </button>
                </div>
            </form>
        @else
            <!-- Closed without submission Card -->
            <div class="bg-red-50 border border-red-200 rounded-2xl p-8 text-center space-y-3">
                <div class="w-12 h-12 bg-red-100 text-red-600 rounded-xl flex items-center justify-center mx-auto">
                    <i data-lucide="lock" class="w-6 h-6"></i>
                </div>
                <h3 class="text-lg font-bold text-red-900">{{ __('انتهى وقت تسليم هذا الواجب') }}</h3>
                <p class="text-sm text-red-700 max-w-md mx-auto">
                    {{ __('لقد انتهى الموعد النهائي المحدد لتسليم الواجب (') . $assignment->due_time->format('Y-m-d h:i A') . __(') ولم يعد بإمكانك رفع ملف جديد.') }}
                </p>
            </div>
        @endif
    </div>
@endsection
