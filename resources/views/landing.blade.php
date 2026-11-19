@extends('layouts.marketing', [
    'title' => app()->getLocale() === 'ar' ? '3lemne | منصة تعليمية للمدرسين وإدارة التدريس أونلاين' : '3lemne | Professional Online Learning Platform for Teachers',
    'description' => app()->getLocale() === 'ar' ? 'ابدأ منصتك التعليمية الخاصة، أدر طلابك، اختباراتك، ومحتواك باحترافية مع 3lemne. المنصة الأفضل للمدرسين في مصر.' : 'Create your professional online learning platform. Manage students, quizzes, and content seamlessly with 3lemne.'
])

@section('content')
    @php
        $t = fn (string $en, string $ar) => app()->getLocale() === 'ar' ? $ar : $en;
    @endphp

    <main class="pb-16">
        <section class="mx-auto grid max-w-7xl gap-10 px-4 py-10 sm:px-6 lg:grid-cols-[1.08fr_0.92fr] lg:px-8 lg:py-16">
            <div class="space-y-8">
                <div class="inline-flex rounded-full border border-indigo-200/70 bg-indigo-50/90 px-4 py-2 text-xs font-black uppercase tracking-[0.24em] text-indigo-700 dark:border-indigo-500/20 dark:bg-indigo-500/10 dark:text-indigo-300">
                    {{ $t('Built to help teachers grow faster', 'مصممة لتساعد المدرسين على النمو بشكل أسرع') }}
                </div>

                <div class="space-y-5">
                    <h1 class="app-title max-w-4xl text-4xl font-black leading-tight sm:text-5xl lg:text-6xl">
                        {{ $t('A smarter way to manage your students, content, quizzes, and subscriptions in one clear system.', 'طريقة أذكى لإدارة الطلاب والمحتوى والاختبارات والاشتراكات من خلال نظام واحد واضح ومتكامل.') }}
                    </h1>
                    <p class="app-muted max-w-2xl text-lg leading-8">
                        {{ $t('3lemne is built for teachers who are tired of scattered WhatsApp messages, messy spreadsheets, unclear payments, and weak follow-up. It gives you one organized place to run your teaching workflow professionally.', '3lemne معمولة للمدرسين اللي تعبوا من تشتت الواتساب، والجداول المبعثرة، والمدفوعات غير الواضحة، وضعف المتابعة. المنصة بتديك مكان واحد منظم تدير منه شغلك التعليمي بشكل احترافي.') }}
                    </p>
                </div>

                <div class="flex flex-wrap gap-3">
                    <a href="#plans" class="inline-flex items-center rounded-2xl bg-indigo-600 px-6 py-3 text-sm font-bold text-white transition hover:bg-indigo-700">
                        {{ $t('View Plans', 'عرض الخطط') }}
                    </a>
                    <a href="#features" class="inline-flex items-center rounded-2xl border border-slate-200 px-6 py-3 text-sm font-bold app-title transition hover:border-indigo-300 hover:text-indigo-600 dark:border-slate-700">
                        {{ $t('See How It Helps', 'اعرف إزاي بيساعدك') }}
                    </a>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="surface-card p-5">
                        <p class="app-muted text-xs font-bold uppercase tracking-[0.2em]">{{ $t('Less chaos', 'فوضى أقل') }}</p>
                        <p class="mt-3 text-xl font-black app-title">{{ $t('One organized workflow', 'نظام واحد منظم') }}</p>
                    </div>
                    <div class="surface-card p-5">
                        <p class="app-muted text-xs font-bold uppercase tracking-[0.2em]">{{ $t('Better follow-up', 'متابعة أفضل') }}</p>
                        <p class="mt-3 text-xl font-black app-title">{{ $t('Students, quizzes, and access in one place', 'الطلاب والاختبارات والوصول في مكان واحد') }}</p>
                    </div>
                    <div class="surface-card p-5">
                        <p class="app-muted text-xs font-bold uppercase tracking-[0.2em]">{{ $t('Professional image', 'صورة احترافية') }}</p>
                        <p class="mt-3 text-xl font-black app-title">{{ $t('Arabic and English ready', 'جاهزة بالعربي والإنجليزي') }}</p>
                    </div>
                </div>
            </div>

            <div class="surface-elevated rounded-[2rem] p-6 sm:p-8">
                <div class="grid gap-4">
                    <div class="rounded-[1.5rem] bg-gradient-to-br from-indigo-600 via-indigo-500 to-sky-500 p-6 text-white">
                        <p class="text-xs font-black uppercase tracking-[0.25em] text-indigo-100">{{ $t('Why teachers choose it', 'ليه المدرسين بيختاروه') }}</p>
                        <h2 class="mt-4 text-2xl font-black leading-tight">
                            {{ $t('Because it solves daily teaching problems, not just looks good.', 'لأنه بيحل مشاكل الشغل اليومية فعلًا، مش مجرد شكل حلو.') }}
                        </h2>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="surface-card-muted p-5">
                            <div class="locale-aware-row">
                                <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-rose-100 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                                    <i data-lucide="message-square-warning" class="h-5 w-5"></i>
                                </div>
                                <div>
                                    <p class="app-title text-sm font-bold">{{ $t('No more scattered communication', 'بدون تواصل مشتت') }}</p>
                                    <p class="app-muted mt-1 text-xs">{{ $t('Stop relying on random chats and disconnected notes.', 'بدل الاعتماد على شاتات عشوائية وملاحظات متفرقة.') }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="surface-card-muted p-5">
                            <div class="locale-aware-row">
                                <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300">
                                    <i data-lucide="receipt-text" class="h-5 w-5"></i>
                                </div>
                                <div>
                                    <p class="app-title text-sm font-bold">{{ $t('Clearer payment flow', 'مدفوعات أوضح') }}</p>
                                    <p class="app-muted mt-1 text-xs">{{ $t('Track subscriptions and plan access in a cleaner way.', 'تابع الاشتراكات ووصول الخطط بشكل أوضح وأسهل.') }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="surface-card-muted p-5">
                            <div class="locale-aware-row">
                                <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-indigo-100 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300">
                                    <i data-lucide="library-big" class="h-5 w-5"></i>
                                </div>
                                <div>
                                    <p class="app-title text-sm font-bold">{{ $t('Organized content delivery', 'تقديم محتوى منظم') }}</p>
                                    <p class="app-muted mt-1 text-xs">{{ $t('Manage playlists, files, and access rules from one system.', 'إدارة القوائم والملفات وقواعد الوصول من خلال نظام واحد.') }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="surface-card-muted p-5">
                            <div class="locale-aware-row">
                                <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-amber-100 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300">
                                    <i data-lucide="chart-column-big" class="h-5 w-5"></i>
                                </div>
                                <div>
                                    <p class="app-title text-sm font-bold">{{ $t('Stronger follow-up and control', 'متابعة وتحكم أقوى') }}</p>
                                    <p class="app-muted mt-1 text-xs">{{ $t('Know what is active, what is pending, and what needs action.', 'اعرف إيه النشط، وإيه المعلق، وإيه اللي محتاج تدخل منك.') }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="features" class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div class="mb-8">
                <p class="app-muted text-xs font-black uppercase tracking-[0.25em]">{{ $t('What the platform helps you do', 'المنصة بتساعدك تعمل إيه') }}</p>
                <h2 class="app-title mt-3 text-3xl font-black">{{ $t('A practical system for running your teaching work with less effort and better results.', 'نظام عملي يساعدك تدير شغلك التعليمي بمجهود أقل ونتيجة أفضل.') }}</h2>
            </div>

            <div class="grid gap-5 md:grid-cols-3">
                <div class="surface-card p-6">
                    <i data-lucide="users" class="h-7 w-7 text-indigo-500"></i>
                    <h3 class="app-title mt-5 text-xl font-black">{{ $t('Manage students professionally', 'إدارة الطلاب بشكل احترافي') }}</h3>
                    <p class="app-muted mt-3 leading-7">{{ $t('Keep student records, access, and performance in a clear structure instead of manual follow-up.', 'احتفظ ببيانات الطلاب ووصولهم وأدائهم داخل هيكل واضح بدل المتابعة اليدوية المرهقة.') }}</p>
                </div>

                <div class="surface-card p-6">
                    <i data-lucide="folder-kanban" class="h-7 w-7 text-emerald-500"></i>
                    <h3 class="app-title mt-5 text-xl font-black">{{ $t('Deliver content in a cleaner way', 'توصيل المحتوى بشكل أنظف') }}</h3>
                    <p class="app-muted mt-3 leading-7">{{ $t('Arrange materials, videos, and playlists so the student experience feels organized and trusted.', 'رتب الملفات والفيديوهات وقوائم التشغيل بشكل يخلي تجربة الطالب منظمة وواضحة وموثوقة.') }}</p>
                </div>

                <div class="surface-card p-6">
                    <i data-lucide="badge-percent" class="h-7 w-7 text-sky-500"></i>
                    <h3 class="app-title mt-5 text-xl font-black">{{ $t('Sell plans with smooth subscription flow', 'بيع الخطط باشتراك سلس') }}</h3>
                    <p class="app-muted mt-3 leading-7">{{ $t('Show active plans, accept payments, and support discounts through coupons in a structured flow.', 'اعرض الخطط النشطة، واستقبل المدفوعات، وادعم الخصومات بالكوبونات من خلال مسار منظم وواضح.') }}</p>
                </div>
            </div>
        </section>

        <section id="how-to-subscribe" class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="mb-10">
                <p class="app-muted text-xs font-black uppercase tracking-[0.25em]">{{ $t('How to get started', 'إزاي تبدأ معانا') }}</p>
                <h2 class="app-title mt-3 text-3xl font-black">{{ $t('Subscribe in 3 simple steps and start managing your teaching business right away.', 'اشترك في 3 خطوات بسيطة وابدأ تدير شغلك التعليمي فورًا.') }}</h2>
            </div>

            <div class="grid gap-6 md:grid-cols-3">
                {{-- Step 1 --}}
                <div class="surface-elevated relative rounded-[2rem] p-8 overflow-hidden">
                    <div class="absolute top-4 {{ app()->getLocale() === 'ar' ? 'left-4' : 'right-4' }} flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-600 text-xl font-black text-white shadow-lg shadow-indigo-500/30">1</div>
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300 mb-6">
                        <i data-lucide="package-search" class="h-7 w-7"></i>
                    </div>
                    <h3 class="app-title text-xl font-black">{{ $t('Choose Your Plan', 'اختار الخطة المناسبة') }}</h3>
                    <p class="app-muted mt-3 text-sm leading-7">{{ $t('Browse the available plans below and pick the one that fits your needs — each plan has different student limits and storage.', 'تصفح الخطط المتاحة تحت واختار اللي تناسب احتياجك — كل خطة ليها حدود مختلفة للطلاب والتخزين.') }}</p>
                </div>

                {{-- Step 2 --}}
                <div class="surface-elevated relative rounded-[2rem] p-8 overflow-hidden">
                    <div class="absolute top-4 {{ app()->getLocale() === 'ar' ? 'left-4' : 'right-4' }} flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-600 text-xl font-black text-white shadow-lg shadow-emerald-500/30">2</div>
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300 mb-6">
                        <i data-lucide="credit-card" class="h-7 w-7"></i>
                    </div>
                    <h3 class="app-title text-xl font-black">{{ $t('Fill Your Info & Pay', 'سجل بياناتك وادفع') }}</h3>
                    <p class="app-muted mt-3 text-sm leading-7">{{ $t('Enter your name, email, phone, and password — then complete the secure payment through Paymob. Your account is created automatically during checkout.', 'اكتب اسمك وإيميلك ورقم تليفونك وكلمة السر — وبعدها أكمل الدفع الآمن عبر Paymob. حسابك بيتعمل تلقائيًا أثناء الاشتراك.') }}</p>
                </div>

                {{-- Step 3 --}}
                <div class="surface-elevated relative rounded-[2rem] p-8 overflow-hidden">
                    <div class="absolute top-4 {{ app()->getLocale() === 'ar' ? 'left-4' : 'right-4' }} flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-600 text-xl font-black text-white shadow-lg shadow-sky-500/30">3</div>
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300 mb-6">
                        <i data-lucide="rocket" class="h-7 w-7"></i>
                    </div>
                    <h3 class="app-title text-xl font-black">{{ $t('Start Teaching!', 'ابدأ شغلك!') }}</h3>
                    <p class="app-muted mt-3 text-sm leading-7">{{ $t('Once payment is confirmed, you\'ll be redirected to your dashboard instantly. Add subjects, invite students, upload content, and create quizzes — all from one place.', 'بعد تأكيد الدفع، هتتحول لوحة تحكمك فورًا. ضيف مواد، واعزم طلاب، وارفع محتوى، واعمل اختبارات — كل ده من مكان واحد.') }}</p>
                </div>
            </div>

            <div class="mt-8 surface-card-muted rounded-[1.5rem] p-6 text-center">
                <p class="app-muted text-sm font-semibold">
                    <i data-lucide="info" class="inline h-4 w-4 -mt-0.5"></i>
                    {{ $t('Important: You cannot create an account without subscribing to a plan first. Choose a plan below to get started.', 'مهم: مش هتقدر تعمل حساب من غير ما تشترك في خطة الأول. اختار خطة من تحت عشان تبدأ.') }}
                </p>
            </div>
        </section>

        <section id="plans" class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="mb-8 flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
                <div>
                    <p class="app-muted text-xs font-black uppercase tracking-[0.25em]">{{ $t('Subscription plans', 'خطط الاشتراك') }}</p>
                    <h2 class="app-title mt-3 text-3xl font-black">{{ $t('Choose the package that fits your stage and start building a more organized teaching business.', 'اختر الباقة المناسبة لمرحلتك وابدأ تبني شغل تعليمي أكثر تنظيمًا واحترافية.') }}</h2>
                </div>
                <p class="app-muted max-w-xl text-sm">
                    {{ $t('Ready to scale your teaching business? 3lemne is designed to grow with you, allowing you to manage hundreds of students and unlimited content without the stress of manual follow-up.', 'جاهز لتوسيع شغلك التعليمي؟ 3lemne صُمم لينمو معك، حيث يتيح لك إدارة مئات الطلاب ومحتوى غير محدود دون ضغوط المتابعة اليدوية.') }}
                </p>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                @forelse ($plans as $plan)
                    <div class="surface-elevated rounded-[2rem] p-6 {{ $loop->first ? 'ring-2 ring-indigo-500/30' : '' }}">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <h3 class="app-title text-2xl font-black">{{ $plan->name }}</h3>
                                <p class="app-muted mt-2 text-sm leading-7">{{ $plan->description }}</p>
                            </div>
                            @if ($loop->first)
                                <span class="rounded-full bg-indigo-600 px-3 py-1 text-[11px] font-black uppercase tracking-[0.18em] text-white">{{ $t('Popular', 'الأكثر طلبًا') }}</span>
                            @endif
                        </div>

                        <div class="mt-8">
                            @if ($plan->discount_percentage > 0)
                                <p class="app-soft text-sm line-through">{{ number_format($plan->price) }} EGP</p>
                            @endif
                            <div class="locale-aware-row items-end gap-2">
                                <span class="app-title text-5xl font-black">{{ number_format($plan->final_price) }}</span>
                                <span class="app-muted pb-2 text-sm font-semibold">EGP</span>
                            </div>
                            @if ($plan->discount_percentage > 0)
                                <p class="mt-2 text-sm font-bold text-emerald-600 dark:text-emerald-300">{{ rtrim(rtrim(number_format($plan->discount_percentage, 1), '0'), '.') }}% {{ $t('discount already applied', 'تم تطبيق خصم الخطة') }}</p>
                            @endif
                        </div>

                        <div class="mt-8 grid gap-3">
                            <div class="surface-card-muted locale-aware-row justify-between p-4">
                                <span class="app-muted text-sm font-semibold">{{ $t('Students limit', 'حد الطلاب') }}</span>
                                <span class="app-title text-sm font-black">{{ number_format($plan->max_students) }}</span>
                            </div>
                            <div class="surface-card-muted locale-aware-row justify-between p-4">
                                <span class="app-muted text-sm font-semibold">{{ $t('Storage space', 'مساحة التخزين') }}</span>
                                <span class="app-title text-sm font-black">{{ rtrim(rtrim(number_format($plan->storage_limit_gb, 2), '0'), '.') }} GB</span>
                            </div>
                            <div class="surface-card-muted locale-aware-row justify-between p-4">
                                <span class="app-muted text-sm font-semibold">{{ $t('Duration', 'مدة الاشتراك') }}</span>
                                <span class="app-title text-sm font-black">{{ $plan->duration_days }} {{ $t('Days', 'يوم') }}</span>
                            </div>
                        </div>

                        <a href="{{ route('checkout.show', $plan) }}" class="mt-8 inline-flex w-full items-center justify-center rounded-2xl bg-indigo-600 px-5 py-3 text-sm font-black text-white transition hover:bg-indigo-700">
                            {{ $t('Subscribe with Paymob', 'اشترك عبر Paymob') }}
                        </a>
                    </div>
                @empty
                    <div class="surface-card col-span-full p-10 text-center">
                        <h3 class="app-title text-2xl font-black">{{ $t('No plans are available right now.', 'لا توجد خطط متاحة حاليًا.') }}</h3>
                        <p class="app-muted mt-3">{{ $t('Please check back soon or contact support for a custom setup.', 'يرجى المحاولة لاحقًا أو التواصل معنا إذا كنت تريد إعدادًا خاصًا.') }}</p>
                    </div>
                @endforelse
            </div>
        </section>
        <section id="support" class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
            <div class="rounded-[3rem] bg-slate-900 p-8 md:p-12 text-center relative overflow-hidden">
                <div class="absolute top-0 right-0 w-64 h-64 bg-indigo-500/10 rounded-full blur-3xl -mr-32 -mt-32"></div>
                <div class="absolute bottom-0 left-0 w-64 h-64 bg-sky-500/10 rounded-full blur-3xl -ml-32 -mb-32"></div>
                
                <div class="relative z-10">
                    <h2 class="text-3xl md:text-4xl font-black text-white mb-6">
                        {{ $t('Need help or have questions?', 'محتاج مساعدة أو عندك استفسار؟') }}
                    </h2>
                    <p class="text-slate-400 text-lg mb-10 max-w-2xl mx-auto">
                        {{ $t('Our support team is ready to help you set up your account or answer any questions about the system.', 'فريق الدعم بتاعنا جاهز يساعدك في إعداد حسابك أو الرد على أي استفسار يخص السيستم.') }}
                    </p>
                    
                    <div class="flex flex-col md:flex-row items-center justify-center gap-6">
                        <a href="https://wa.me/{{ \App\Models\Setting::get('support_whatsapp', '201067855817') }}" target="_blank" class="flex items-center gap-4 px-8 py-4 bg-emerald-600 hover:bg-emerald-700 text-white rounded-2xl font-bold transition-premium group">
                            <i data-lucide="phone" class="w-6 h-6 group-hover:rotate-12 transition-transform"></i>
                            <div class="text-left">
                                <p class="text-[10px] uppercase opacity-70 tracking-widest leading-none mb-1">WhatsApp Support</p>
                                <p class="text-lg leading-none">{{ \App\Models\Setting::get('support_phone', '01067855817') }}</p>
                            </div>
                        </a>
                        
                        <div class="text-slate-300 font-medium">
                            {{ $t('For alternative payment methods, please contact us directly.', 'لطرق دفع أخرى، يرجى التواصل معنا مباشرة.') }}
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="bg-white border-t border-slate-100 py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row justify-between items-center gap-8">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-sky-500 to-indigo-600 text-lg font-extrabold text-white shadow-lg">
                        3
                    </div>
                    <span class="text-xl font-black text-slate-900 tracking-tight">3lemne</span>
                </div>

                <div class="flex items-center gap-6">
                    @php
                        $fb = \App\Models\Setting::get('support_facebook');
                        $ig = \App\Models\Setting::get('support_instagram');
                        $email = \App\Models\Setting::get('support_email');
                    @endphp

                    @if($fb && $fb !== '#')
                        <a href="{{ $fb }}" target="_blank" class="text-slate-400 hover:text-indigo-600 transition-colors">
                            <i data-lucide="facebook" class="w-6 h-6"></i>
                        </a>
                    @endif

                    @if($ig && $ig !== '#')
                        <a href="{{ $ig }}" target="_blank" class="text-slate-400 hover:text-indigo-600 transition-colors">
                            <i data-lucide="instagram" class="w-6 h-6"></i>
                        </a>
                    @endif

                    @if($email)
                        <a href="mailto:{{ $email }}" class="text-slate-400 hover:text-indigo-600 transition-colors">
                            <i data-lucide="mail" class="w-6 h-6"></i>
                        </a>
                    @endif
                </div>

                <p class="text-slate-400 text-sm">
                    &copy; {{ date('Y') }} 3lemne. {{ $t('All rights reserved.', 'جميع الحقوق محفوظة.') }}
                </p>
            </div>
        </div>
    </footer>
@endsection
