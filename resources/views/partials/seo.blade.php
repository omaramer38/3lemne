@php
    $pageTitle = $title ?? '3lemne | ' . __('Online Learning Platform for Teachers');
    $pageDescription = $description ?? __('Create your online course platform, manage students, quizzes and content professionally with 3lemne.');
    $siteUrl = rtrim(config('app.url', 'https://3lemne.com'), '/');
    if (str_contains($siteUrl, 'localhost') || str_contains($siteUrl, '127.0.0.1')) {
        $siteUrl = request()->getSchemeAndHttpHost() ?: 'https://3lemne.com';
    }

    $supportPhone = '01067855817';
    $supportWhatsapp = '201067855817';
    $supportEmail = 'support@3lemne.com';
    $sameAs = [];

    try {
        $supportPhone = \App\Models\Setting::get('support_phone', $supportPhone) ?: $supportPhone;
        $supportWhatsapp = \App\Models\Setting::get('support_whatsapp', $supportWhatsapp) ?: $supportWhatsapp;
        $supportEmail = \App\Models\Setting::get('support_email', $supportEmail) ?: $supportEmail;
        $fb = \App\Models\Setting::get('support_facebook');
        $ig = \App\Models\Setting::get('support_instagram');

        foreach ([$fb, $ig] as $socialUrl) {
            if (is_string($socialUrl) && filter_var($socialUrl, FILTER_VALIDATE_URL)) {
                $sameAs[] = $socialUrl;
            }
        }
    } catch (\Throwable) {
        // Fallback to defaults when settings table is unavailable (e.g. isolated tests).
    }

    $whatsappLink = 'https://wa.me/' . preg_replace('/\D+/', '', $supportWhatsapp);
    $sameAs[] = $whatsappLink;
    $sameAs = array_values(array_unique(array_filter($sameAs)));

    $structuredData = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization',
                '@id' => $siteUrl . '/#organization',
                'name' => '3lemne',
                'alternateName' => 'علمني',
                'url' => $siteUrl,
                'logo' => asset('images/3lemne-logo-light.jpg'),
                'description' => $pageDescription,
                'email' => $supportEmail,
                'telephone' => $supportPhone,
                'areaServed' => [
                    '@type' => 'Country',
                    'name' => 'Egypt',
                ],
                'address' => [
                    '@type' => 'PostalAddress',
                    'addressCountry' => 'EG',
                ],
                'contactPoint' => [
                    '@type' => 'ContactPoint',
                    'contactType' => 'customer support',
                    'telephone' => $supportPhone,
                    'email' => $supportEmail,
                    'url' => $whatsappLink,
                    'areaServed' => 'EG',
                    'availableLanguage' => ['Arabic', 'English'],
                ],
                'sameAs' => $sameAs,
            ],
            [
                '@type' => 'WebSite',
                '@id' => $siteUrl . '/#website',
                'url' => $siteUrl,
                'name' => '3lemne',
                'alternateName' => 'علمني',
                'inLanguage' => ['ar', 'en'],
                'publisher' => ['@id' => $siteUrl . '/#organization'],
            ],
            [
                '@type' => 'SoftwareApplication',
                '@id' => $siteUrl . '/#app',
                'name' => '3lemne',
                'alternateName' => 'علمني - منصة تعليمية للمدرسين',
                'applicationCategory' => 'EducationalApplication',
                'operatingSystem' => 'Web',
                'url' => $siteUrl,
                'description' => 'منصة SaaS تعليمية متكاملة للمدرسين والسناتر في مصر (ابتدائي، إعدادي، ثانوية عامة وأونلاين): بوابة طالب، اختبارات وتصحيح تلقائي وAI، بنوك أسئلة واستيراد Word، شهادات مخصصة PDF، تقارير ولي الأمر عربي وإنجليزي، جداول حصص، ودفع بإنستا باي وفودافون كاش.',
                'inLanguage' => ['ar', 'en'],
                'areaServed' => [
                    '@type' => 'Country',
                    'name' => 'Egypt',
                ],
                'featureList' => [
                    'Isolated teacher workspace with strict multi-teacher student privacy (no domain or server required)',
                    'Dedicated student portal with phone login, upcoming quiz alerts, grades, and certificates',
                    'Timed online quizzes with auto-grading, analytics, and live monitoring',
                    'Question banks with unit organization, Word (.docx) import, and PDF export',
                    'Homework assignments with AI-assisted grading and manual teacher override',
                    'Custom PDF certificate builder with drag-and-drop fields, Google Fonts, and bulk quiz issuing',
                    'Bilingual Arabic/English parent and school academic transcript PDF reports',
                    'Video playlists and file materials with group/student/payment access control',
                    'Weekly session scheduling for online and center-based classes with conflict detection',
                    'Per-subject safe storage management tailored for Thanaweya Amma and two-term grades',
                    'InstaPay and Vodafone Cash manual subscription checkout with 24-hour activation',
                ],
                'provider' => ['@id' => $siteUrl . '/#organization'],
            ],
            [
                '@type' => 'FAQPage',
                '@id' => $siteUrl . '/#faq',
                'mainEntity' => [
                    [
                        '@type' => 'Question',
                        'name' => 'هل يحتاج المدرس لشراء دومين أو استضافة مستقلة لاستخدام منصة 3lemne؟',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'لا، يحصل كل مدرس على مساحة عمل مستقلة ومعزولة بالكامل داخل منصة 3lemne جاهزة للعمل فوراً بدون الحاجة لشراء دومين أو تجهيز سيرفر.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'هل منصة علمني (3lemne) مناسبة لمدرسي الثانوية العامة والسناتر في مصر؟',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'نعم، المنصة مصممة خصيصاً للمدرسين في مصر (ابتدائي، إعدادي، وثانوية عامة) وتدعم نظام السنة الكاملة والترمين، الحصص الأونلاين والأوفلاين، الاختبارات والتصحيح بالذكاء الاصطناعي، الشهادات المخصصة PDF، وتقارير أولياء الأمور بالعربية والإنجليزية.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'كيف يتم الاشتراك والتواصل مع دعم منصة 3lemne؟',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'يتم الاشتراك عبر InstaPay أو Vodafone Cash ورفع صورة إيصال التحويل، ويتم التفعيل خلال 24 ساعة. للتواصل المباشر أو الاستفسار: ' . $supportPhone . ' أو عبر واتساب ' . $whatsappLink . '.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'هل يوجد حساب خاص لكل طالب لمتابعة درجاته وشهاداته؟',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'نعم، توفر المنصة بوابة طالب مخصصة برقم الموبايل وكلمة المرور لمتابعة الاختبارات القادمة ومواعيدها، الواجبات، الدرجات، تقييم الوحدات، وتحميل الشهادات PDF مع عزل تام بين المدرسين.',
                        ],
                    ],
                ],
            ],
            [
                '@type' => 'WebPage',
                '@id' => url()->current() . '#webpage',
                'url' => url()->current(),
                'name' => $pageTitle,
                'description' => $pageDescription,
                'isPartOf' => ['@id' => $siteUrl . '/#website'],
                'about' => ['@id' => $siteUrl . '/#organization'],
            ],
        ],
    ];
