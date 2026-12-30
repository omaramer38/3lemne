@extends('layouts.admin')

@section('content')
    <div class="space-y-6 animate-in fade-in duration-500 mb-20">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <a href="{{ route('admin.plans.index') }}"
                    class="p-3 rounded-2xl app-soft hover:text-indigo-600 transition-premium shrink-0"
                    style="background: var(--surface-card, #ffffff); border: 1px solid var(--border-primary);"
                    title="{{ __('Back') }}" aria-label="{{ __('Back') }}">
                    <i data-lucide="arrow-right" class="w-5 h-5"></i>
                </a>
                <div>
                    <h1 class="app-title text-2xl sm:text-3xl font-bold tracking-tight">
                        {{ $plan->exists ? __('تعديل الباقة') : __('إضافة باقة جديدة') }}
                    </h1>
                    <p class="app-muted text-xs sm:text-sm mt-0.5">{{ __('Configure teacher-platform subscription tiers and limitations.') }}</p>
                </div>
            </div>
        </div>

        <div class="premium-card p-5 sm:p-8">
            <form method="POST" action="{{ $plan->exists ? route('admin.plans.update', $plan) : route('admin.plans.store') }}" class="space-y-6">
                @csrf
                @if ($plan->exists)
                    @method('PUT')
                @endif

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <div>
                        <label for="name" class="app-soft mb-1.5 block text-xs font-bold">{{ __('اسم الباقة') }}</label>
                        <input type="text" name="name" id="name" maxlength="255"
                            value="{{ old('name', $plan->name) }}"
                            class="w-full rounded-xl text-sm font-medium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                            style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 46px;"
                            required>
                        @error('name')
                            <p class="mt-1 text-xs font-bold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="status" class="app-soft mb-1.5 block text-xs font-bold">{{ __('الحالة') }}</label>
                        <select name="status" id="status"
                            class="w-full rounded-xl text-sm font-medium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                            style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 46px; line-height: 1.5 !important; padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; padding-inline-start: 0.875rem !important; padding-inline-end: 2rem !important;">
                            @foreach (['active' => __('نشطة'), 'inactive' => __('موقوفة')] as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', $plan->status ?: 'active') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('status')
                            <p class="mt-1 text-xs font-bold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label for="description" class="app-soft mb-1.5 block text-xs font-bold">{{ __('وصف الباقة') }}</label>
                        <textarea name="description" id="description" rows="3" maxlength="2000"
                            class="w-full rounded-xl text-sm font-medium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                            style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); padding: 0.75rem 1rem !important;">{{ old('description', $plan->description) }}</textarea>
                        @error('description')
                            <p class="mt-1 text-xs font-bold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="max_students" class="app-soft mb-1.5 block text-xs font-bold">{{ __('أقصى عدد طلاب') }}</label>
                        <input type="number" name="max_students" id="max_students" min="0" max="1000000" dir="ltr"
                            value="{{ old('max_students', $plan->max_students ?? 0) }}"
                            class="w-full rounded-xl text-sm font-bold focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                            style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 46px;"
                            required>
                        @error('max_students')
                            <p class="mt-1 text-xs font-bold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="storage_limit_gb" class="app-soft mb-1.5 block text-xs font-bold">{{ __('مساحة الملازم والملفات (GB)') }}</label>
                        @php
                            $defaultStorageGb = ($plan->exists && (int) $plan->storage_limit_mb > 0)
                                ? $plan->storage_limit_gb
                                : 1;
                        @endphp
                        <input type="number" name="storage_limit_gb" id="storage_limit_gb" min="0.1" max="1000" step="any" dir="ltr"
                            value="{{ old('storage_limit_gb', $defaultStorageGb) }}"
                            class="w-full rounded-xl text-sm font-bold focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                            style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 46px;"
                            required>
                        @error('storage_limit_gb')
                            <p class="mt-1 text-xs font-bold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="price" class="app-soft mb-1.5 block text-xs font-bold">{{ __('السعر الأساسي (جنيه)') }}</label>
                        <input type="number" name="price" id="price" min="0" max="1000000" dir="ltr"
                            value="{{ old('price', $plan->price ?? 0) }}"
                            class="w-full rounded-xl text-sm font-bold focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                            style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 46px;"
                            required>
                        @error('price')
                            <p class="mt-1 text-xs font-bold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="discount_percentage" class="app-soft mb-1.5 block text-xs font-bold">{{ __('نسبة الخصم %') }}</label>
                        <input type="number" name="discount_percentage" id="discount_percentage" min="0" max="100" step="0.01" dir="ltr"
                            value="{{ old('discount_percentage', $plan->discount_percentage ?? 0) }}"
                            class="w-full rounded-xl text-sm font-bold focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                            style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 46px;">
                        @error('discount_percentage')
                            <p class="mt-1 text-xs font-bold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Live Final Price Preview -->
                    <div class="md:col-span-2 rounded-2xl p-4 flex flex-wrap items-center justify-between gap-3"
                        style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
                        <div>
                            <p class="app-soft text-[11px] font-bold">{{ __('السعر النهائي للمدرس بعد الخصم (معاينة فورية)') }}</p>
                            <p class="app-muted text-xs mt-0.5">{{ __('نفس المعادلة المستخدمة في صفحة الدفع (Plan::final_price).') }}</p>
                        </div>
                        <div class="flex items-baseline gap-2" dir="ltr">
                            <span id="live-final-price" class="text-2xl font-black text-emerald-600 dark:text-emerald-400">
                                {{ number_format($plan->final_price ?? 0) }}
                            </span>
                            <span class="app-soft text-xs font-bold">EGP</span>
                        </div>
                    </div>

                    <div>
                        <label for="duration_days" class="app-soft mb-1.5 block text-xs font-bold">{{ __('مدة الباقة (بالأيام)') }}</label>
                        <input type="number" name="duration_days" id="duration_days" min="1" max="3650" dir="ltr"
                            value="{{ old('duration_days', $plan->duration_days ?? 30) }}"
                            class="w-full rounded-xl text-sm font-bold focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                            style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 46px;"
                            required>
                        @error('duration_days')
                            <p class="mt-1 text-xs font-bold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Bunny Protected Video Section -->
                    @php $videoEnabled = (bool) old('has_protected_video', $plan->has_protected_video ?? false); @endphp
                    <div class="md:col-span-2 rounded-2xl p-5 space-y-4 bg-indigo-50/60 dark:bg-indigo-500/10"
                        style="border: 1px solid color-mix(in srgb, #6366f1 25%, transparent);">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <h3 class="text-sm font-bold text-indigo-900 dark:text-indigo-200">{{ __('استضافة الفيديو المحمي والمشفّر (Bunny Stream)') }}</h3>
                                <p class="text-xs text-indigo-700/80 dark:text-indigo-300/80 mt-0.5">{{ __('لو مقفولة: المدرس يستخدم يوتيوب فقط (0 تكلفة). لو مفعّلة: يقدر يرفع على يوتيوب + فيديو محمي ومشفّر على Bunny بكوتا محددة.') }}</p>
                            </div>
                            <label class="inline-flex items-center gap-2 cursor-pointer shrink-0">
                                <input type="hidden" name="has_protected_video" value="0">
                                <input id="has_protected_video" type="checkbox" name="has_protected_video" value="1"
                                    class="h-5 w-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                    @checked($videoEnabled)>
                                <span class="text-sm font-bold text-indigo-900 dark:text-indigo-200">{{ __('تفعيل') }}</span>
                            </label>
                        </div>

                        <div id="bunny-quota-fields" class="grid grid-cols-1 gap-4 md:grid-cols-3" style="{{ $videoEnabled ? '' : 'display: none;' }}">
                            <div>
                                <label for="video_storage_gb" class="app-title mb-1 block text-xs font-bold">{{ __('كوتا تخزين الفيديوهات (GB)') }}</label>
                                <input type="number" name="video_storage_gb" id="video_storage_gb" min="0" max="5000" step="any" dir="ltr"
                                    value="{{ old('video_storage_gb', $plan->video_storage_gb ?? 0) }}"
                                    class="w-full rounded-xl text-sm font-bold focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                                    style="background: var(--surface-card, #ffffff); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 46px;">
                                <p class="app-soft mt-1 text-[11px]">{{ __('حجم الفيديوهات اللي المدرس يرفعها. تكلفة 20 GB ≈ 10 جنيه/شهر.') }}</p>
                                @error('video_storage_gb') <p class="mt-1 text-xs font-bold text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="video_bandwidth_gb" class="app-title mb-1 block text-xs font-bold">{{ __('كوتا المشاهدة الشهرية (GB)') }}</label>
                                <input type="number" name="video_bandwidth_gb" id="video_bandwidth_gb" min="0" max="50000" step="any" dir="ltr"
                                    value="{{ old('video_bandwidth_gb', $plan->video_bandwidth_gb ?? 0) }}"
                                    class="w-full rounded-xl text-sm font-bold focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                                    style="background: var(--surface-card, #ffffff); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 46px;">
                                <p class="mt-1 text-[11px] text-rose-600 dark:text-rose-400 font-bold">{{ __('مهم: متسيبهاش 0! كل 1 GB مشاهدة ≈ 3 جنيه. (200 GB تكلفك ~600 ج كحد أقصى).') }}</p>
                                @error('video_bandwidth_gb') <p class="mt-1 text-xs font-bold text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="max_video_views_per_student" class="app-title mb-1 block text-xs font-bold">{{ __('أقصى عدد مشاهدات للطالب') }}</label>
                                <input type="number" name="max_video_views_per_student" id="max_video_views_per_student" min="0" max="100" dir="ltr"
                                    value="{{ old('max_video_views_per_student', $plan->max_video_views_per_student ?? 0) }}"
                                    class="w-full rounded-xl text-sm font-bold focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                                    style="background: var(--surface-card, #ffffff); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 46px;">
                                <p class="app-soft mt-1 text-[11px]">{{ __('كام مرة الطالب يقدر يفتح نفس الفيديو. المقترح: 3 مرات (0 = مفتوح).') }}</p>
                                @error('max_video_views_per_student') <p class="mt-1 text-xs font-bold text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-5 flex flex-wrap items-center gap-3" style="border-top: 1px solid var(--border-primary);">
                    <button type="submit"
                        class="rounded-xl text-sm font-bold text-white shadow-md transition-premium hover:opacity-95 cursor-pointer whitespace-nowrap"
                        style="display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%); min-height: 46px; padding: 0 2rem; border: none;">
                        <i data-lucide="save" class="w-4 h-4"></i>
                        <span>{{ $plan->exists ? __('حفظ تعديلات الباقة') : __('إنشاء الباقة') }}</span>
                    </button>
                    <a href="{{ route('admin.plans.index') }}"
                        class="rounded-xl text-sm font-bold app-title no-underline transition-premium hover:opacity-85 whitespace-nowrap"
                        style="display: inline-flex; align-items: center; justify-content: center; background: var(--surface-muted); border: 1px solid var(--border-primary); min-height: 46px; padding: 0 1.5rem;">
                        {{ __('إلغاء') }}
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            const priceEl = document.getElementById('price');
            const discountEl = document.getElementById('discount_percentage');
            const previewEl = document.getElementById('live-final-price');

            function updateFinalPrice() {
                if (!priceEl || !discountEl || !previewEl) return;
                const price = Math.max(0, parseFloat(priceEl.value) || 0);
                const discount = Math.min(100, Math.max(0, parseFloat(discountEl.value) || 0));
                const finalPrice = discount <= 0 ? Math.round(price) : Math.round(price - (price * (discount / 100)));
                previewEl.textContent = finalPrice.toLocaleString('en-US');
            }

            if (priceEl && discountEl) {
                priceEl.addEventListener('input', updateFinalPrice);
                discountEl.addEventListener('input', updateFinalPrice);
                updateFinalPrice();
            }

            const videoToggle = document.getElementById('has_protected_video');
            const bunnyFields = document.getElementById('bunny-quota-fields');
            function syncBunnyFields() {
                if (!videoToggle || !bunnyFields) return;
                const enabled = videoToggle.checked;
                bunnyFields.style.display = enabled ? '' : 'none';
                bunnyFields.querySelectorAll('input').forEach((input) => {
                    input.disabled = !enabled;
                });
            }
            if (videoToggle && bunnyFields) {
                videoToggle.addEventListener('change', syncBunnyFields);
                syncBunnyFields();
            }
        })();
    </script>
@endsection
