@extends('layouts.marketing', ['title' => app()->getLocale() === 'ar' ? '3lemne | حالة طلب الاشتراك' : '3lemne | Subscription Status'])

@section('content')
    @php
        $t = fn (string $en, string $ar) => app()->getLocale() === 'ar' ? $ar : $en;
        $methodLabel = match ($subscription->method) {
            'instapay' => $t('InstaPay', 'انستا باي'),
            'vodafone_cash' => $t('Vodafone Cash', 'فودافون كاش'),
            default => strtoupper(str_replace('_', ' ', (string) $subscription->method)),
        };
    @endphp
    <main class="mx-auto max-w-3xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
        <div class="surface-elevated rounded-[1.5rem] p-6 text-center sm:rounded-[2rem] sm:p-10">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full sm:h-20 sm:w-20 {{ $subscription->status === 'paid' ? 'bg-emerald-100 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300' : ($subscription->status === 'failed' ? 'bg-rose-100 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300' : 'bg-amber-100 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300') }}">
                <i data-lucide="{{ $subscription->status === 'paid' ? 'check-check' : ($subscription->status === 'failed' ? 'x-circle' : 'clock') }}" class="h-8 w-8 sm:h-9 sm:w-9"></i>
            </div>

            <h1 class="app-title mt-5 text-2xl font-black sm:mt-6 sm:text-3xl">
                @if ($subscription->status === 'paid')
                    {{ $t('Your subscription is active!', 'تم تفعيل اشتراكك بنجاح!') }}
                @elseif ($subscription->status === 'failed')
                    {{ $t('Your transfer could not be verified.', 'لم نتمكن من تأكيد التحويل.') }}
                @else
                    {{ $t('Receipt received! Activation within 24 hours.', 'تم استلام طلبك وصورة الوصل بنجاح!') }}
                @endif
            </h1>

            <p class="app-muted mx-auto mt-3 max-w-xl text-sm leading-7 sm:mt-4 sm:text-base sm:leading-8">
                @if ($subscription->status === 'paid')
                    {{ $t('Your teacher account is now linked to the selected plan and ready to use.', 'حسابك كمدرس مفعّل الآن ومربوط بالخطة المختارة وجاهز للاستخدام.') }}
                @elseif ($subscription->status === 'failed')
                    {{ $subscription->admin_note ?: $t('Please submit a clear receipt screenshot again or contact support on WhatsApp.', 'يرجى إعادة المحاولة بصورة وصل واضحة أو التواصل معنا على واتساب.') }}
                @else
                    {{ $t('Thank you! Our team is reviewing your transfer receipt and will activate your account within 24 hours maximum. For faster activation, message us on WhatsApp.', 'شكرًا لك! فريقنا بيراجع صورة وصل التحويل وهيتم تفعيل حسابك خلال 24 ساعة كحد أقصى. ولو محتاج تفعيل أسرع تقدر تتواصل معانا على واتساب.') }}
                @endif
            </p>

            <div class="mt-6 grid grid-cols-2 gap-3 sm:mt-8 sm:grid-cols-4 sm:gap-4">
                <div class="surface-card-muted p-3.5 sm:p-4">
                    <p class="app-muted text-[11px] font-bold uppercase tracking-[0.16em]">{{ $t('Plan', 'الخطة') }}</p>
                    <p class="app-title mt-1.5 text-base font-black sm:text-lg">{{ $subscription->plan->name }}</p>
                </div>
                <div class="surface-card-muted p-3.5 sm:p-4">
                    <p class="app-muted text-[11px] font-bold uppercase tracking-[0.16em]">{{ $t('Amount', 'المبلغ') }}</p>
                    <p class="app-title mt-1.5 text-base font-black sm:text-lg">{{ number_format($subscription->amount) }} EGP</p>
                </div>
                <div class="surface-card-muted p-3.5 sm:p-4">
                    <p class="app-muted text-[11px] font-bold uppercase tracking-[0.16em]">{{ $t('Method', 'الطريقة') }}</p>
                    <p class="app-title mt-1.5 text-base font-black sm:text-lg">{{ $methodLabel }}</p>
                </div>
                <div class="surface-card-muted p-3.5 sm:p-4">
                    <p class="app-muted text-[11px] font-bold uppercase tracking-[0.16em]">{{ $t('Status', 'الحالة') }}</p>
                    <p class="app-title mt-1.5 text-base font-black sm:text-lg">
                        @if ($subscription->status === 'paid')
                            {{ $t('Active', 'مفعّل') }}
                        @elseif ($subscription->status === 'failed')
                            {{ $t('Rejected', 'مرفوض') }}
                        @else
                            {{ $t('Pending', 'قيد المراجعة') }}
                        @endif
                    </p>
                </div>
            </div>

            <div class="mt-7 flex flex-col justify-center gap-3 sm:mt-8 sm:flex-row sm:flex-wrap">
                @if ($subscription->status === 'pending')
                    <a href="https://wa.me/{{ $supportWhatsapp }}?text={{ urlencode(($isAr ?? app()->getLocale() === 'ar' ? 'مرحبًا، رفعت صورة تحويل للاشتراك في خطة ' : 'Hi, I uploaded a transfer receipt for plan ') . $subscription->plan->name . ' (#' . $subscription->id . ')') }}" target="_blank" class="inline-flex items-center justify-center gap-2 rounded-2xl bg-emerald-600 px-6 py-3 text-sm font-bold text-white transition hover:bg-emerald-700">
                        <i data-lucide="message-circle" class="h-4 w-4"></i>
                        <span>{{ $t('Follow up on WhatsApp', 'تابع التفعيل على واتساب') }}</span>
                    </a>
                @endif
                <a href="{{ route('landing') }}" class="inline-flex items-center justify-center rounded-2xl border border-slate-200 px-6 py-3 text-sm font-bold app-title transition hover:border-indigo-300 hover:text-indigo-600 dark:border-slate-700">
                    {{ $t('Back to Home', 'العودة للرئيسية') }}
                </a>
                @auth
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center rounded-2xl bg-indigo-600 px-6 py-3 text-sm font-bold text-white transition hover:bg-indigo-700">
                        {{ $t('Open Dashboard', 'لوحة التحكم') }}
                    </a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center justify-center rounded-2xl bg-indigo-600 px-6 py-3 text-sm font-bold text-white transition hover:bg-indigo-700">
                        {{ $t('Log in', 'تسجيل الدخول') }}
                    </a>
                @endauth
            </div>
        </div>
    </main>
@endsection
