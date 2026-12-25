<!-- Trigger Button -->
<button type="button" onclick="openAssignmentGuideModal()"
        class="inline-flex items-center gap-2 px-4 py-2.5 bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-200 rounded-xl text-sm font-bold transition shadow-sm shrink-0">
    <i data-lucide="help-circle" class="w-4 h-4 text-indigo-600"></i>
    <span>{{ __('شرح استخدام الواجبات والتصحيح') }}</span>
</button>

<!-- Teacher Guide Popup Modal -->
<div id="assignmentGuideModal" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-2xl w-full max-h-[90vh] shadow-2xl flex flex-col overflow-hidden">
        <!-- Header -->
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-indigo-50/70">
            <div class="flex items-center gap-3">
                <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0" style="background-color:#4f46e5;color:#ffffff;">
                    <i data-lucide="book-open" class="w-5 h-5"></i>
                </span>
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">{{ __('دليل المدرس: كيف تتعامل مع الواجبات والتصحيح الذكي؟') }}</h3>
                    <p class="text-xs text-slate-500">{{ __('خطوات عملية سريعة عشان تاخد أفضل دقة وتوفّر وقتك ومجهودك.') }}</p>
                </div>
            </div>
            <button type="button" onclick="closeAssignmentGuideModal()" class="text-slate-400 hover:text-slate-700 p-1.5 rounded-lg hover:bg-slate-200/70 transition" aria-label="{{ __('إغلاق') }}">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <!-- Body -->
        <div class="flex-1 overflow-y-auto p-6 space-y-4 text-sm text-slate-700 leading-relaxed">
            <!-- Step 1 -->
            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70">
                <p class="font-extrabold text-slate-900 mb-1">1) {{ __('اختار الصيغة المناسبة حسب طريقة التصحيح') }}</p>
                <ul class="list-disc list-inside space-y-1 text-xs text-slate-600">
                    <li><strong class="text-emerald-700">{{ __('للتصحيح التلقائي بالذكاء الاصطناعي:') }}</strong> {{ __('خلّي الطلاب ترفع ملفات Word (.docx) أو PDF مكتوب نصياً (مش صورة).') }}</li>
                    <li><strong class="text-amber-700">{{ __('للمراجعة اليدوية:') }}</strong> {{ __('الصور (JPG / PNG / WEBP) وملفات PDF المصوّرة وملفات .doc القديمة بتترفع عادي، لكن الذكاء الاصطناعي مش بيصححها ومش بيديها أي درجة تلقائية — بتفضل «بانتظار المراجعة اليدوية».') }}</li>
                </ul>
            </div>

            <!-- Step 2 -->
            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70">
                <p class="font-extrabold text-slate-900 mb-1">2) {{ __('إزاي تكتب الإجابة النموذجية عشان الدرجة تطلع دقيقة؟') }}</p>
                <p class="text-xs text-slate-600 mb-2">{{ __('اكتب توزيع الدرجات مع كل سؤال في خانة «الإجابة النموذجية»، مثلاً:') }}</p>
                <div class="p-3 rounded-lg bg-white border border-slate-200 text-xs font-mono text-slate-800 whitespace-pre-line">س1 (5 درجات): تعريف البناء الضوئي + المعادلة.
س2 (5 درجات): دور الكلوروفيل في امتصاص الضوء.
(تُعطى درجة جزئية إذا ذكر الطالب الفكرة بدون المعادلة)</div>
            </div>

            <!-- Step 3 -->
            <div class="p-4 rounded-xl border border-indigo-200 bg-indigo-50/60">
                <p class="font-extrabold text-indigo-950 mb-1">3) {{ __('متى تضغط زر «تصحيح الكل بالذكاء الاصطناعي»؟') }}</p>
                <p class="text-xs text-indigo-900/80">{{ __('الأفضل بعد انتهاء موعد التسليم (أو لما يجمع عدد كويس من الطلاب). النظام بيجمّع التسليمات في دفعات (6 طلاب في كل طلب) مع تقسيم تلقائي لو حصل خطأ، وبدون إرسال أسماء أو أرقام الطلاب لحماية الخصوصية. هيظهرلك شريط حالة يوضحلك عدد اللي اتصحح واللي مستني مراجعتك.') }}</p>
            </div>

            <!-- Step 4 -->
            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70">
                <p class="font-extrabold text-slate-900 mb-1">4) {{ __('التعديل اليدوي وملفات الصور') }}</p>
                <p class="text-xs text-slate-600">{{ __('اضغط «معاينة وتصحيح» جنب أي طالب عشان تشوف حله، وتكتب ملاحظتك، وتعتمد درجته. أي درجة تعدّلها يدوياً تُعتبر قرار نهائي ولا يستبدلها الذكاء الاصطناعي تلقائياً.') }}</p>
            </div>

            <!-- Step 5 -->
            <div class="p-4 rounded-xl border border-amber-200 bg-amber-50/60">
                <p class="font-extrabold text-amber-950 mb-1">5) {{ __('توفير مساحة السيرفر بعد التصحيح') }}</p>
                <p class="text-xs text-amber-900/80">{{ __('بعد ما تخلّص تصحيح الواجب وتتأكد من الدرجات، تقدر تضغط «تنظيف ملفات الواجب المصححة» أو تحذف ملف طالب لوحده — الملف نفسه بيتمسح لتوفير المساحة، لكن درجة الطالب وملاحظاتك بتفضل محفوظة بالكامل.') }}</p>
            </div>
        </div>

        <!-- Footer -->
        <div class="px-6 py-3.5 border-t border-slate-200 bg-slate-50 flex items-center justify-end">
            <button type="button" onclick="closeAssignmentGuideModal()" style="background-color:#4f46e5;color:#ffffff;"
                    class="px-6 py-2 rounded-xl text-sm font-bold transition hover:opacity-95 shadow-sm">
                {{ __('فهمت، إغلاق') }}
            </button>
        </div>
    </div>
</div>

<script>
    if (typeof window.openAssignmentGuideModal !== 'function') {
        window.openAssignmentGuideModal = function () {
            const modal = document.getElementById('assignmentGuideModal');
            if (!modal) return;
            modal.classList.remove('hidden');
            if (window.lucide) {
                lucide.createIcons();
            }
        };

        window.closeAssignmentGuideModal = function () {
            document.getElementById('assignmentGuideModal')?.classList.add('hidden');
        };

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                window.closeAssignmentGuideModal();
            }
        });

        document.addEventListener('click', (e) => {
            if (e.target && e.target.id === 'assignmentGuideModal') {
                window.closeAssignmentGuideModal();
            }
        });
    }
</script>
