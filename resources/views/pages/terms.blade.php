@extends('layouts.marketing', [
    'title' => app()->getLocale() === 'ar' ? 'الشروط والأحكام | 3lemne' : 'Terms of Service | 3lemne',
    'description' => app()->getLocale() === 'ar' ? 'الشروط والأحكام الخاصة باستخدام منصة 3lemne التعليمية.' : 'Terms of Service governing the use of the 3lemne learning platform.',
])

@section('content')
    @php
        $t = fn (string $en, string $ar) => app()->getLocale() === 'ar' ? $ar : $en;
    @endphp

    <main class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
        <article class="surface-elevated rounded-[2rem] p-8 sm:p-12 space-y-6">
            <p class="app-muted text-xs font-black uppercase tracking-[0.25em]">{{ $t('Legal', 'السياسات القانونية') }}</p>
            <h1 class="app-title text-3xl font-black sm:text-4xl">{{ $t('Terms of Service', 'الشروط والأحكام') }}</h1>

            <p class="app-muted leading-8">
                {{ $t(
                    'By accessing or subscribing to 3lemne, you agree to comply with these Terms of Service and all applicable laws.',
                    'باستخدامك أو اشتراكك في منصة 3lemne، فإنك توافق على الالتزام بهذه الشروط والأحكام والقوانين المعمول بها.'
                ) }}
            </p>

            <section class="space-y-2">
                <h2 class="app-title text-xl font-bold">{{ $t('1. Accounts & Subscriptions', '1. الحسابات والاشتراكات') }}</h2>
                <p class="app-muted leading-7">
                    {{ $t(
                        'Teacher accounts are activated upon selecting and paying for an active subscription plan. Each plan specifies student capacity, storage limits, and subscription duration.',
                        'يتم تفعيل حسابات المدرسين بعد اختيار خطة اشتراك نشطة وإتمام الدفع. تحدد كل خطة سعة الطلاب، ومساحة التخزين، ومدة الاشتراك.'
                    ) }}
                </p>
            </section>

            <section class="space-y-2">
                <h2 class="app-title text-xl font-bold">{{ $t('2. Acceptable Use & Content', '2. الاستخدام المقبول والمحتوى') }}</h2>
                <p class="app-muted leading-7">
                    {{ $t(
                        'Teachers retain ownership of their educational materials and are responsible for ensuring they have the rights to publish all uploaded content.',
                        'يحتفظ المدرسون بملكية موادهم التعليمية، ويتحملون مسؤولية امتلاك حقوق نشر جميع الملفات والفيديوهات المرفوعة على المنصة.'
                    ) }}
                </p>
            </section>

            <section class="space-y-2">
                <h2 class="app-title text-xl font-bold">{{ $t('3. Service Updates', '3. تحديثات الخدمة') }}</h2>
                <p class="app-muted leading-7">
                    {{ $t(
                        'We continuously improve 3lemne and may update these terms as the platform evolves. Continued use of the service constitutes acceptance of updated terms.',
                        'نعمل باستمرار على تطوير منصة 3lemne، وقد يتم تحديث هذه الشروط مع تطور الخدمة. استمرار استخدامك للمنصة يعني موافقتك على التحديثات.'
                    ) }}
                </p>
            </section>
        </article>
    </main>

    @include('partials.marketing-footer')
@endsection
