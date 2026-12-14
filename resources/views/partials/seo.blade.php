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

    $sameAs[] = 'https://wa.me/' . preg_replace('/\D+/', '', $supportWhatsapp);
    $sameAs = array_values(array_unique(array_filter($sameAs)));

    $structuredData = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization',
                '@id' => $siteUrl . '/#organization',
                'name' => '3lemne',
                'url' => $siteUrl,
                'logo' => asset('images/og-image.jpg'),
                'description' => $pageDescription,
                'email' => $supportEmail,
                'telephone' => $supportPhone,
                'address' => [
                    '@type' => 'PostalAddress',
                    'addressCountry' => 'EG',
                ],
                'contactPoint' => [
                    '@type' => 'ContactPoint',
                    'contactType' => 'customer support',
                    'telephone' => $supportPhone,
                    'email' => $supportEmail,
                    'availableLanguage' => ['Arabic', 'English'],
                ],
                'sameAs' => $sameAs,
            ],
            [
                '@type' => 'WebSite',
                '@id' => $siteUrl . '/#website',
                'url' => $siteUrl,
                'name' => '3lemne',
                'inLanguage' => ['ar', 'en'],
                'publisher' => ['@id' => $siteUrl . '/#organization'],
            ],
            [
                '@type' => 'SoftwareApplication',
                '@id' => $siteUrl . '/#app',
                'name' => '3lemne',
                'applicationCategory' => 'EducationalApplication',
                'operatingSystem' => 'Web',
                'url' => $siteUrl,
                'description' => $pageDescription,
                'provider' => ['@id' => $siteUrl . '/#organization'],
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
<script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
