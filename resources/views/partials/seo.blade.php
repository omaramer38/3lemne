<title>{{ $title ?? '3lemne | ' . __('Online Learning Platform for Teachers') }}</title>
<meta name="description" content="{{ $description ?? __('Create your online course platform, manage students, quizzes and content professionally with 3lemne.') }}">
<meta name="keywords" content="منصة تعليمية, منصة للمدرسين, تدريس اونلاين, online learning platform, create course platform, e-learning Egypt, 3lemne">

<!-- Open Graph / Facebook -->
<meta property="og:type" content="website">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:title" content="{{ $title ?? '3lemne | ' . __('Online Learning Platform for Teachers') }}">
<meta property="og:description" content="{{ $description ?? __('Create your online course platform, manage students, quizzes and content professionally with 3lemne.') }}">
<meta property="og:image" content="{{ asset('images/og-image.jpg') }}">

<!-- Twitter -->
<meta property="twitter:card" content="summary_large_image">
<meta property="twitter:url" content="{{ url()->current() }}">
<meta property="twitter:title" content="{{ $title ?? '3lemne | ' . __('Online Learning Platform for Teachers') }}">
<meta property="twitter:description" content="{{ $description ?? __('Create your online course platform, manage students, quizzes and content professionally with 3lemne.') }}">
<meta property="twitter:image" content="{{ asset('images/og-image.jpg') }}">

<!-- Canonical URL -->
<link rel="canonical" href="{{ url()->current() }}">
