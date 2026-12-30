@extends('layouts.app')

@section('content')
    @php
        $isAr = app()->getLocale() === 'ar';
        $safeExtensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'webp'];
        $rawAllowed = old('allowed_file_types', $assignment->allowed_file_types ?? 'pdf,doc,docx,jpg,jpeg,png');
        $selectedExts = is_array($rawAllowed)
            ? array_map('strtolower', $rawAllowed)
            : array_filter(array_map(fn ($e) => ltrim(strtolower(trim($e)), '.'), explode(',', (string) $rawAllowed)));
    @endphp

    <style>
        .asg-form-wrap { max-width: 900px; margin: 0 auto; padding-bottom: 56px; display: flex; flex-direction: column; gap: 20px; }
        .asg-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 18px; padding: 24px; box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04); }
        .asg-header-card { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; }
        .asg-section-head { display: flex; align-items: center; gap: 12px; padding-bottom: 14px; margin-bottom: 18px; border-bottom: 1px solid #f1f5f9; }
        .asg-icon-pill { width: 38px; height: 38px; border-radius: 11px; background: #eef2ff; color: #4f46e5; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .asg-section-title { font-size: 16px; font-weight: 800; color: #0f172a; margin: 0; line-height: 1.3; }
        .asg-section-sub { font-size: 12px; color: #64748b; margin: 2px 0 0; line-height: 1.4; }
        .asg-fields { display: flex; flex-direction: column; gap: 16px; }
        .asg-label { display: block; font-size: 13px; font-weight: 700; color: #334155; margin-bottom: 7px; }
        .asg-input, .asg-textarea {
            width: 100%; box-sizing: border-box; padding: 10px 14px; border-radius: 12px;
            border: 1px solid #cbd5e1; background: #f8fafc; color: #0f172a; font-size: 14px;
            transition: border-color 0.15s, background-color 0.15s, box-shadow 0.15s;
        }
        .asg-input { height: 44px; }
        .asg-textarea { min-height: 104px; resize: vertical; line-height: 1.6; }
        .asg-input:focus, .asg-textarea:focus { outline: none; background: #ffffff; border-color: #4f46e5; box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.14); }
        .asg-hint { font-size: 12px; color: #64748b; margin: 7px 0 0; line-height: 1.5; }
        .asg-grid-3 { display: grid; grid-template-columns: 1fr 1fr 170px; gap: 16px; align-items: start; }
        .asg-grid-files { display: grid; grid-template-columns: 200px 1fr; gap: 16px; align-items: start; }
        .asg-grid-groups { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 10px; padding: 14px; border-radius: 12px; border: 1px solid #e2e8f0; background: #f8fafc; }
        .asg-upload-box {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
            padding: 14px 16px; border: 1.5px dashed #cbd5e1; border-radius: 14px; background: #f8fafc;
        }
        .asg-upload-btn {
            display: inline-flex; align-items: center; gap: 8px; padding: 9px 16px; border-radius: 10px;
            background: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe; font-size: 13px; font-weight: 700; cursor: pointer;
        }
        .asg-ext-wrap { display: flex; flex-wrap: wrap; gap: 8px; padding: 10px 12px; border-radius: 12px; border: 1px solid #cbd5e1; background: #f8fafc; }
        .asg-ext-chip {
            display: inline-flex; align-items: center; gap: 6px; padding: 6px 11px; border-radius: 9px;
            background: #ffffff; border: 1px solid #e2e8f0; font-size: 12px; font-weight: 700; color: #334155; cursor: pointer;
        }
        .asg-toggle-card { display: flex; align-items: flex-start; gap: 12px; padding: 16px; border-radius: 14px; background: #eef2ff; border: 1px solid #c7d2fe; cursor: pointer; }
        .asg-actions { display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 12px; }
        .asg-btn-secondary { display: inline-flex; align-items: center; justify-content: center; padding: 11px 22px; border-radius: 12px; background: #ffffff; border: 1px solid #cbd5e1; color: #334155; font-size: 14px; font-weight: 700; }
        .asg-btn-primary { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 11px 28px; border-radius: 12px; background-color: #4f46e5; color: #ffffff; border: none; font-size: 14px; font-weight: 700; cursor: pointer; box-shadow: 0 2px 6px rgba(79, 70, 229, 0.28); }
        @media (max-width: 768px) {
            .asg-card { padding: 18px; }
            .asg-grid-3, .asg-grid-files { grid-template-columns: 1fr; }
        }
    </style>

    <div class="asg-form-wrap">
        <!-- Header Card -->
        <div class="asg-card asg-header-card">
            <div>
                <a href="{{ route('assignments.show', [$subject, $assignment]) }}"
                   class="inline-flex items-center gap-1.5 text-xs font-bold text-indigo-600 hover:text-indigo-700" style="margin-bottom:8px;">
                    <i data-lucide="{{ $isAr ? 'arrow-right' : 'arrow-left' }}" class="w-4 h-4"></i>
                    <span>{{ __('العودة لتفاصيل الواجب') }}</span>
                </a>
                <h1 class="text-2xl sm:text-3xl font-black text-slate-900" style="margin:0;">{{ __('تعديل الواجب') }}</h1>
                <p class="text-sm text-slate-500" style="margin:6px 0 0;">{{ $assignment->title }}</p>
            </div>
            @include('assignments._guide_modal')
        </div>

        @if ($errors->any())
            <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl">
                <p class="font-bold text-sm" style="margin:0 0 6px;">{{ __('يرجى تصحيح الأخطاء التالية:') }}</p>
                <ul class="list-disc list-inside text-xs space-y-1" style="margin:0;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="assignmentEditForm" action="{{ route('assignments.update', [$subject, $assignment]) }}" method="POST" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:20px;">
            @csrf
            @method('PATCH')

            <!-- Card 1: Basic Info -->
            <div class="asg-card">
                <div class="asg-section-head">
                    <span class="asg-icon-pill"><i data-lucide="file-text" class="w-5 h-5"></i></span>
                    <div>
                        <h2 class="asg-section-title">{{ __('البيانات الأساسية للواجب') }}</h2>
                        <p class="asg-section-sub">{{ __('تحديث العنوان أو التعليمات أو ورقة الأسئلة المرفقة.') }}</p>
                    </div>
                </div>

                <div class="asg-fields">
                    <div>
                        <label class="asg-label" for="asgTitle">{{ __('عنوان الواجب') }} <span class="text-rose-500">*</span></label>
                        <input id="asgTitle" type="text" name="title" value="{{ old('title', $assignment->title) }}" required maxlength="255" class="asg-input">
                    </div>

                    <div>
                        <label class="asg-label" for="asgDesc">{{ __('وصف مختصر / أسئلة الواجب') }}</label>
                        <textarea id="asgDesc" name="description" rows="3" maxlength="5000" class="asg-textarea">{{ old('description', $assignment->description) }}</textarea>
                    </div>

                    <div>
                        <label class="asg-label">{{ __('تغيير ورقة الأسئلة المرفقة (اختياري)') }}</label>
                        @if ($assignment->attachment_path)
                            <div style="margin-bottom:10px;padding:10px 14px;border-radius:10px;background:#eef2ff;border:1px solid #c7d2fe;display:flex;align-items:center;justify-content:space-between;font-size:12px;color:#3730a3;">
                                <span>{{ __('يوجد ملف مرفق حالياً') }}</span>
                                <a href="{{ route('assignments.attachment.download', [$subject, $assignment]) }}" class="underline font-bold">{{ __('تحميل الملف الحالي') }}</a>
                            </div>
                        @endif
                        <div class="asg-upload-box">
                            <div style="display:flex;align-items:center;gap:12px;min-width:0;">
                                <label for="asgAttachment" class="asg-upload-btn">
                                    <i data-lucide="upload-cloud" class="w-4 h-4"></i>
                                    <span>{{ __('اختيار ملف جديد') }}</span>
                                </label>
                                <input id="asgAttachment" type="file" name="attachment" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg,.webp" style="display:none;">
                                <span id="asgAttachmentName" class="text-xs text-slate-500 font-medium">{{ __('لم يتم اختيار ملف جديد') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 2: Timing & Points -->
            <div class="asg-card">
                <div class="asg-section-head">
                    <span class="asg-icon-pill"><i data-lucide="clock" class="w-5 h-5"></i></span>
                    <div>
                        <h2 class="asg-section-title">{{ __('المواعيد والدرجات') }}</h2>
                        <p class="asg-section-sub">{{ __('تعديل فترة التسليم أو الدرجة العظمى.') }}</p>
                    </div>
                </div>

                <div class="asg-grid-3">
                    <div>
                        <label class="asg-label" for="asgStart">{{ __('وقت بدء إتاحة الواجب') }} <span class="text-rose-500">*</span></label>
                        <input id="asgStart" type="datetime-local" name="start_time" value="{{ old('start_time', $assignment->start_time->format('Y-m-d\TH:i')) }}" required dir="ltr" class="asg-input">
                    </div>

                    <div>
                        <label class="asg-label" for="asgDue">{{ __('آخر موعد للتسليم') }} <span class="text-rose-500">*</span></label>
                        <input id="asgDue" type="datetime-local" name="due_time" value="{{ old('due_time', $assignment->due_time->format('Y-m-d\TH:i')) }}" required dir="ltr" class="asg-input">
                    </div>

                    <div>
                        <label class="asg-label" for="asgPoints">{{ __('الدرجة العظمى') }} <span class="text-rose-500">*</span></label>
                        <input id="asgPoints" type="number" step="0.5" name="total_points" value="{{ old('total_points', $assignment->total_points) }}" required min="0.5" max="1000" dir="ltr" class="asg-input">
                    </div>
                </div>
            </div>

            <!-- Card 3: AI Model Answer -->
            <div class="asg-card">
                <div class="asg-section-head">
                    <span class="asg-icon-pill"><i data-lucide="sparkles" class="w-5 h-5"></i></span>
                    <div>
                        <h2 class="asg-section-title">{{ __('نظام التصحيح ومفاتيح الإجابة') }}</h2>
                        <p class="asg-section-sub">{{ __('اختر التصحيح التلقائي الفوري بمفاتيح الإجابة أو التصحيح اليدوي أو الذكي.') }}</p>
                    </div>
                </div>

                @php $selectedGradingMode = old('grading_mode', $assignment->grading_mode ?? 'manual'); @endphp
                <div class="asg-fields" style="display:flex; flex-direction:column; gap:1rem;">
                    <div>
                        <label class="asg-label" for="asgGradingMode">{{ __('نوع التصحيح') }}</label>
                        <select id="asgGradingMode" name="grading_mode" class="asg-input"
                            style="min-height: 46px; line-height: 1.5 !important; padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; padding-inline-start: 0.875rem !important; padding-inline-end: 2rem !important;">
                            <option value="structured" @selected($selectedGradingMode === 'structured')>{{ __('تصحيح تلقائي فوري (مفاتيح إجابة سطر بسطر)') }}</option>
                            <option value="manual" @selected($selectedGradingMode === 'manual')>{{ __('تصحيح يدوي من المعلم') }}</option>
                            <option value="ai" @selected($selectedGradingMode === 'ai')>{{ __('تصحيح ذكي (AI)') }}</option>
                        </select>
                    </div>

                    <div id="asgStructuredWrap" style="{{ $selectedGradingMode === 'structured' ? '' : 'display:none;' }}">
                        <label class="asg-label" for="asgStructuredKey">{{ __('مفاتيح الإجابة الصحيحة (كل إجابة في سطر)') }}</label>
                        <textarea id="asgStructuredKey" name="structured_answer_key" rows="5" maxlength="5000" dir="auto"
                                  class="asg-textarea" style="min-height:130px; font-family: ui-monospace, monospace;">{{ old('structured_answer_key', $assignment->structured_answer_key) }}</textarea>
                        <div style="margin-top:0.875rem;">
                            <label class="asg-label" for="asgFormatHint">{{ __('توضيح طريقة كتابة الإجابة للطالب') }}</label>
                            <input id="asgFormatHint" type="text" name="answer_format_hint" maxlength="500"
                                   value="{{ old('answer_format_hint', $assignment->answer_format_hint) }}"
                                   class="asg-input">
                        </div>
                    </div>

                    <div>
                        <label class="asg-label" for="asgModelAnswer">{{ __('الإجابة النموذجية ومعايير التصحيح (اختياري / للتدريب)') }}</label>
                        <textarea id="asgModelAnswer" name="model_answer" rows="4" maxlength="10000" class="asg-textarea" style="min-height:110px;">{{ old('model_answer', $assignment->model_answer) }}</textarea>
                    </div>
                </div>
            </div>
            <script>
                (function () {
                    const sel = document.getElementById('asgGradingMode');
                    const wrap = document.getElementById('asgStructuredWrap');
                    if (sel && wrap) {
                        sel.addEventListener('change', () => {
                            wrap.style.display = sel.value === 'structured' ? '' : 'none';
                        });
                    }
                })();
            </script>

            <!-- Card 4: File Limits & Targeting -->
            <div class="asg-card">
                <div class="asg-section-head">
                    <span class="asg-icon-pill"><i data-lucide="settings-2" class="w-5 h-5"></i></span>
                    <div>
                        <h2 class="asg-section-title">{{ __('شروط الملفات وتحديد المجموعات') }}</h2>
                        <p class="asg-section-sub">{{ __('تحكم في حجم وصيغ ملفات الطلاب، ومن يُسمح له بالتسليم.') }}</p>
                    </div>
                </div>

                <div class="asg-fields">
                    <div class="asg-grid-files">
                        <div>
                            <label class="asg-label" for="asgMaxSize">{{ __('الحد الأقصى (ميجابايت)') }}</label>
                            <input id="asgMaxSize" type="number" name="max_file_size_mb" value="{{ old('max_file_size_mb', $assignment->max_file_size_mb) }}" min="1" max="20" required dir="ltr" class="asg-input">
                        </div>

                        <div>
                            <label class="asg-label">{{ __('الصيغ المسموح للطلاب برفعها') }}</label>
                            <div class="asg-ext-wrap">
                                @foreach ($safeExtensions as $ext)
                                    <label class="asg-ext-chip">
                                        <input type="checkbox" name="allowed_file_types[]" value="{{ $ext }}"
                                               @checked(in_array($ext, $selectedExts, true))
                                               class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                        <span class="uppercase" dir="ltr">{{ $ext }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <p class="asg-hint">{{ __('ملفات DOCX وPDF النصي يدعمها التصحيح الذكي الجماعي، أما الصور وPDF المصوّر وDOC فتُرفع للمراجعة اليدوية فقط (بدون درجات تلقائية).') }}</p>
                            <p id="extWarning" class="hidden text-xs text-rose-600 font-bold" style="margin-top:6px;">{{ __('يجب اختيار صيغة ملف واحدة على الأقل.') }}</p>
                        </div>
                    </div>

                    <label for="requires_monthly_payment" class="asg-toggle-card">
                        <input type="hidden" name="requires_monthly_payment" value="0">
                        <input type="checkbox" id="requires_monthly_payment" name="requires_monthly_payment" value="1"
                               {{ old('requires_monthly_payment', $assignment->requires_monthly_payment ? '1' : '0') == '1' ? 'checked' : '' }}
                               style="margin-top:3px;width:18px;height:18px;accent-color:#4f46e5;">
                        <span>
                            <span class="block text-sm font-bold text-slate-900">{{ __('اشتراط سداد اشتراك الشهر الحالي لتسليم الواجب') }}</span>
                            <span class="block text-xs text-slate-600" style="margin-top:3px;">{{ __('عند التفعيل، لن يتمكن أي طالب من تسليم الواجب إلا إذا كان مسدداً لاشتراك الشهر الحالي لهذه المادة.') }}</span>
                        </span>
                    </label>

                    @if ($groups->isNotEmpty())
                        <div>
                            <label class="asg-label">{{ __('تحديد المجموعات الموجه لها الواجب') }}</label>
                            <div class="asg-grid-groups">
                                @foreach ($groups as $group)
                                    <label class="flex items-center gap-2 cursor-pointer text-sm">
                                        <input type="checkbox" name="groups[]" value="{{ $group->id }}"
                                               {{ in_array($group->id, old('groups', $selectedGroups)) ? 'checked' : '' }}
                                               style="accent-color:#4f46e5;width:16px;height:16px;">
                                        <span class="text-slate-800 font-medium">{{ $group->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Action Bar -->
            <div class="asg-card asg-actions">
                <a href="{{ route('assignments.show', [$subject, $assignment]) }}" class="asg-btn-secondary">
                    {{ __('إلغاء') }}
                </a>
                <button type="submit" style="background-color:#4f46e5;color:#ffffff;" class="asg-btn-primary">
                    <i data-lucide="check" class="w-5 h-5"></i>
                    <span>{{ __('تحديث الواجب') }}</span>
                </button>
            </div>
        </form>
    </div>

    <script>
        (function () {
            const fileInput = document.getElementById('asgAttachment');
            const fileNameEl = document.getElementById('asgAttachmentName');
            const defaultText = @json(__('لم يتم اختيار ملف جديد'));

            fileInput?.addEventListener('change', function () {
                if (this.files && this.files.length > 0) {
                    const f = this.files[0];
                    const mb = (f.size / (1024 * 1024)).toFixed(2);
                    fileNameEl.textContent = `${f.name} (${mb} MB)`;
                    fileNameEl.classList.remove('text-slate-500');
                    fileNameEl.classList.add('text-indigo-700', 'font-bold');
                } else {
                    fileNameEl.textContent = defaultText;
                    fileNameEl.classList.add('text-slate-500');
                    fileNameEl.classList.remove('text-indigo-700', 'font-bold');
                }
            });

            document.getElementById('assignmentEditForm')?.addEventListener('submit', function (e) {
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
        })();
    </script>
@endsection
