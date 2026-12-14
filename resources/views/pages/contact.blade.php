@extends('layouts.marketing', [
    'title' => app()->getLocale() === 'ar' ? 'تواصل معنا | 3lemne' : 'Contact Us | 3lemne',
    'description' => app()->getLocale() === 'ar' ? 'تواصل مع فريق دعم منصة 3lemne عبر واتساب أو الهاتف أو البريد الإلكتروني.' : 'Contact the 3lemne support team via WhatsApp, phone, or email.',
])

@section('content')
    @php
        $t = fn (string $en, string $ar) => app()->getLocale() === 'ar' ? $ar : $en;
        $phone = '01067855817';
        $whatsapp = '201067855817';
        $email = 'support@3lemne.com';

        try {
            $phone = \App\Models\Setting::get('support_phone', $phone) ?: $phone;
            $whatsapp = \App\Models\Setting::get('support_whatsapp', $whatsapp) ?: $whatsapp;
            $email = \App\Models\Setting::get('support_email', $email) ?: $email;
        } catch (\Throwable) {
        }
    @endphp

    <main class="mx-auto max-w-5xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="surface-elevated rounded-[2rem] p-8 sm:p-12">
            <p class="app-muted text-xs font-black uppercase tracking-[0.25em]">{{ $t('Contact & Support', 'التواصل والدعم') }}</p>
            <h1 class="app-title mt-3 text-3xl font-black sm:text-4xl">
                {{ $t('We are here to help you get started.', 'فريقنا جاهز لمساعدتك في أي وقت.') }}
            </h1>
            <p class="app-muted mt-4 text-base leading-8">
                {{ $t(
                    'Have a question about subscription plans, technical support, or custom setups? Reach out to our team directly using any of the channels below.',
                    'لو عندك أي استفسار بخصوص خطط الاشتراك، أو الدعم الفني، أو إعداد منصتك الخاصة، تواصل معانا مباشرة عبر القنوات التالية.'
                ) }}
            </p>

            <div class="mt-10 grid gap-6 sm:grid-cols-3">
                <a href="https://wa.me/{{ preg_replace('/\D+/', '', $whatsapp) }}" target="_blank" rel="noopener noreferrer" class="surface-card-muted rounded-2xl p-6 transition hover:ring-2 hover:ring-emerald-500/40">
                    <p class="text-xs font-black uppercase tracking-widest text-emerald-600">WhatsApp</p>
                    <p class="app-title mt-2 text-lg font-black">{{ $phone }}</p>
                    <p class="app-muted mt-1 text-sm">{{ $t('Fastest response for support', 'أسرع وسيلة للرد والدعم') }}</p>
                </a>

                <a href="tel:{{ $phone }}" class="surface-card-muted rounded-2xl p-6 transition hover:ring-2 hover:ring-indigo-500/40">
                    <p class="text-xs font-black uppercase tracking-widest text-indigo-600">{{ $t('Phone', 'الهاتف') }}</p>
                    <p class="app-title mt-2 text-lg font-black">{{ $phone }}</p>
                    <p class="app-muted mt-1 text-sm">{{ $t('Direct support line', 'خط الدعم المباشر') }}</p>
                </a>

                <a href="mailto:{{ $email }}" class="surface-card-muted rounded-2xl p-6 transition hover:ring-2 hover:ring-sky-500/40">
                    <p class="text-xs font-black uppercase tracking-widest text-sky-600">{{ $t('Email', 'البريد الإلكتروني') }}</p>
                    <p class="app-title mt-2 break-all text-lg font-black">{{ $email }}</p>
                    <p class="app-muted mt-1 text-sm">{{ $t('For inquiries and partnerships', 'للاستفسارات والشراكات') }}</p>
                </a>
            </div>
        </div>
    </main>

    @include('partials.marketing-footer')
@endsection
