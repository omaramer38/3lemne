@extends('layouts.app')

@section('content')
    <div class="max-w-4xl mx-auto space-y-8 pb-32">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <a href="{{ route('assignments.index', $subject) }}" class="text-sm font-semibold text-blue-600 hover:text-blue-700 flex items-center gap-1 mb-2">
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    <span>{{ __('العودة لقائمة الواجبات') }}</span>
                </a>
                <h1 class="text-3xl font-extrabold text-gray-900">{{ __('إنشاء واجب جديد') }}</h1>
                <p class="text-gray-500 mt-1">{{ __('حدد المواعيد، الإجابة النموذجية، وشروط الملفات لتفعيل التصحيح الذكي.') }}</p>
            </div>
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

        <form action="{{ route('assignments.store', $subject) }}" method="POST" enctype="multipart/form-data" class="bg-white border border-gray-200 rounded-2xl p-8 shadow-sm space-y-6">
            @csrf

            <!-- Basic Info -->
            <div class="space-y-4">
                <h2 class="text-lg font-bold text-gray-900 border-b pb-2 flex items-center gap-2">
                    <i data-lucide="info" class="w-5 h-5 text-blue-600"></i>
                    <span>{{ __('البيانات الأساسية للواجب') }}</span>
                </h2>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">{{ __('عنوان الواجب') }} <span class="text-red-500">*</span></label>
                    <input type="text" name="title" value="{{ old('title') }}" required placeholder="مثال: واجب الدرس الأول - مسائل الباب الثالث"
                           class="w-full px-4 py-2.5 rounded-xl border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">{{ __('وصف مختصر / أسئلة الواجب') }}</label>
                    <textarea name="description" rows="3" placeholder="اكتب هنا نص الأسئلة أو التعليمات العامة للطلاب..."
                              class="w-full px-4 py-2.5 rounded-xl border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">{{ old('description') }}</textarea>
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">{{ __('إرفاق ورقة الأسئلة / شيت الواجب (اختياري)') }}</label>
                    <input type="file" name="attachment" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg"
                           class="w-full text-sm text-gray-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 transition">
                    <p class="text-xs text-gray-500 mt-1">{{ __('يمكنك إرفاق ملف PDF أو Word أو صورة ليقوم الطالب بتحميلها وحلها (حد أقصى 20 ميجابايت).') }}</p>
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
                        <input type="datetime-local" name="start_time" value="{{ old('start_time', now()->format('Y-m-d\TH:i')) }}" required
                               class="w-full px-4 py-2.5 rounded-xl border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">{{ __('آخر موعد للتسليم (Deadline)') }} <span class="text-red-500">*</span></label>
                        <input type="datetime-local" name="due_time" value="{{ old('due_time', now()->addDays(3)->format('Y-m-d\TH:i')) }}" required
                               class="w-full px-4 py-2.5 rounded-xl border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                        <p class="text-xs text-red-600 mt-1">{{ __('إذا تأخر الطالب عن هذا الموعد، يُغلق التسليم ويحصل تلقائياً على صفر.') }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">{{ __('الدرجة العظمى للواجب') }} <span class="text-red-500">*</span></label>
                        <input type="number" step="0.5" name="total_points" value="{{ old('total_points', 10.0) }}" required min="1" max="1000"
                               class="w-full px-4 py-2.5 rounded-xl border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                    </div>
                </div>
            </div>

            <!-- AI Model Answer & Rubric -->
            <div class="space-y-4 pt-4">
                <h2 class="text-lg font-bold text-gray-900 border-b pb-2 flex items-center gap-2">
                    <i data-lucide="bot" class="w-5 h-5 text-indigo-600"></i>
                    <span>{{ __('الإجابة النموذجية للتصحيح الذكي (AI Model Answer)') }}</span>
                </h2>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">{{ __('الإجابة النموذجية ومعايير التصحيح') }}</label>
                    <textarea name="model_answer" rows="5" placeholder="اكتب هنا الإجابات النموذجية المفصلة للأسئلة أو عناصر الإجابة، ليقوم الذكاء الاصطناعي (Qwen) بمقارنة حل الطالب بها ومنحه الدرجة المناسبة..."
                              class="w-full px-4 py-2.5 rounded-xl border border-gray-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">{{ old('model_answer') }}</textarea>
                    <p class="text-xs text-gray-500 mt-1">{{ __('سيعتمد الذكاء الاصطناعي على هذه الإجابة لتقييم حلول الطلاب بالعامية أو الفصحى وإعطاء تغذية راجعة عادلة لكل طالب.') }}</p>
                </div>
            </div>

            <!-- File Upload Limits & Targeting -->
            <div class="space-y-4 pt-4">
                <h2 class="text-lg font-bold text-gray-900 border-b pb-2 flex items-center gap-2">
                    <i data-lucide="settings" class="w-5 h-5 text-blue-600"></i>
                    <span>{{ __('شروط الملفات وتحديد المجموعات') }}</span>
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">{{ __('الحد الأقصى لحجم الملف المرفوع (MB)') }}</label>
                        <input type="number" name="max_file_size_mb" value="{{ old('max_file_size_mb', 10) }}" min="1" max="50" required
                               class="w-full px-4 py-2.5 rounded-xl border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                        <p class="text-xs text-gray-500 mt-1">{{ __('حجم الملف المسموح لكل طالب لترشيد مساحة السيرفر (افتراضياً 10MB).') }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">{{ __('الصيغ المسموح للطلاب برفعها') }}</label>
                        <input type="text" name="allowed_file_types" value="{{ old('allowed_file_types', 'pdf,doc,docx,jpg,jpeg,png') }}" required
                               class="w-full px-4 py-2.5 rounded-xl border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                        <p class="text-xs text-gray-500 mt-1">{{ __('مفصولة بفاصلة (مثال: pdf,doc,docx,jpg,jpeg,png).') }}</p>
                    </div>
                </div>

                <!-- Monthly Payment Requirement Toggle -->
                <div class="p-4 bg-indigo-50/70 border border-indigo-200 rounded-xl flex items-start gap-3">
                    <input type="checkbox" id="requires_monthly_payment" name="requires_monthly_payment" value="1"
                           {{ old('requires_monthly_payment', '1') == '1' ? 'checked' : '' }}
                           class="mt-1 w-5 h-5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                    <label for="requires_monthly_payment" class="cursor-pointer">
                        <span class="block text-sm font-bold text-gray-900">{{ __('اشتراط سداد اشتراك الشهر الحالي لتسليم الواجب') }}</span>
                        <span class="block text-xs text-gray-500 mt-0.5">{{ __('عند التفعيل، لن يتمكن أي طالب من تسليم أو رفع حل الواجب إلا إذا كان مسدداً لاشتراك الشهر الحالي لهذه المادة.') }}</span>
                    </label>
                </div>

                @if ($groups->isNotEmpty())
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">{{ __('تحديد المجموعات الموجه لها الواجب (اختياري)') }}</label>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 p-4 bg-gray-50 rounded-xl border border-gray-200">
                            @foreach ($groups as $group)
                                <label class="flex items-center gap-2 cursor-pointer text-sm">
                                    <input type="checkbox" name="groups[]" value="{{ $group->id }}"
                                           {{ in_array($group->id, old('groups', [])) ? 'checked' : '' }}
                                           class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    <span class="text-gray-800 font-medium">{{ $group->name }}</span>
                                </label>
                            @endforeach
                        </div>
                        <p class="text-xs text-gray-500 mt-1">{{ __('إذا لم تحدد أي مجموعة، سيكون الواجب متاحاً لجميع طلاب المادة تلقائياً.') }}</p>
                    </div>
                @endif
            </div>

            <!-- Submit -->
            <div class="pt-6 border-t flex items-center justify-end gap-3">
                <a href="{{ route('assignments.index', $subject) }}" class="px-6 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold rounded-xl transition">
                    {{ __('إلغاء') }}
                </a>
                <button type="submit" class="px-8 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl transition shadow-md flex items-center gap-2">
                    <i data-lucide="check" class="w-5 h-5"></i>
                    <span>{{ __('حفظ ونشر الواجب') }}</span>
                </button>
            </div>
        </form>
    </div>
@endsection
