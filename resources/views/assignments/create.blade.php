@extends('layouts.app')

@section('content')
    @php
        $isAr = app()->getLocale() === 'ar';
        $safeExtensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'webp'];
        $defaultSelectedExts = old('allowed_file_types', ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png']);
        if (is_string($defaultSelectedExts)) {
            $defaultSelectedExts = array_filter(array_map('trim', explode(',', $defaultSelectedExts)));
        }
    @endphp

    <div class="max-w-4xl mx-auto space-y-6 pb-12">
        <!-- Header -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <a href="{{ route('assignments.index', $subject) }}"
                   class="inline-flex items-center gap-1.5 text-xs font-bold text-indigo-600 hover:text-indigo-700 mb-2">
                    <i data-lucide="{{ $isAr ? 'arrow-right' : 'arrow-left' }}" class="w-4 h-4"></i>
                    <span>{{ __('العودة لقائمة الواجبات') }}</span>
                </a>
                <h1 class="text-2xl sm:text-3xl font-black text-slate-900">{{ __('إنشاء واجب جديد') }}</h1>
                <p class="text-sm text-slate-500 mt-1">{{ __('حدد المواعيد، الإجابة النموذجية، وشروط الملفات لتفعيل التصحيح الذكي.') }}</p>
            </div>
            @include('assignments._guide_modal')
        </div>

        @if ($errors->any())
            <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl">
                <p class="font-bold text-sm mb-2">{{ __('يرجى تصحيح الأخطاء التالية:') }}</p>
                <ul class="list-disc list-inside text-xs space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('assignments.store', $subject) }}" method="POST" enctype="multipart/form-data"
              class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-7 shadow-sm space-y-7">
            @csrf

            <!-- Basic Info -->
            <div class="space-y-4">
                <h2 class="text-base sm:text-lg font-bold text-slate-900 border-b border-slate-100 pb-2.5 flex items-center gap-2">
                    <i data-lucide="info" class="w-5 h-5 text-indigo-600"></i>
                    <span>{{ __('البيانات الأساسية للواجب') }}</span>
                </h2>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">{{ __('عنوان الواجب') }} <span class="text-rose-500">*</span></label>
                    <input type="text" name="title" value="{{ old('title') }}" required maxlength="255"
                           placeholder="مثال: واجب الدرس الأول - مسائل الباب الثالث"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition text-sm">
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">{{ __('وصف مختصر / أسئلة الواجب') }}</label>
                    <textarea name="description" rows="3" maxlength="5000"
                              placeholder="اكتب هنا نص الأسئلة أو التعليمات العامة للطلاب..."
                              class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition text-sm">{{ old('description') }}</textarea>
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">{{ __('إرفاق ورقة الأسئلة / شيت الواجب (اختياري)') }}</label>
                    <input type="file" name="attachment" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg,.webp"
                           class="w-full text-sm text-slate-500 border border-slate-200 rounded-xl p-2 bg-slate-50">
                    <p class="text-xs text-slate-500 mt-1">{{ __('يمكنك إرفاق ملف PDF أو Word أو صورة ليقوم الطالب بتحميلها وحلها (حد أقصى 20 ميجابايت).') }}</p>
                </div>
            </div>

            <!-- Timing & Points -->
            <div class="space-y-4">
                <h2 class="text-base sm:text-lg font-bold text-slate-900 border-b border-slate-100 pb-2.5 flex items-center gap-2">
                    <i data-lucide="clock" class="w-5 h-5 text-indigo-600"></i>
                    <span>{{ __('المواعيد والدرجات') }}</span>
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1.5">{{ __('وقت بدء إتاحة الواجب') }} <span class="text-rose-500">*</span></label>
                        <input type="datetime-local" name="start_time" value="{{ old('start_time', now()->format('Y-m-d\TH:i')) }}" required dir="ltr"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition text-sm text-start">
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1.5">{{ __('آخر موعد للتسليم') }} <span class="text-rose-500">*</span></label>
                        <input type="datetime-local" name="due_time" value="{{ old('due_time', now()->addDays(3)->format('Y-m-d\TH:i')) }}" required dir="ltr"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition text-sm text-start">
                        <p class="text-xs text-rose-600 mt-1">{{ __('إذا تأخر الطالب عن هذا الموعد، يُغلق التسليم ويحصل تلقائياً على صفر.') }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1.5">{{ __('الدرجة العظمى للواجب') }} <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.5" name="total_points" value="{{ old('total_points', 10.0) }}" required min="0.5" max="1000" dir="ltr"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition text-sm text-start">
                    </div>
                </div>
            </div>

            <!-- AI Model Answer & Rubric -->
            <div class="space-y-4">
                <h2 class="text-base sm:text-lg font-bold text-slate-900 border-b border-slate-100 pb-2.5 flex items-center gap-2">
                    <i data-lucide="bot" class="w-5 h-5 text-indigo-600"></i>
                    <span>{{ __('الإجابة النموذجية للتصحيح الذكي') }}</span>
                </h2>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">{{ __('الإجابة النموذجية ومعايير التصحيح') }}</label>
                    <textarea name="model_answer" rows="5" maxlength="10000"
                              placeholder="اكتب هنا الإجابات النموذجية المفصلة للأسئلة أو عناصر الإجابة، ليقوم النظام الذكي بمقارنة حل الطالب بها ومنحه الدرجة المناسبة..."
                              class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition text-sm">{{ old('model_answer') }}</textarea>
                    <p class="text-xs text-slate-500 mt-1">{{ __('يعتمد التصحيح الذكي على هذه الإجابة لتقييم حلول الطلاب بالعامية أو الفصحى وإعطاء ملاحظات عادلة لكل طالب.') }}</p>
                </div>
            </div>

            <!-- File Upload Limits & Targeting -->
            <div class="space-y-4">
                <h2 class="text-base sm:text-lg font-bold text-slate-900 border-b border-slate-100 pb-2.5 flex items-center gap-2">
                    <i data-lucide="settings" class="w-5 h-5 text-indigo-600"></i>
                    <span>{{ __('شروط الملفات وتحديد المجموعات') }}</span>
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1.5">{{ __('الحد الأقصى لحجم الملف المرفوع (ميجابايت)') }}</label>
                        <input type="number" name="max_file_size_mb" value="{{ old('max_file_size_mb', 10) }}" min="1" max="20" required dir="ltr"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition text-sm text-start">
                        <p class="text-xs text-slate-500 mt-1">{{ __('حد أقصى 20 ميجابايت لكل طالب للحفاظ على سرعة ومساحة المنصة.') }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1.5">{{ __('الصيغ المسموح للطلاب برفعها') }}</label>
                        <div class="flex flex-wrap gap-2 p-3 rounded-xl border border-slate-200 bg-slate-50">
                            @foreach ($safeExtensions as $ext)
                                <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-slate-200 cursor-pointer text-xs font-bold text-slate-700 hover:border-indigo-300">
                                    <input type="checkbox" name="allowed_file_types[]" value="{{ $ext }}"
                                           @checked(in_array($ext, $defaultSelectedExts, true))
                                           class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    <span class="uppercase">{{ $ext }}</span>
                                </label>
                            @endforeach
                        </div>
                        <p class="text-xs text-slate-500 mt-1">{{ __('يُسمح فقط بالصيغ الآمنة. ملفات DOCX وPDF النصي يدعمها التصحيح الذكي الجماعي، أما الصور وPDF المصوّر وDOC فتُرفع للمراجعة اليدوية فقط (بدون درجات تلقائية).') }}</p>
                        <p id="extWarning" class="hidden text-xs text-rose-600 font-bold mt-1">{{ __('يجب اختيار صيغة ملف واحدة على الأقل.') }}</p>
                    </div>
                </div>

                <!-- Monthly Payment Requirement Toggle (hidden=0 preserves unchecked state on validation error) -->
                <div class="p-4 bg-indigo-50/70 border border-indigo-200 rounded-xl flex items-start gap-3">
                    <input type="hidden" name="requires_monthly_payment" value="0">
                    <input type="checkbox" id="requires_monthly_payment" name="requires_monthly_payment" value="1"
                           {{ old('requires_monthly_payment', '1') == '1' ? 'checked' : '' }}
                           class="mt-1 w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <label for="requires_monthly_payment" class="cursor-pointer">
                        <span class="block text-sm font-bold text-slate-900">{{ __('اشتراط سداد اشتراك الشهر الحالي لتسليم الواجب') }}</span>
                        <span class="block text-xs text-slate-500 mt-0.5">{{ __('عند التفعيل، لن يتمكن أي طالب من تسليم أو رفع حل الواجب إلا إذا كان مسدداً لاشتراك الشهر الحالي لهذه المادة.') }}</span>
                    </label>
                </div>

                @if ($groups->isNotEmpty())
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">{{ __('تحديد المجموعات الموجه لها الواجب (اختياري)') }}</label>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 p-4 bg-slate-50 rounded-xl border border-slate-200">
                            @foreach ($groups as $group)
                                <label class="flex items-center gap-2 cursor-pointer text-sm">
                                    <input type="checkbox" name="groups[]" value="{{ $group->id }}"
                                           {{ in_array($group->id, old('groups', [])) ? 'checked' : '' }}
                                           class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    <span class="text-slate-800 font-medium">{{ $group->name }}</span>
                                </label>
                            @endforeach
                        </div>
                        <p class="text-xs text-slate-500 mt-1">{{ __('إذا لم تحدد أي مجموعة، سيكون الواجب متاحاً لجميع طلاب المادة تلقائياً.') }}</p>
                    </div>
                @endif
            </div>

            <!-- Submit (Unified 3lemne Indigo Primary CTA) -->
            <div class="pt-5 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('assignments.index', $subject) }}"
                   class="px-5 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-sm font-bold rounded-xl transition">
                    {{ __('إلغاء') }}
                </a>
                <button type="submit"
                        style="background-color:#4f46e5;color:#ffffff;"
                        class="px-7 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl transition shadow-sm flex items-center gap-2">
                    <i data-lucide="check" class="w-4 h-4"></i>
                    <span>{{ __('حفظ ونشر الواجب') }}</span>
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
