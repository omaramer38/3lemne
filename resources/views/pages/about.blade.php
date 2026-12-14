@extends('layouts.marketing', [
    'title' => app()->getLocale() === 'ar' ? 'من نحن | 3lemne' : 'About Us | 3lemne',
    'description' => app()->getLocale() === 'ar' ? 'تعرف على منصة 3lemne التعليمية وكيف تساعد المدرسين في إدارة الطلاب والمحتوى والاختبارات والاشتراكات.' : 'Learn about 3lemne and how it helps teachers manage students, content, quizzes, and subscriptions.',
])

@section('content')
    @php
        $t = fn (string $en, string $ar) => app()->getLocale() === 'ar' ? $ar : $en;
    @endphp

    <main class="mx-auto max-w-5xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="surface-elevated rounded-[2rem] p-8 sm:p-12">
            <p class="app-muted text-xs font-black uppercase tracking-[0.25em]">{{ $t('About 3lemne', 'عن منصة 3lemne') }}</p>
            <h1 class="app-title mt-3 text-3xl font-black sm:text-4xl">
                {{ $t('An integrated online learning platform built for teachers.', 'منصة تعليمية متكاملة صُممت خصيصًا لمساعدة المدرسين.') }}
            </h1>
            <p class="app-muted mt-6 text-base leading-8">
                {{ $t(
                    '3lemne provides teachers in Egypt and the Arab world with a single organized workspace to publish lessons, manage student access, run automated quizzes and assignments, and handle subscription payments smoothly.',
                    'توفر منصة 3lemne للمدرسين في مصر والعالم العربي بيئة عمل متكاملة ومنظمة لنشر الدروس، وإدارة وصول الطلاب، وإنشاء الاختبارات والواجبات، ومتابعة الاشتراكات والمدفوعات بسهولة واحترافية.'
                ) }}
            </p>

            <div class="mt-10 grid gap-6 sm:grid-cols-3">
                <div class="surface-card-muted rounded-2xl p-6">
                    <h2 class="app-title text-lg font-black">{{ $t('Organized Teaching', 'تنظيم العملية التعليمية') }}</h2>
                    <p class="app-muted mt-2 text-sm leading-7">
                        {{ $t('Manage subjects, playlists, materials, and student groups from one dashboard.', 'إدارة المواد، وقوائم التشغيل، والملفات، ومجموعات الطلاب من لوحة تحكم واحدة.') }}
                    </p>
                </div>
                <div class="surface-card-muted rounded-2xl p-6">
                    <h2 class="app-title text-lg font-black">{{ $t('Smart Assessments', 'تقييمات واختبارات ذكية') }}</h2>
                    <p class="app-muted mt-2 text-sm leading-7">
                        {{ $t('Create question banks, timed quizzes, and assignments with clear analytics.', 'إنشاء بنوك أسئلة واختبارات موقوتة وواجبات مع تقارير أداء واضحة.') }}
                    </p>
                </div>
                <div class="surface-card-muted rounded-2xl p-6">
                    <h2 class="app-title text-lg font-black">{{ $t('Seamless Payments', 'مدفوعات سلسة') }}</h2>
                    <p class="app-muted mt-2 text-sm leading-7">
                        {{ $t('Flexible subscription plans powered by Paymob with instant account activation.', 'خطط اشتراك مرنة مدعومة ببوابة Paymob مع تفعيل فوري للحسابات.') }}
                    </p>
                </div>
            </div>
        </div>
    </main>

    @include('partials.marketing-footer')
@endsection
