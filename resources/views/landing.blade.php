@extends('layouts.marketing', [
    'title' => app()->getLocale() === 'ar' ? '3lemne | منصة تعليمية للمدرسين وإدارة التدريس أونلاين' : '3lemne | Professional Online Learning Platform for Teachers',
    'description' => app()->getLocale() === 'ar' ? 'ابدأ منصتك التعليمية الخاصة، أدر طلابك، اختباراتك، ومحتواك باحترافية مع 3lemne. المنصة الأفضل للمدرسين في مصر.' : 'Create your professional online learning platform. Manage students, quizzes, and content seamlessly with 3lemne.'
])

@section('content')
    @php
        $t = fn (string $en, string $ar) => app()->getLocale() === 'ar' ? $ar : $en;
    @endphp

    <main class="pb-16">
        <section class="mx-auto grid max-w-7xl gap-8 px-4 py-6 sm:px-6 sm:py-10 lg:grid-cols-[1.08fr_0.92fr] lg:gap-10 lg:px-8 lg:py-16">
            <div class="space-y-6 text-center sm:space-y-8 lg:text-start">
                <div class="inline-flex max-w-full items-center justify-center rounded-full border border-indigo-200/70 bg-indigo-50/90 px-3.5 py-1.5 text-[11px] font-black uppercase leading-relaxed tracking-[0.18em] text-indigo-700 dark:border-indigo-500/20 dark:bg-indigo-500/10 dark:text-indigo-300 sm:px-4 sm:py-2 sm:text-xs sm:tracking-[0.24em]">
                    {{ $t('Built to help teachers grow faster', 'مصممة لتساعد المدرسين على النمو بشكل أسرع') }}
                </div>

                <div class="space-y-4 sm:space-y-5">
                    <h1 class="app-title mx-auto max-w-4xl text-[1.75rem] font-black leading-[1.35] sm:text-4xl md:text-5xl lg:mx-0 lg:text-6xl lg:leading-tight">
                        {{ $t('A smarter way to manage your students, content, quizzes, and subscriptions in one clear system.', 'طريقة أذكى لإدارة الطلاب والمحتوى والاختبارات والاشتراكات من خلال نظام واحد واضح ومتكامل.') }}
                    </h1>
                    <p class="app-muted mx-auto max-w-2xl text-base leading-7 sm:text-lg sm:leading-8 lg:mx-0">
                        {{ $t('3lemne is built for teachers who are tired of scattered WhatsApp messages, messy spreadsheets, unclear payments, and weak follow-up. It gives you one organized place to run your teaching workflow professionally.', '3lemne معمولة للمدرسين اللي تعبوا من تشتت الواتساب، والجداول المبعثرة، والمدفوعات غير الواضحة، وضعف المتابعة. المنصة بتديك مكان واحد منظم تدير منه شغلك التعليمي بشكل احترافي.') }}
                    </p>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:justify-center lg:justify-start">
                    <a href="#plans" class="inline-flex w-full items-center justify-center rounded-2xl bg-indigo-600 px-6 py-3.5 text-sm font-bold text-white shadow-md shadow-indigo-500/20 transition hover:bg-indigo-700 sm:w-auto sm:py-3">
                        {{ $t('View Plans', 'عرض الخطط') }}
                    </a>
                    <a href="#features" class="inline-flex w-full items-center justify-center rounded-2xl border border-slate-200 bg-white/80 px-6 py-3.5 text-sm font-bold app-title transition hover:border-indigo-300 hover:text-indigo-600 dark:border-slate-700 dark:bg-slate-900/40 sm:w-auto sm:py-3">
                        {{ $t('See How It Helps', 'اعرف إزاي بيساعدك') }}
                    </a>
                </div>

                <div class="grid gap-3 text-start sm:grid-cols-3 sm:gap-4">
                    <div class="surface-card p-4 sm:p-5">
                        <p class="app-muted text-[11px] font-bold uppercase tracking-[0.18em] sm:text-xs sm:tracking-[0.2em]">{{ $t('Less chaos', 'فوضى أقل') }}</p>
                        <p class="mt-2 text-base font-black app-title sm:mt-3 sm:text-xl">{{ $t('One organized workflow', 'نظام واحد منظم') }}</p>
                    </div>
                    <div class="surface-card p-4 sm:p-5">
                        <p class="app-muted text-[11px] font-bold uppercase tracking-[0.18em] sm:text-xs sm:tracking-[0.2em]">{{ $t('Better follow-up', 'متابعة أفضل') }}</p>
                        <p class="mt-2 text-base font-black app-title sm:mt-3 sm:text-xl">{{ $t('Students, quizzes, and access in one place', 'الطلاب والاختبارات والوصول في مكان واحد') }}</p>
                    </div>
                    <div class="surface-card p-4 sm:p-5">
                        <p class="app-muted text-[11px] font-bold uppercase tracking-[0.18em] sm:text-xs sm:tracking-[0.2em]">{{ $t('Professional image', 'صورة احترافية') }}</p>
                        <p class="mt-2 text-base font-black app-title sm:mt-3 sm:text-xl">{{ $t('Arabic and English ready', 'جاهزة بالعربي والإنجليزي') }}</p>
                    </div>
                </div>
            </div>

            <div class="surface-elevated rounded-[1.5rem] p-4 sm:rounded-[2rem] sm:p-8">
                <div class="grid gap-4">
                    <div class="rounded-[1.25rem] bg-gradient-to-br from-indigo-600 via-indigo-500 to-sky-500 p-5 text-white sm:rounded-[1.5rem] sm:p-6">
                        <p class="text-xs font-black uppercase tracking-[0.25em] text-indigo-100">{{ $t('Why teachers choose it', 'ليه المدرسين بيختاروه') }}</p>
                        <h2 class="mt-3 text-xl font-black leading-snug sm:mt-4 sm:text-2xl sm:leading-tight">
                            {{ $t('Because it solves daily teaching problems, not just looks good.', 'لأنه بيحل مشاكل الشغل اليومية فعلًا، مش مجرد شكل حلو.') }}
                        </h2>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2 sm:gap-4">
                        <div class="surface-card-muted p-4 sm:p-5">
                            <div class="locale-aware-row items-start">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-rose-100 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                                    <i data-lucide="message-square-warning" class="h-5 w-5"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="app-title text-sm font-bold">{{ $t('No more scattered communication', 'بدون تواصل مشتت') }}</p>
                                    <p class="app-muted mt-1 text-xs leading-5">{{ $t('Stop relying on random chats and disconnected notes.', 'بدل الاعتماد على شاتات عشوائية وملاحظات متفرقة.') }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="surface-card-muted p-4 sm:p-5">
                            <div class="locale-aware-row items-start">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300">
                                    <i data-lucide="receipt-text" class="h-5 w-5"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="app-title text-sm font-bold">{{ $t('Clearer payment flow', 'مدفوعات أوضح') }}</p>
                                    <p class="app-muted mt-1 text-xs leading-5">{{ $t('Track subscriptions and plan access in a cleaner way.', 'تابع الاشتراكات ووصول الخطط بشكل أوضح وأسهل.') }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="surface-card-muted p-4 sm:p-5">
                            <div class="locale-aware-row items-start">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-indigo-100 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300">
                                    <i data-lucide="library-big" class="h-5 w-5"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="app-title text-sm font-bold">{{ $t('Organized content delivery', 'تقديم محتوى منظم') }}</p>
                                    <p class="app-muted mt-1 text-xs leading-5">{{ $t('Manage playlists, files, and access rules from one system.', 'إدارة القوائم والملفات وقواعد الوصول من خلال نظام واحد.') }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="surface-card-muted p-4 sm:p-5">
                            <div class="locale-aware-row items-start">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-amber-100 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300">
                                    <i data-lucide="chart-column-big" class="h-5 w-5"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="app-title text-sm font-bold">{{ $t('Stronger follow-up and control', 'متابعة وتحكم أقوى') }}</p>
                                    <p class="app-muted mt-1 text-xs leading-5">{{ $t('Know what is active, what is pending, and what needs action.', 'اعرف إيه النشط، وإيه المعلق، وإيه اللي محتاج تدخل منك.') }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="features" class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div class="mb-6 sm:mb-8">
                <p class="app-muted text-xs font-black uppercase tracking-[0.25em]">{{ $t('What the platform helps you do', 'المنصة بتساعدك تعمل إيه') }}</p>
                <h2 class="app-title mt-3 text-2xl font-black leading-snug sm:text-3xl">{{ $t('A practical system for running your teaching work with less effort and better results.', 'نظام عملي يساعدك تدير شغلك التعليمي بمجهود أقل ونتيجة أفضل.') }}</h2>
            </div>

            <div class="grid gap-4 sm:gap-5 md:grid-cols-3">
                <div class="surface-card p-5 sm:p-6">
                    <i data-lucide="users" class="h-7 w-7 text-indigo-500"></i>
                    <h3 class="app-title mt-4 text-lg font-black sm:mt-5 sm:text-xl">{{ $t('Manage students professionally', 'إدارة الطلاب بشكل احترافي') }}</h3>
                    <p class="app-muted mt-2.5 text-sm leading-7 sm:mt-3 sm:text-base">{{ $t('Keep student records, access, and performance in a clear structure instead of manual follow-up.', 'احتفظ ببيانات الطلاب ووصولهم وأدائهم داخل هيكل واضح بدل المتابعة اليدوية المرهقة.') }}</p>
                </div>

                <div class="surface-card p-5 sm:p-6">
                    <i data-lucide="folder-kanban" class="h-7 w-7 text-emerald-500"></i>
                    <h3 class="app-title mt-4 text-lg font-black sm:mt-5 sm:text-xl">{{ $t('Deliver content in a cleaner way', 'توصيل المحتوى بشكل أنظف') }}</h3>
                    <p class="app-muted mt-2.5 text-sm leading-7 sm:mt-3 sm:text-base">{{ $t('Arrange materials, videos, and playlists so the student experience feels organized and trusted.', 'رتب الملفات والفيديوهات وقوائم التشغيل بشكل يخلي تجربة الطالب منظمة وواضحة وموثوقة.') }}</p>
                </div>

                <div class="surface-card p-5 sm:p-6">
                    <i data-lucide="badge-percent" class="h-7 w-7 text-sky-500"></i>
                    <h3 class="app-title mt-4 text-lg font-black sm:mt-5 sm:text-xl">{{ $t('Sell plans with smooth subscription flow', 'بيع الخطط باشتراك سلس') }}</h3>
                    <p class="app-muted mt-2.5 text-sm leading-7 sm:mt-3 sm:text-base">{{ $t('Show active plans, accept payments, and support discounts through coupons in a structured flow.', 'اعرض الخطط النشطة، واستقبل المدفوعات، وادعم الخصومات بالكوبونات من خلال مسار منظم وواضح.') }}</p>
                </div>
            </div>
        </section>

        <section id="how-to-subscribe" class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
            <div class="mb-6 sm:mb-10">
                <p class="app-muted text-xs font-black uppercase tracking-[0.25em]">{{ $t('How to get started', 'إزاي تبدأ معانا') }}</p>
                <h2 class="app-title mt-3 text-2xl font-black leading-snug sm:text-3xl">{{ $t('Subscribe in 3 simple steps and start managing your teaching business right away.', 'اشترك في 3 خطوات بسيطة وابدأ تدير شغلك التعليمي فورًا.') }}</h2>
            </div>

            <div class="grid gap-4 sm:gap-6 md:grid-cols-3">
                {{-- Step 1 --}}
                <div class="surface-elevated relative overflow-hidden rounded-[1.5rem] p-6 sm:rounded-[2rem] sm:p-8">
                    <div class="absolute top-4 {{ app()->getLocale() === 'ar' ? 'left-4' : 'right-4' }} flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-lg font-black text-white shadow-lg shadow-indigo-500/30 sm:h-12 sm:w-12 sm:rounded-2xl sm:text-xl">1</div>
                    <div class="mb-5 flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300 sm:mb-6 sm:h-14 sm:w-14">
                        <i data-lucide="package-search" class="h-6 w-6 sm:h-7 sm:w-7"></i>
                    </div>
                    <h3 class="app-title text-lg font-black sm:text-xl">{{ $t('Choose Your Plan', 'اختار الخطة المناسبة') }}</h3>
                    <p class="app-muted mt-2.5 text-sm leading-7 sm:mt-3">{{ $t('Browse the available plans below and pick the one that fits your needs — each plan has different student limits and storage.', 'تصفح الخطط المتاحة تحت واختار اللي تناسب احتياجك — كل خطة ليها حدود مختلفة للطلاب والتخزين.') }}</p>
                </div>

                {{-- Step 2 --}}
                <div class="surface-elevated relative overflow-hidden rounded-[1.5rem] p-6 sm:rounded-[2rem] sm:p-8">
                    <div class="absolute top-4 {{ app()->getLocale() === 'ar' ? 'left-4' : 'right-4' }} flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-600 text-lg font-black text-white shadow-lg shadow-emerald-500/30 sm:h-12 sm:w-12 sm:rounded-2xl sm:text-xl">2</div>
                    <div class="mb-5 flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300 sm:mb-6 sm:h-14 sm:w-14">
                        <i data-lucide="credit-card" class="h-6 w-6 sm:h-7 sm:w-7"></i>
                    </div>
                    <h3 class="app-title text-lg font-black sm:text-xl">{{ $t('Transfer & Upload Receipt', 'حوّل وارفع صورة الوصل') }}</h3>
                    <p class="app-muted mt-2.5 text-sm leading-7 sm:mt-3">{{ $t('Enter your account info, transfer via InstaPay or Vodafone Cash, and upload a screenshot of your transfer receipt.', 'سجّل بياناتك، وحوّل عبر انستا باي أو فودافون كاش، وارفع صورة وصل التحويل.') }}</p>
                </div>

                {{-- Step 3 --}}
                <div class="surface-elevated relative overflow-hidden rounded-[1.5rem] p-6 sm:rounded-[2rem] sm:p-8">
                    <div class="absolute top-4 {{ app()->getLocale() === 'ar' ? 'left-4' : 'right-4' }} flex h-10 w-10 items-center justify-center rounded-xl bg-sky-600 text-lg font-black text-white shadow-lg shadow-sky-500/30 sm:h-12 sm:w-12 sm:rounded-2xl sm:text-xl">3</div>
                    <div class="mb-5 flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300 sm:mb-6 sm:h-14 sm:w-14">
                        <i data-lucide="rocket" class="h-6 w-6 sm:h-7 sm:w-7"></i>
                    </div>
                    <h3 class="app-title text-lg font-black sm:text-xl">{{ $t('Activated Within 24 Hours', 'تفعيل الحساب خلال 24 ساعة') }}</h3>
                    <p class="app-muted mt-2.5 text-sm leading-7 sm:mt-3">{{ $t('We review your transfer receipt and activate your teacher account within 24 hours max so you can start teaching right away.', 'بنراجع صورة التحويل ونفعّل حسابك خلال 24 ساعة كحد أقصى وتبدأ شغلك التعليمي فورًا.') }}</p>
                </div>
            </div>

            <div class="mt-6 surface-card-muted rounded-[1.25rem] p-4 text-center sm:mt-8 sm:rounded-[1.5rem] sm:p-6">
                <p class="app-muted text-xs font-semibold leading-6 sm:text-sm">
                    <i data-lucide="info" class="inline h-4 w-4 -mt-0.5"></i>
                    {{ $t('Important: You cannot create an account without subscribing to a plan first. Choose a plan below to get started.', 'مهم: مش هتقدر تعمل حساب من غير ما تشترك في خطة الأول. اختار خطة من تحت عشان تبدأ.') }}
                </p>
            </div>
        </section>

        <section id="plans" class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
            <div class="mb-6 flex flex-col gap-3 sm:mb-8 md:flex-row md:items-end md:justify-between">
                <div>
                    <p class="app-muted text-xs font-black uppercase tracking-[0.25em]">{{ $t('Subscription plans', 'خطط الاشتراك') }}</p>
                    <h2 class="app-title mt-3 text-2xl font-black leading-snug sm:text-3xl">{{ $t('Choose the package that fits your stage and start building a more organized teaching business.', 'اختر الباقة المناسبة لمرحلتك وابدأ تبني شغل تعليمي أكثر تنظيمًا واحترافية.') }}</h2>
                </div>
                <p class="app-muted max-w-xl text-sm leading-6">
                    {{ $t('Ready to scale your teaching business? 3lemne is designed to grow with you, allowing you to manage hundreds of students and unlimited content without the stress of manual follow-up.', 'جاهز لتوسيع شغلك التعليمي؟ 3lemne صُمم لينمو معك، حيث يتيح لك إدارة مئات الطلاب ومحتوى غير محدود دون ضغوط المتابعة اليدوية.') }}
                </p>
            </div>

            <div class="grid gap-5 sm:gap-6 lg:grid-cols-3">
                @forelse ($plans as $plan)
                    <div class="surface-elevated rounded-[1.5rem] p-5 sm:rounded-[2rem] sm:p-6 {{ $loop->first ? 'ring-2 ring-indigo-500/30' : '' }}">
                        <div class="flex items-start justify-between gap-3 sm:gap-4">
                            <div class="min-w-0">
                                <h3 class="app-title text-xl font-black sm:text-2xl">{{ $plan->name }}</h3>
                                <p class="app-muted mt-2 text-sm leading-7">{{ $plan->description }}</p>
                            </div>
                            @if ($loop->first)
                                <span class="shrink-0 whitespace-nowrap rounded-full bg-indigo-600 px-3 py-1 text-[11px] font-black uppercase tracking-[0.18em] text-white">{{ $t('Popular', 'الأكثر طلبًا') }}</span>
                            @endif
                        </div>

                        <div class="mt-6 sm:mt-8">
                            @if ($plan->discount_percentage > 0)
                                <p class="app-soft text-sm line-through">{{ number_format($plan->price) }} EGP</p>
                            @endif
                            <div class="locale-aware-row items-end gap-2">
                                <span class="app-title text-4xl font-black sm:text-5xl">{{ number_format($plan->final_price) }}</span>
                                <span class="app-muted pb-1.5 text-sm font-semibold sm:pb-2">EGP</span>
                            </div>
                            @if ($plan->discount_percentage > 0)
                                <p class="mt-2 text-sm font-bold text-emerald-600 dark:text-emerald-300">{{ rtrim(rtrim(number_format($plan->discount_percentage, 1), '0'), '.') }}% {{ $t('discount already applied', 'تم تطبيق خصم الخطة') }}</p>
                            @endif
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
                        </div>

                        <a href="{{ route('checkout.show', $plan) }}" class="mt-6 inline-flex w-full items-center justify-center rounded-2xl bg-indigo-600 px-5 py-3.5 text-sm font-black text-white transition hover:bg-indigo-700 sm:mt-8 sm:py-3">
                            {{ $t('Subscribe via InstaPay / Vodafone Cash', 'اشترك عبر انستا باي / فودافون كاش') }}
                        </a>
                    </div>
                @empty
                    <div class="surface-card col-span-full p-8 text-center sm:p-10">
                        <h3 class="app-title text-xl font-black sm:text-2xl">{{ $t('No plans are available right now.', 'لا توجد خطط متاحة حاليًا.') }}</h3>
                        <p class="app-muted mt-3 text-sm sm:text-base">{{ $t('Please check back soon or contact support for a custom setup.', 'يرجى المحاولة لاحقًا أو التواصل معنا إذا كنت تريد إعدادًا خاصًا.') }}</p>
                    </div>
                @endforelse
            </div>
        </section>
        <section id="support" class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-16 lg:px-8">
            <div class="relative overflow-hidden rounded-[2rem] bg-slate-900 p-6 text-center sm:rounded-[3rem] sm:p-8 md:p-12">
                <div class="absolute top-0 right-0 w-64 h-64 bg-indigo-500/10 rounded-full blur-3xl -mr-32 -mt-32"></div>
                <div class="absolute bottom-0 left-0 w-64 h-64 bg-sky-500/10 rounded-full blur-3xl -ml-32 -mb-32"></div>
                
                <div class="relative z-10">
                    <h2 class="mb-4 text-2xl font-black text-white sm:mb-6 sm:text-3xl md:text-4xl">
                        {{ $t('Need help or have questions?', 'محتاج مساعدة أو عندك استفسار؟') }}
                    </h2>
                    <p class="mx-auto mb-8 max-w-2xl text-sm text-slate-400 leading-7 sm:mb-10 sm:text-lg">
                        {{ $t('Our support team is ready to help you set up your account or answer any questions about the system.', 'فريق الدعم بتاعنا جاهز يساعدك في إعداد حسابك أو الرد على أي استفسار يخص السيستم.') }}
                    </p>
                    
                    <div class="flex flex-col items-center justify-center gap-5 sm:gap-6 md:flex-row">
                        <a href="https://wa.me/{{ \App\Models\Setting::get('support_whatsapp', '201067855817') }}" target="_blank" class="flex w-full items-center justify-center gap-4 rounded-2xl bg-emerald-600 px-6 py-4 font-bold text-white transition-premium group hover:bg-emerald-700 sm:w-auto sm:px-8">
                            <i data-lucide="phone" class="h-6 w-6 shrink-0 transition-transform group-hover:rotate-12"></i>
                            <div class="text-left">
                                <p class="mb-1 text-[10px] uppercase leading-none tracking-widest opacity-70">WhatsApp Support</p>
                                <p class="text-lg leading-none">{{ \App\Models\Setting::get('support_phone', '01067855817') }}</p>
                            </div>
                        </a>
                        
                        <div class="text-sm font-medium text-slate-300 sm:text-base">
                            {{ $t('For alternative payment methods, please contact us directly.', 'لطرق دفع أخرى، يرجى التواصل معنا مباشرة.') }}
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    @include('partials.marketing-footer')
@endsection
