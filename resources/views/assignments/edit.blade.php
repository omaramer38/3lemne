@extends('layouts.app')

@section('content')
    <div class="max-w-4xl mx-auto space-y-8 pb-32">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <a href="{{ route('assignments.show', [$subject, $assignment]) }}" class="text-sm font-semibold text-blue-600 hover:text-blue-700 flex items-center gap-1 mb-2">
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    <span>{{ __('العودة لتفاصيل الواجب') }}</span>
                </a>
                <h1 class="text-3xl font-extrabold text-gray-900">{{ __('تعديل الواجب') }}</h1>
                <p class="text-gray-500 mt-1">{{ $assignment->title }}</p>
            </div>
            @include('assignments._guide_modal')
        </div>

        @if ($errors->any())
            <div class="p-4 bg-red-50 border border-red-200 text-red-800 rounded-xl">
                <p class="font-bold mb-2">{{ __('يرجى تصحيح الأخطاء التالية:') }}</p>
                <ul class="list-disc list-inside text-sm space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('assignments.update', [$subject, $assignment]) }}" method="POST" enctype="multipart/form-data" class="bg-white border border-gray-200 rounded-2xl p-8 shadow-sm space-y-6">
            @csrf
            @method('PATCH')

            <!-- Basic Info -->
            <div class="space-y-4">
                <h2 class="text-lg font-bold text-gray-900 border-b pb-2 flex items-center gap-2">
                    <i data-lucide="info" class="w-5 h-5 text-blue-600"></i>
                    <span>{{ __('البيانات الأساسية للواجب') }}</span>
                </h2>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">{{ __('عنوان الواجب') }} <span class="text-red-500">*</span></label>
                    <input type="text" name="title" value="{{ old('title', $assignment->title) }}" required
                           class="w-full px-4 py-2.5 rounded-xl border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">{{ __('وصف مختصر / أسئلة الواجب') }}</label>
                    <textarea name="description" rows="3"
                              class="w-full px-4 py-2.5 rounded-xl border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">{{ old('description', $assignment->description) }}</textarea>
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">{{ __('تغيير ورقة الأسئلة المرفقة (اختياري)') }}</label>
                    @if ($assignment->attachment_path)
                        <div class="mb-2 p-2 bg-indigo-50 rounded-lg text-xs text-indigo-700 flex items-center justify-between">
                            <span>{{ __('يوجد ملف مرفق حالياً') }}</span>
                            <a href="{{ route('assignments.attachment.download', [$subject, $assignment]) }}" class="underline font-bold">{{ __('تحميل الملف الحالي') }}</a>
                        </div>
                    @endif
                    <input type="file" name="attachment" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg,.webp"
                           class="w-full text-sm text-gray-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 transition">
                </div>
            </div>

            <!-- Timing & Points -->
            <div class="space-y-4 pt-4">
                <h2 class="text-lg font-bold text-gray-900 border-b pb-2 flex items-center gap-2">
                    <i data-lucide="clock" class="w-5 h-5 text-blue-600"></i>
                    <span>{{ __('المواعيد والدرجات') }}</span>
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">{{ __('وقت بدء إتاحة الواجب') }} <span class="text-red-500">*</span></label>
                        <input type="datetime-local" name="start_time" value="{{ old('start_time', $assignment->start_time->format('Y-m-d\TH:i')) }}" required
                               class="w-full px-4 py-2.5 rounded-xl border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">{{ __('آخر موعد للتسليم') }} <span class="text-red-500">*</span></label>
                        <input type="datetime-local" name="due_time" value="{{ old('due_time', $assignment->due_time->format('Y-m-d\TH:i')) }}" required dir="ltr"
                               class="w-full px-4 py-2.5 rounded-xl border border-gray-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">{{ __('الدرجة العظمى للواجب') }} <span class="text-red-500">*</span></label>
                        <input type="number" step="0.5" name="total_points" value="{{ old('total_points', $assignment->total_points) }}" required min="0.5" max="1000" dir="ltr"
                               class="w-full px-4 py-2.5 rounded-xl border border-gray-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                    </div>
                </div>
            </div>

            <!-- AI Model Answer & Rubric -->
            <div class="space-y-4 pt-4">
                <h2 class="text-lg font-bold text-gray-900 border-b pb-2 flex items-center gap-2">
                    <i data-lucide="bot" class="w-5 h-5 text-indigo-600"></i>
                    <span>{{ __('الإجابة النموذجية للتصحيح الذكي') }}</span>
                </h2>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">{{ __('الإجابة النموذجية ومعايير التصحيح') }}</label>
                    <textarea name="model_answer" rows="5" maxlength="10000"
                              class="w-full px-4 py-2.5 rounded-xl border border-gray-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">{{ old('model_answer', $assignment->model_answer) }}</textarea>
                </div>
            </div>

            <!-- File Upload Limits & Targeting -->
            <div class="space-y-4 pt-4">
                <h2 class="text-lg font-bold text-gray-900 border-b pb-2 flex items-center gap-2">
                    <i data-lucide="settings" class="w-5 h-5 text-indigo-600"></i>
                    <span>{{ __('شروط الملفات وتحديد المجموعات') }}</span>
                </h2>

                @php
                    $rawAllowed = old('allowed_file_types', $assignment->allowed_file_types ?? 'pdf,doc,docx,jpg,jpeg,png');
                    $selectedExts = is_array($rawAllowed)
                        ? array_map('strtolower', $rawAllowed)
                        : array_filter(array_map(fn ($e) => ltrim(strtolower(trim($e)), '.'), explode(',', (string) $rawAllowed)));
                    $availableExts = ['pdf' => 'PDF', 'doc' => 'DOC', 'docx' => 'DOCX', 'jpg' => 'JPG', 'jpeg' => 'JPEG', 'png' => 'PNG', 'webp' => 'WEBP'];
                @endphp

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">{{ __('الحد الأقصى لحجم الملف المرفوع (MB)') }}</label>
                        <input type="number" name="max_file_size_mb" value="{{ old('max_file_size_mb', $assignment->max_file_size_mb) }}" min="1" max="20" required dir="ltr"
                               class="w-full px-4 py-2.5 rounded-xl border border-gray-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">{{ __('الصيغ المسموح للطلاب برفعها') }}</label>
                        <div class="flex flex-wrap gap-2 p-2.5 rounded-xl border border-gray-300 bg-gray-50">
                            @foreach ($availableExts as $ext => $label)
                                <label class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-white border border-gray-200 rounded-lg text-xs font-bold text-gray-700 cursor-pointer">
                                    <input type="checkbox" name="allowed_file_types[]" value="{{ $ext }}"
                                           {{ in_array($ext, $selectedExts, true) ? 'checked' : '' }}
                                           class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                    <span dir="ltr">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        <p class="text-xs text-gray-500 mt-1">{{ __('ملفات DOCX وPDF النصي يدعمها التصحيح الذكي الجماعي، أما الصور وPDF المصوّر وDOC فتُرفع للمراجعة اليدوية فقط (بدون درجات تلقائية).') }}</p>
                        <p id="extWarning" class="hidden text-xs text-rose-600 font-bold mt-1">{{ __('يجب اختيار صيغة ملف واحدة على الأقل.') }}</p>
                    </div>
                </div>

                <!-- Monthly Payment Requirement Toggle -->
                <div class="p-4 bg-indigo-50/70 border border-indigo-200 rounded-xl flex items-start gap-3">
                    <input type="hidden" name="requires_monthly_payment" value="0">
                    <input type="checkbox" id="requires_monthly_payment" name="requires_monthly_payment" value="1"
                           {{ old('requires_monthly_payment', $assignment->requires_monthly_payment ? '1' : '0') == '1' ? 'checked' : '' }}
                           class="mt-1 w-5 h-5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                    <label for="requires_monthly_payment" class="cursor-pointer">
                        <span class="block text-sm font-bold text-gray-900">{{ __('اشتراط سداد اشتراك الشهر الحالي لتسليم الواجب') }}</span>
                        <span class="block text-xs text-gray-500 mt-0.5">{{ __('عند التفعيل، لن يتمكن أي طالب من تسليم أو رفع حل الواجب إلا إذا كان مسدداً لاشتراك الشهر الحالي لهذه المادة.') }}</span>
                    </label>
                </div>

                @if ($groups->isNotEmpty())
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">{{ __('تحديد المجموعات الموجه لها الواجب') }}</label>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 p-4 bg-gray-50 rounded-xl border border-gray-200">
                            @foreach ($groups as $group)
                                <label class="flex items-center gap-2 cursor-pointer text-sm">
                                    <input type="checkbox" name="groups[]" value="{{ $group->id }}"
                                           {{ in_array($group->id, old('groups', $selectedGroups)) ? 'checked' : '' }}
                                           class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    <span class="text-gray-800 font-medium">{{ $group->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <!-- Submit -->
            <div class="pt-6 border-t flex items-center justify-end gap-3">
                <a href="{{ route('assignments.show', [$subject, $assignment]) }}" class="px-6 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold rounded-xl transition">
                    {{ __('إلغاء') }}
                </a>
                <button type="submit" style="background-color:#4f46e5;color:#ffffff;" class="px-8 py-2.5 font-bold rounded-xl transition shadow-md flex items-center gap-2 hover:opacity-95">
                    <i data-lucide="check" class="w-5 h-5"></i>
                    <span>{{ __('تحديث الواجب') }}</span>
                </button>
            </div>
        </form>
    </div>
    <script>
        document.querySelector('form[action*="assignments"]')?.addEventListener('submit', function (e) {
            const checked = this.querySelectorAll('input[name="allowed_file_types[]"]:checked').length;
            const warn = document.getElementById('extWarning');
            if (checked === 0) {
                e.preventDefault();
                warn?.classList.remove('hidden');
                warn?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            } else {
                warn?.classList.add('hidden');
            }
        });
    </script>
@endsection