@endphp
<title>{{ $pageTitle }}</title>
<link rel="icon" type="image/jpeg" href="{{ asset('images/3lemne-icon-light.jpg') }}">
<link rel="apple-touch-icon" href="{{ asset('images/3lemne-icon-light.jpg') }}">
<meta name="google-site-verification" content="qZZv7SwUQYP9uXvev82Iv8NaLY0d-rD3x48gA0XlxIM" />
<meta name="description" content="{{ $pageDescription }}">
<meta name="keywords" content="منصة تعليمية, منصة للمدرسين, تدريس اونلاين, online learning platform, create course platform, e-learning Egypt, 3lemne">

<!-- Open Graph / Facebook -->
<meta property="og:type" content="website">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:title" content="{{ $pageTitle }}">
<meta property="og:description" content="{{ $pageDescription }}">
<meta property="og:image" content="{{ asset('images/og-image.jpg') }}">

<!-- Twitter -->
<meta property="twitter:card" content="summary_large_image">
<meta property="twitter:url" content="{{ url()->current() }}">
<meta property="twitter:title" content="{{ $pageTitle }}">
<meta property="twitter:description" content="{{ $pageDescription }}">
<meta property="twitter:image" content="{{ asset('images/og-image.jpg') }}">

<!-- Canonical & Agent Discovery -->
<link rel="canonical" href="{{ url()->current() }}">
<link rel="alternate" type="text/plain" title="llms.txt" href="{{ url('/llms.txt') }}">
<link rel="sitemap" type="application/xml" title="Sitemap" href="{{ url('/sitemap.xml') }}">

<!-- Structured Data (JSON-LD) -->
<script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
