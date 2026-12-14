@extends('layouts.marketing', [
    'title' => app()->getLocale() === 'ar' ? 'سياسة الخصوصية | 3lemne' : 'Privacy Policy | 3lemne',
    'description' => app()->getLocale() === 'ar' ? 'سياسة الخصوصية وحماية البيانات في منصة 3lemne.' : 'Privacy Policy and data protection practices for 3lemne.',
])

@section('content')
    @php
        $t = fn (string $en, string $ar) => app()->getLocale() === 'ar' ? $ar : $en;
    @endphp

    <main class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
        <article class="surface-elevated rounded-[2rem] p-8 sm:p-12 space-y-6">
            <p class="app-muted text-xs font-black uppercase tracking-[0.25em]">{{ $t('Legal', 'السياسات القانونية') }}</p>
            <h1 class="app-title text-3xl font-black sm:text-4xl">{{ $t('Privacy Policy', 'سياسة الخصوصية') }}</h1>

            <p class="app-muted leading-8">
                {{ $t(
                    'At 3lemne, we respect your privacy and are committed to protecting the personal data of teachers and students using our platform.',
                    'نحترم في منصة 3lemne خصوصيتك ونلتزم بحماية البيانات الشخصية الخاصة بالمدرسين والطلاب المستخدمين للمنصة.'
                ) }}
            </p>

            <section class="space-y-2">
                <h2 class="app-title text-xl font-bold">{{ $t('1. Information We Collect', '1. البيانات التي نجمعها') }}</h2>
                <p class="app-muted leading-7">
                    {{ $t(
                        'We collect account registration details (name, email address, phone number), educational content uploaded by teachers, and student quiz/assignment activity needed to operate the learning system.',
                        'نجمع بيانات التسجيل الأساسية (الاسم، البريد الإلكتروني، رقم الهاتف)، والمحتوى التعليمي الذي يرفعه المدرس، ونشاط الاختبارات والواجبات اللازم لتشغيل النظام التعليمي.'
                    ) }}
                </p>
            </section>

            <section class="space-y-2">
                <h2 class="app-title text-xl font-bold">{{ $t('2. How We Use Information', '2. كيفية استخدام البيانات') }}</h2>
                <p class="app-muted leading-7">
                    {{ $t(
                        'Your information is used strictly to provide platform features, process subscriptions via authorized payment gateways (such as Paymob), and deliver customer support. We never sell user data to third parties.',
                        'تُستخدم بياناتك فقط لتشغيل خدمات المنصة، وإتمام الاشتراكات عبر بوابات الدفع المعتمدة (مثل Paymob)، وتقديم الدعم الفني. لا نقوم ببيع بيانات المستخدمين لأي طرف ثالث.'
                    ) }}
                </p>
            </section>

            <section class="space-y-2">
                <h2 class="app-title text-xl font-bold">{{ $t('3. Data Security & Contact', '3. أمان البيانات والتواصل') }}</h2>
                <p class="app-muted leading-7">
                    {{ $t(
                        'We apply industry-standard security controls to safeguard accounts and stored materials. For any privacy questions, please reach out via our Contact page.',
                        'نطبق معايير أمان حديثة لحماية الحسابات والمحتوى. لأي استفسار متعلق بالخصوصية، يمكنك التواصل معنا عبر صفحة تواصل معنا.'
                    ) }}
                </p>
            </section>
        </article>
    </main>

    @include('partials.marketing-footer')
@endsection
