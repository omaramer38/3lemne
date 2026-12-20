@extends('layouts.marketing', ['title' => app()->getLocale() === 'ar' ? '3lemne | إتمام الاشتراك' : '3lemne | Checkout'])

@section('content')
    @php
        $isAr = app()->getLocale() === 'ar';
        $t = fn (string $en, string $ar) => $isAr ? $ar : $en;
        $basePrice = (int) $plan->price;
        $planDiscount = (int) round($basePrice * ((float) $plan->discount_percentage / 100));
        $priceAfterPlanDiscount = $basePrice - $planDiscount;
        $selectedMethod = old('payment_method', 'instapay');
    @endphp
    <main class="mx-auto max-w-6xl px-4 py-6 sm:px-6 sm:py-10 lg:px-8">
        <div class="grid gap-6 lg:grid-cols-[0.92fr_1.08fr]">
            {{-- Plan Summary --}}
            <section class="surface-elevated rounded-[1.5rem] p-5 sm:rounded-[2rem] sm:p-8 lg:self-start">
                <p class="app-muted text-xs font-black uppercase tracking-[0.24em]">{{ $t('Selected plan', 'الخطة المختارة') }}</p>
                <h1 class="app-title mt-2.5 text-2xl font-black sm:mt-3 sm:text-3xl">{{ $plan->name }}</h1>
                <p class="app-muted mt-2.5 text-sm leading-7 sm:mt-3 sm:text-base">{{ $plan->description }}</p>

                <div class="mt-6 rounded-[1.25rem] bg-gradient-to-br from-indigo-600 to-sky-500 p-5 text-white sm:mt-8 sm:rounded-[1.5rem] sm:p-6">
                    @if ($planDiscount > 0)
                        <p class="text-sm font-semibold text-indigo-100 line-through">{{ number_format($basePrice) }} EGP</p>
                    @endif
                    <div class="mt-1.5 locale-aware-row items-end gap-2">
                        <span class="text-4xl font-black sm:text-5xl">{{ number_format($priceAfterPlanDiscount) }}</span>
                        <span class="pb-1.5 text-sm font-semibold sm:pb-2">EGP</span>
                    </div>
                    <p class="mt-2.5 text-xs text-indigo-100 sm:text-sm">{{ $t('Final plan price before any coupon is applied.', 'السعر النهائي للخطة قبل تطبيق أي كوبون خصم.') }}</p>
                </div>

                <div class="mt-6 grid gap-2.5 sm:mt-8 sm:gap-3">
                    <div class="surface-card-muted locale-aware-row justify-between p-3.5 sm:p-4">
                        <span class="app-muted text-sm font-semibold">{{ $t('Students limit', 'حد الطلاب') }}</span>
                        <span class="app-title text-sm font-black">{{ number_format($plan->max_students) }}</span>
                    </div>
                    <div class="surface-card-muted locale-aware-row justify-between p-3.5 sm:p-4">
                        <span class="app-muted text-sm font-semibold">{{ $t('Storage space', 'مساحة التخزين') }}</span>
                        <span class="app-title text-sm font-black">{{ rtrim(rtrim(number_format($plan->storage_limit_gb, 2), '0'), '.') }} GB</span>
                    </div>
                    <div class="surface-card-muted locale-aware-row justify-between p-3.5 sm:p-4">
                        <span class="app-muted text-sm font-semibold">{{ $t('Duration', 'مدة الاشتراك') }}</span>
                        <span class="app-title text-sm font-black">{{ $plan->duration_days }} {{ $t('Days', 'يوم') }}</span>
                    </div>
                    <div class="surface-card-muted p-4">
                        <p class="app-title text-sm font-bold">{{ $t('Payment method', 'طريقة الدفع') }}</p>
                        <p class="app-muted mt-1 text-xs leading-6 sm:text-sm">{{ $t('Manual transfer via InstaPay or Vodafone Cash', 'تحويل يدوي عبر انستا باي أو فودافون كاش') }}</p>
                    </div>
                </div>

                <div class="mt-5 rounded-[1.25rem] border border-amber-200/70 bg-amber-50/90 p-4 dark:border-amber-500/20 dark:bg-amber-500/10">
                    <div class="locale-aware-row items-start">
                        <i data-lucide="clock" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600 dark:text-amber-300"></i>
                        <p class="text-xs font-bold leading-6 text-amber-800 dark:text-amber-200 sm:text-sm">
                            {{ $t('After uploading your transfer receipt, our team reviews it and activates your account within 24 hours.', 'بعد رفع صورة وصل التحويل، فريقنا بيراجع التحويل ويتم تفعيل حسابك خلال 24 ساعة كحد أقصى.') }}
                        </p>
                    </div>
                </div>
            </section>

            {{-- Transfer & Receipt Form --}}
            <section class="surface-card rounded-[1.5rem] p-5 sm:rounded-[2rem] sm:p-8">
                <p class="app-muted text-xs font-black uppercase tracking-[0.24em]">{{ $t('Checkout', 'إتمام الاشتراك') }}</p>
                <h2 class="app-title mt-2.5 text-2xl font-black sm:mt-3 sm:text-3xl">{{ auth()->check() ? $t('Complete transfer & upload receipt', 'حوّل وارفع صورة الوصل') : $t('Create account & upload transfer receipt', 'سجّل بياناتك وارفع صورة وصل التحويل') }}</h2>

                <form method="POST" action="{{ route('checkout.store', $plan) }}" enctype="multipart/form-data" class="mt-6 space-y-6 sm:mt-8">
                    @csrf

                    @guest
                        <div class="grid gap-4 sm:grid-cols-2 sm:gap-5">
                            <div>
                                <label class="mb-2 block text-sm font-bold">{{ $t('Name', 'الاسم بالكامل') }}</label>
                                <input type="text" name="name" value="{{ old('name') }}" required>
                                @error('name')
                                    <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-bold">{{ $t('Phone Number', 'رقم الموبايل') }}</label>
                                <input type="text" name="phone" value="{{ old('phone') }}" required>
                                @error('phone')
                                    <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-bold">{{ $t('Email', 'البريد الإلكتروني') }}</label>
                                <input type="email" name="email" value="{{ old('email') }}" required>
                                @error('email')
                                    <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-bold">{{ $t('Password', 'كلمة المرور') }}</label>
                                <input type="password" name="password" required>
                                @error('password')
                                    <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label class="mb-2 block text-sm font-bold">{{ $t('Confirm Password', 'تأكيد كلمة المرور') }}</label>
                                <input type="password" name="password_confirmation" required>
                            </div>
                        </div>
                    @else
                        <div class="surface-card-muted rounded-[1.25rem] p-4 sm:p-5">
                            <p class="app-title text-base font-black">{{ $user->name }}</p>
                            <p class="app-muted mt-1 text-sm">{{ $user->email }}</p>
                            @if ($user->phone)
                                <p class="app-muted mt-1 text-sm">{{ $user->phone }}</p>
                            @endif
                        </div>
                    @endguest

                    {{-- Payment Method Selection --}}
                    <div>
                        <label class="mb-3 block text-sm font-bold">{{ $t('1. Choose transfer method', '1. اختار طريقة التحويل') }}</label>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="payment-method-card relative flex cursor-pointer items-center gap-3 rounded-2xl border-2 p-4 transition {{ $selectedMethod === 'instapay' ? 'border-indigo-500 bg-indigo-50/70 dark:bg-indigo-500/10' : 'border-slate-200 dark:border-slate-700' }}" data-method-card="instapay">
                                <input type="radio" name="payment_method" value="instapay" class="sr-only" @checked($selectedMethod === 'instapay')>
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-purple-100 text-purple-700 dark:bg-purple-500/20 dark:text-purple-300">
                                    <i data-lucide="zap" class="h-5 w-5"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="app-title text-sm font-black">{{ $t('InstaPay', 'انستا باي (InstaPay)') }}</p>
                                    <p class="app-muted text-xs">{{ $t('Instant bank transfer', 'تحويل فوري') }}</p>
                                </div>
                            </label>

                            <label class="payment-method-card relative flex cursor-pointer items-center gap-3 rounded-2xl border-2 p-4 transition {{ $selectedMethod === 'vodafone_cash' ? 'border-indigo-500 bg-indigo-50/70 dark:bg-indigo-500/10' : 'border-slate-200 dark:border-slate-700' }}" data-method-card="vodafone_cash">
                                <input type="radio" name="payment_method" value="vodafone_cash" class="sr-only" @checked($selectedMethod === 'vodafone_cash')>
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-600 dark:bg-rose-500/20 dark:text-rose-300">
                                    <i data-lucide="smartphone" class="h-5 w-5"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="app-title text-sm font-black">{{ $t('Vodafone Cash', 'فودافون كاش') }}</p>
                                    <p class="app-muted text-xs">{{ $t('Mobile wallet transfer', 'تحويل محفظة') }}</p>
                                </div>
                            </label>
                        </div>
                        @error('payment_method')
                            <p class="mt-2 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Transfer Instructions Box --}}
                    <div class="rounded-[1.25rem] border border-indigo-200/70 bg-indigo-50/80 p-4 dark:border-indigo-500/20 dark:bg-indigo-500/10 sm:p-5">
                        <div data-instructions="instapay" class="{{ $selectedMethod === 'instapay' ? '' : 'hidden' }}">
                            <p class="text-xs font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-300">{{ $t('Transfer via InstaPay to:', 'حوّل عن طريق انستا باي إلى:') }}</p>
                            @if ($instapayAddress)
                                <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white px-4 py-3 shadow-sm dark:bg-slate-900">
                                    <span class="app-title break-all font-mono text-sm font-black sm:text-base" dir="ltr" id="instapay-copy-val">{{ $instapayAddress }}</span>
                                    <button type="button" onclick="copyText('instapay-copy-val', this)" class="inline-flex shrink-0 items-center gap-1.5 rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-indigo-700">
                                        <i data-lucide="copy" class="h-3.5 w-3.5"></i>
                                        <span>{{ $t('Copy', 'نسخ') }}</span>
                                    </button>
                                </div>
                            @else
                                <p class="mt-2 text-sm font-semibold text-indigo-900 dark:text-indigo-200">
                                    {{ $t('Contact us on WhatsApp to get the InstaPay address:', 'تواصل معنا على واتساب لمعرفة حساب انستا باي:') }}
                                    <a href="https://wa.me/{{ $supportWhatsapp }}" target="_blank" class="underline" dir="ltr">{{ $supportPhone }}</a>
                                </p>
                            @endif
                        </div>

                        <div data-instructions="vodafone_cash" class="{{ $selectedMethod === 'vodafone_cash' ? '' : 'hidden' }}">
                            <p class="text-xs font-bold uppercase tracking-wider text-rose-600 dark:text-rose-300">{{ $t('Transfer via Vodafone Cash to:', 'حوّل عن طريق فودافون كاش إلى:') }}</p>
                            @if ($vodafoneCashNumber)
                                <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white px-4 py-3 shadow-sm dark:bg-slate-900">
                                    <span class="app-title font-mono text-base font-black sm:text-lg" dir="ltr" id="vfcash-copy-val">{{ $vodafoneCashNumber }}</span>
                                    <button type="button" onclick="copyText('vfcash-copy-val', this)" class="inline-flex shrink-0 items-center gap-1.5 rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-rose-700">
                                        <i data-lucide="copy" class="h-3.5 w-3.5"></i>
                                        <span>{{ $t('Copy', 'نسخ') }}</span>
                                    </button>
                                </div>
                            @else
                                <p class="mt-2 text-sm font-semibold text-indigo-900 dark:text-indigo-200">
                                    {{ $t('Contact us on WhatsApp to get the Vodafone Cash number:', 'تواصل معنا على واتساب لمعرفة رقم فودافون كاش:') }}
                                    <a href="https://wa.me/{{ $supportWhatsapp }}" target="_blank" class="underline" dir="ltr">{{ $supportPhone }}</a>
                                </p>
                            @endif
                        </div>

                        <p class="mt-3 text-xs leading-6 text-slate-600 dark:text-slate-300">
                            {{ $t('Transfer amount:', 'المبلغ المطلوب تحويله:') }}
                            <strong class="app-title">{{ number_format($priceAfterPlanDiscount) }} EGP</strong>
                            ({{ $t('or the discounted amount if you apply a coupon', 'أو المبلغ بعد الخصم لو عندك كوبون') }}).
                        </p>
                    </div>

                    {{-- Sender Reference & Coupon --}}
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm font-bold">{{ $t('Transferred from (Optional)', 'رقم / حساب المحوّل منه (اختياري)') }}</label>
                            <input type="text" name="sender_reference" value="{{ old('sender_reference') }}" placeholder="{{ $t('e.g. 010xxxxxxxx or name@instapay', 'مثال: 010xxxxxxxx أو name@instapay') }}">
                            @error('sender_reference')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-bold">{{ $t('Coupon Code', 'كوبون خصم (اختياري)') }}</label>
                            <input type="text" name="coupon_code" value="{{ old('coupon_code') }}" placeholder="{{ $t('Optional', 'اختياري') }}">
                            @error('coupon_code')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Receipt Screenshot Upload --}}
                    <div>
                        <label class="mb-2 block text-sm font-bold">{{ $t('2. Upload transfer receipt screenshot', '2. ارفع صورة وصل التحويل') }} <span class="text-rose-500">*</span></label>
                        <label for="receipt-input" class="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50/70 px-4 py-7 text-center transition hover:border-indigo-400 hover:bg-indigo-50/40 dark:border-slate-700 dark:bg-slate-900/40">
                            <input id="receipt-input" type="file" name="receipt" accept="image/jpeg,image/png,image/webp" required class="sr-only">
                            <div id="receipt-placeholder" class="flex flex-col items-center">
                                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-100 text-indigo-600 dark:bg-indigo-500/20 dark:text-indigo-300">
                                    <i data-lucide="image-plus" class="h-6 w-6"></i>
                                </div>
                                <p class="app-title mt-3 text-sm font-bold">{{ $t('Tap to choose receipt image', 'اضغط لاختيار صورة الوصل') }}</p>
                                <p class="app-muted mt-1 text-xs">{{ $t('JPG, PNG, or WEBP — max 5 MB', 'JPG أو PNG أو WEBP — بحد أقصى 5 ميجابايت') }}</p>
                            </div>
                            <div id="receipt-preview-wrap" class="hidden w-full max-w-xs">
                                <img id="receipt-preview-img" src="" alt="Receipt preview" class="mx-auto max-h-56 rounded-xl object-contain shadow-sm">
                                <p id="receipt-file-name" class="app-muted mt-2 truncate text-xs font-semibold"></p>
                            </div>
                        </label>
                        @error('receipt')
                            <p class="mt-2 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-indigo-600 px-5 py-3.5 text-sm font-black text-white shadow-lg shadow-indigo-500/25 transition hover:bg-indigo-700">
                        <i data-lucide="send" class="h-4 w-4"></i>
                        <span>{{ $t('Submit Receipt & Request Activation', 'إرسال الوصل وطلب التفعيل خلال 24 ساعة') }}</span>
                    </button>
                </form>
            </section>
        </div>
    </main>

    <script>
        document.querySelectorAll('input[name="payment_method"]').forEach((radio) => {
            radio.addEventListener('change', () => {
                const value = radio.value;
                document.querySelectorAll('[data-method-card]').forEach((card) => {
                    const active = card.dataset.methodCard === value;
                    card.classList.toggle('border-indigo-500', active);
                    card.classList.toggle('bg-indigo-50/70', active);
                    card.classList.toggle('dark:bg-indigo-500/10', active);
                    card.classList.toggle('border-slate-200', !active);
                    card.classList.toggle('dark:border-slate-700', !active);
                });
                document.querySelectorAll('[data-instructions]').forEach((box) => {
                    box.classList.toggle('hidden', box.dataset.instructions !== value);
                });
            });
        });

        const receiptInput = document.getElementById('receipt-input');
        if (receiptInput) {
            receiptInput.addEventListener('change', () => {
                const file = receiptInput.files?.[0];
                if (!file) return;
                const reader = new FileReader();
                reader.onload = (e) => {
                    document.getElementById('receipt-preview-img').src = e.target.result;
                    document.getElementById('receipt-file-name').textContent = file.name;
                    document.getElementById('receipt-placeholder').classList.add('hidden');
                    document.getElementById('receipt-preview-wrap').classList.remove('hidden');
                };
                reader.readAsDataURL(file);
            });
        }

        function copyText(elementId, button) {
            const text = document.getElementById(elementId)?.textContent?.trim();
            if (!text) return;
            navigator.clipboard?.writeText(text).then(() => {
                const label = button.querySelector('span');
                const original = label.textContent;
                label.textContent = @json($t('Copied!', 'تم النسخ!'));
                setTimeout(() => { label.textContent = original; }, 1600);
            });
        }
    </script>
@endsection
