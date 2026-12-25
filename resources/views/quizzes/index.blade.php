@extends('layouts.app')

@section('content')
    @php
        $isAr = app()->getLocale() === 'ar';
        $now = now();
    @endphp

    <div class="space-y-5 pb-12">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <a href="{{ route('subjects.show', $subject) }}"
                   class="inline-flex items-center gap-1.5 text-sm font-semibold text-blue-600 hover:text-blue-700 mb-2">
                    <i data-lucide="{{ $isAr ? 'arrow-right' : 'arrow-left' }}" class="w-4 h-4"></i>
                    <span>{{ __('Back to Subject') }}</span>
                </a>
                <h1 class="text-3xl font-bold text-gray-800">{{ $subject->name }} - {{ __('Quizzes') }}</h1>
                <p class="text-gray-500 mt-1">{{ __('Manage quizzes for this subject') }}</p>
            </div>
            <div class="flex flex-wrap gap-2.5">
                <a href="{{ route('question-bank.index', $subject) }}"
                   class="flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-slate-200 text-slate-700 text-sm font-bold hover:bg-slate-50 transition shadow-sm w-full sm:w-auto">
                    <i data-lucide="library" class="w-4 h-4"></i>
                    <span>{{ __('Question Bank') }}</span>
                </a>
                <a href="{{ route('quizzes.create', $subject) }}"
                   style="background-color:#4f46e5;color:#ffffff;"
                   class="flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-bold hover:bg-indigo-700 transition shadow-sm w-full sm:w-auto">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>{{ __('Create Quiz') }}</span>
                </a>
            </div>
        </div>

        <!-- Search & Status Filter (scoped CSS grid — immune to stale Vite build) -->
        <style>
            .quiz-index-filters {
                display: grid;
                grid-template-columns: 1fr;
                gap: 10px;
                align-items: center;
            }
            .quiz-index-filters .qi-ctrl {
                height: 44px !important;
                min-height: 44px !important;
                width: 100%;
                box-sizing: border-box;
                padding-top: 0 !important;
                padding-bottom: 0 !important;
                line-height: 1.4 !important;
            }
            .quiz-index-filters select.qi-ctrl {
                padding-inline-start: 12px !important;
                padding-inline-end: 30px !important;
            }
            @media (min-width: 768px) {
                .quiz-index-filters {
                    grid-template-columns: minmax(200px, 1fr) 190px auto;
                }
            }
        </style>
        <form method="GET" action="{{ route('quizzes.index', $subject) }}"
              class="bg-white border border-slate-200 rounded-2xl px-4 py-3 shadow-sm">
            <div class="quiz-index-filters">
                <div class="min-w-0">
                    <input type="text" name="q" value="{{ $search ?? '' }}" autocomplete="off"
                           placeholder="{{ $isAr ? 'ابحث باسم الاختبار أو الوصف...' : __('Search quizzes...') }}"
                           class="qi-ctrl px-4 border border-slate-200 rounded-xl text-sm bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                </div>
                <div class="min-w-0">
                    <select name="status"
                            class="qi-ctrl border border-slate-200 rounded-xl text-sm bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                        <option value="all" @selected(($status ?? 'all') === 'all')>{{ $isAr ? 'كل الحالات' : __('All Statuses') }}</option>
                        <option value="live" @selected(($status ?? 'all') === 'live')>{{ $isAr ? 'نشط الآن' : __('Live') }}</option>
                        <option value="upcoming" @selected(($status ?? 'all') === 'upcoming')>{{ $isAr ? 'قادم' : __('Upcoming') }}</option>
                        <option value="ended" @selected(($status ?? 'all') === 'ended')>{{ $isAr ? 'منتهي' : __('Ended') }}</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit"
                            style="height:44px;background-color:#4f46e5;color:#ffffff;"
                            class="flex-1 sm:flex-none px-5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-bold transition whitespace-nowrap">
                        {{ $isAr ? 'بحث' : __('Search') }}
                    </button>
                    @if (!empty($search) || (($status ?? 'all') !== 'all'))
                        <a href="{{ route('quizzes.index', $subject) }}"
                           style="height:44px;"
                           class="px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-sm font-bold transition whitespace-nowrap inline-flex items-center justify-center">
                            {{ $isAr ? 'إعادة' : __('Reset') }}
                        </a>
                    @endif
                </div>
            </div>
        </form>

        <!-- Quizzes Table (compact columns so everything fits cleanly without clipping) -->
        @if ($quizzes->count() > 0)
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-x-auto">
                <table class="w-full text-start border-collapse">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr class="whitespace-nowrap">
                            <th class="px-4 py-3 text-start text-xs font-bold text-gray-600">{{ __('Title') }}</th>
                            <th class="px-3 py-3 text-center text-xs font-bold text-gray-600">{{ $isAr ? 'الحالة' : __('Status') }}</th>
                            <th class="px-3 py-3 text-center text-xs font-bold text-gray-600">{{ __('Public Link') }}</th>
                            <th class="px-3 py-3 text-start text-xs font-bold text-gray-600">{{ __('Groups') }}</th>
                            <th class="px-3 py-3 text-start text-xs font-bold text-gray-600">{{ $isAr ? 'الفترة الزمنية' : __('Schedule') }}</th>
                            <th class="px-3 py-3 text-center text-xs font-bold text-gray-600">{{ $isAr ? 'الأسئلة / الدرجة' : __('Q / Score') }}</th>
                            <th class="px-3 py-3 text-center text-xs font-bold text-gray-600">{{ __('Attempts') }}</th>
                            <th class="px-4 py-3 text-end text-xs font-bold text-gray-600">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($quizzes as $quiz)
                            @php
                                if ($quiz->groups->isNotEmpty()) {
                                    $hasLiveGroup = $quiz->groups->contains(function ($g) use ($now) {
                                        $gs = \Carbon\Carbon::parse($g->pivot->start_time);
                                        $ge = \Carbon\Carbon::parse($g->pivot->end_time);
                                        return $gs->lte($now) && $ge->gte($now);
                                    });
                                    $hasUpcomingGroup = $quiz->groups->contains(fn ($g) => \Carbon\Carbon::parse($g->pivot->start_time)->gt($now));
                                    $effectiveStart = $quiz->groups->min(fn ($g) => \Carbon\Carbon::parse($g->pivot->start_time));
                                    $effectiveEnd = $quiz->groups->max(fn ($g) => \Carbon\Carbon::parse($g->pivot->end_time));

                                    if ($hasLiveGroup) {
                                        $badgeText = $isAr ? 'نشط الآن' : __('Live');
                                        $badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                                    } elseif ($hasUpcomingGroup) {
                                        $badgeText = $isAr ? 'قادم' : __('Upcoming');
                                        $badgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
                                    } else {
                                        $badgeText = $isAr ? 'منتهي' : __('Ended');
                                        $badgeClass = 'bg-slate-100 text-slate-600 border-slate-200';
                                    }
                                } else {
                                    $effectiveStart = $quiz->start_time;
                                    $effectiveEnd = $quiz->end_time;
                                    if ($quiz->start_time && $quiz->start_time->gt($now)) {
                                        $badgeText = $isAr ? 'قادم' : __('Upcoming');
                                        $badgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
                                    } elseif ($quiz->end_time && $quiz->end_time->lt($now)) {
                                        $badgeText = $isAr ? 'منتهي' : __('Ended');
                                        $badgeClass = 'bg-slate-100 text-slate-600 border-slate-200';
                                    } else {
                                        $badgeText = $isAr ? 'نشط الآن' : __('Live');
                                        $badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                                    }
                                }
                            @endphp
                            <tr class="hover:bg-gray-50/70 transition">
                                <td class="px-4 py-3.5 max-w-xs">
                                    <p class="font-bold text-sm text-gray-900 truncate" title="{{ $quiz->title }}">{{ $quiz->title }}</p>
                                    <p class="text-xs text-gray-500 truncate mt-0.5">
                                        {{ filled($quiz->description) ? Str::limit($quiz->description, 45) : __('No description') }}
                                    </p>
                                </td>
                                <td class="px-3 py-3.5 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full border text-xs font-bold {{ $badgeClass }}">
                                        {{ $badgeText }}
                                    </span>
                                </td>
                                <td class="px-3 py-3.5 text-xs whitespace-nowrap">
                                    <div class="flex items-center justify-center gap-1.5 {{ $badgeText === ($isAr ? 'منتهي' : __('Ended')) ? 'opacity-60' : '' }}">
                                        <a href="{{ $quiz->public_url }}" target="_blank" rel="noopener noreferrer"
                                           class="text-sky-600 hover:text-sky-700 font-semibold">
                                            {{ __('Open') }}
                                        </a>
                                        <button type="button"
                                                data-link="{{ $quiz->public_url }}"
                                                onclick="copyQuizLink(this.dataset.link)"
                                                class="text-xs font-bold px-2 py-0.5 rounded-md bg-sky-100 text-sky-700 hover:bg-sky-200 transition">
                                            {{ __('Copy') }}
                                        </button>
                                    </div>
                                </td>
                                <td class="px-3 py-3.5 text-xs text-gray-600">
                                    @if ($quiz->groups->isNotEmpty())
                                        <span class="line-clamp-2">{{ $quiz->groups->pluck('name')->join(', ') }}</span>
                                    @else
                                        <span>{{ __('All groups') }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5 text-xs text-gray-600 whitespace-nowrap">
                                    <div class="flex items-center gap-1">
                                        <span class="text-gray-400">{{ $isAr ? 'من:' : 'From:' }}</span>
                                        <span dir="ltr" class="font-medium text-gray-700">{{ $effectiveStart?->format('d/m/Y H:i') ?? '—' }}</span>
                                    </div>
                                    <div class="flex items-center gap-1 mt-0.5">
                                        <span class="text-gray-400">{{ $isAr ? 'إلى:' : 'To:' }}</span>
                                        <span dir="ltr" class="font-medium text-gray-700">{{ $effectiveEnd?->format('d/m/Y H:i') ?? '—' }}</span>
                                    </div>
                                </td>
                                <td class="px-3 py-3.5 text-xs text-center whitespace-nowrap">
                                    <span class="font-bold text-gray-800">{{ $quiz->questions_count }}</span>
                                    <span class="text-gray-400 mx-0.5">/</span>
                                    <span class="font-bold text-blue-600">{{ number_format((float) $quiz->total_score, 1) }}</span>
                                </td>
                                <td class="px-3 py-3.5 text-sm font-bold text-indigo-700 text-center whitespace-nowrap">
                                    {{ $quiz->completed_attempts_count }}
                                </td>
                                <td class="px-4 py-3.5 text-end whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <a href="{{ route('quizzes.show', [$subject, $quiz]) }}"
                                           class="p-1.5 rounded-lg text-blue-600 hover:bg-blue-50 transition" title="{{ __('View') }}">
                                            <i data-lucide="eye" class="w-4 h-4"></i>
                                        </a>
                                        @if ($quiz->attempts_count === 0)
                                            <a href="{{ route('quizzes.edit', [$subject, $quiz]) }}"
                                               class="p-1.5 rounded-lg text-amber-600 hover:bg-amber-50 transition" title="{{ __('Edit') }}">
                                                <i data-lucide="edit" class="w-4 h-4"></i>
                                            </a>
                                        @endif
                                        <a href="{{ route('quizzes.results', [$subject, $quiz]) }}"
                                           class="p-1.5 rounded-lg text-green-600 hover:bg-green-50 transition" title="{{ __('Student Results') }}">
                                            <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
                                        </a>
                                        <a href="{{ route('quizzes.analysis', [$subject, $quiz]) }}"
                                           class="p-1.5 rounded-lg text-indigo-600 hover:bg-indigo-50 transition" title="{{ __('Question Analysis') }}">
                                            <i data-lucide="pie-chart" class="w-4 h-4"></i>
                                        </a>
                                        <form action="{{ route('quizzes.destroy', [$subject, $quiz]) }}" method="POST"
                                              class="inline" onsubmit="return confirm(@json(__('Are you sure?')))">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="p-1.5 rounded-lg text-red-600 hover:bg-red-50 transition" title="{{ __('Delete') }}">
                                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="flex justify-center">
                {{ $quizzes->links() }}
            </div>
        @else
            <div class="bg-white rounded-2xl p-10 border border-dashed border-gray-300 text-center">
                <p class="text-gray-500 text-lg">
                    {{ (!empty($search) || (($status ?? 'all') !== 'all'))
                        ? ($isAr ? 'لا توجد اختبارات مطابقة لبحثك.' : __('No quizzes match your filter.'))
                        : __('No quizzes yet. Create your first quiz!') }}
                </p>
                <a href="{{ route('quizzes.create', $subject) }}"
                   class="mt-4 inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 text-white font-bold hover:bg-blue-700 transition">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>{{ __('Create Quiz') }}</span>
                </a>
            </div>
        @endif
    </div>

    <!-- Inline Toast -->
    <div id="quizCopyToast"
         class="hidden fixed bottom-6 start-1/2 -translate-x-1/2 rtl:translate-x-1/2 z-50 bg-slate-900 text-white text-sm font-bold px-5 py-2.5 rounded-full shadow-xl">
        {{ __('Quiz link copied') }}
    </div>

    <script>
        function showQuizCopyToast() {
            const toast = document.getElementById('quizCopyToast');
            if (!toast) return;
            toast.classList.remove('hidden');
            clearTimeout(window.__quizCopyToastTimer);
            window.__quizCopyToastTimer = setTimeout(() => toast.classList.add('hidden'), 2200);
        }

        function fallbackCopyText(link) {
            const temp = document.createElement('textarea');
            temp.value = link;
            temp.setAttribute('readonly', '');
            temp.style.position = 'fixed';
            temp.style.opacity = '0';
            document.body.appendChild(temp);
            temp.select();
            try {
                document.execCommand('copy');
                showQuizCopyToast();
            } finally {
                document.body.removeChild(temp);
            }
        }

        function copyQuizLink(link) {
            if (!link) return;
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(link)
                    .then(showQuizCopyToast)
                    .catch(() => fallbackCopyText(link));
            } else {
                fallbackCopyText(link);
            }
        }
    </script>
@endsection
