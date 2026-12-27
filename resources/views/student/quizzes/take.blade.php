@extends('layouts.app')

@section('content')
@php
    $isAr = app()->getLocale() === 'ar';
    $t = fn (string $en, string $ar) => $isAr ? $ar : $en;
    $textResponses = $textResponses ?? [];
    $initMins = str_pad((string) intdiv((int) $secondsRemaining, 60), 2, '0', STR_PAD_LEFT);
    $initSecs = str_pad((string) ((int) $secondsRemaining % 60), 2, '0', STR_PAD_LEFT);
@endphp
    <div class="space-y-5 sm:space-y-6 max-w-4xl mx-auto pb-24">
        <!-- Sticky Header with Timer -->
        <div class="surface-card rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 p-4 sm:p-6 sticky top-0 z-10 backdrop-blur">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <h1 class="app-title text-xl sm:text-2xl font-black break-words">{{ $quiz->title }}</h1>
                    <p class="app-muted text-xs sm:text-sm mt-1">
                        {{ $t('Questions:', 'عدد الأسئلة:') }} <strong>{{ $questions->count() }}</strong>
                        @if($quiz->duration_minutes)
                            · {{ $quiz->duration_minutes }} {{ $t('min', 'دقيقة') }}
                        @endif
                    </p>
                </div>
                <div class="text-end shrink-0">
                    <p class="app-muted text-[11px] font-bold">{{ $t('Time Remaining', 'الوقت المتبقي') }}</p>
                    <p id="timer" dir="ltr" class="inline-block text-2xl sm:text-3xl font-black text-indigo-600 dark:text-indigo-400 font-mono">
                        {{ $initMins }}:{{ $initSecs }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Quiz Form -->
        <form action="{{ route('quizzes.submit', [$subject, $quiz, $attempt]) }}" method="POST" id="quizForm" class="space-y-5 sm:space-y-6">
            @csrf

            @forelse ($questions as $index => $question)
                @php
                    $isMultiSelect = ! $question->isEssay() && $question->options->where('is_correct', true)->count() > 1;
                    $selectedIds = $responses[$question->id] ?? [];
                    $selectedIds = is_array($selectedIds) ? array_map('intval', $selectedIds) : [(int) $selectedIds];
                    $savedText = $textResponses[$question->id] ?? '';
                @endphp
                <div class="surface-card rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 p-5 sm:p-6 space-y-4">
                    <!-- Question Number and Text -->
                    <div class="border-b border-slate-100 dark:border-slate-700/80 pb-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-bold text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">
                                    {{ $isAr ? 'سؤال ' . ($index + 1) . ' من ' . $questions->count() : 'Question ' . ($index + 1) . ' of ' . $questions->count() }}
                                </span>
                                @if ($isMultiSelect)
                                    <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">
                                        {{ $t('Select all that apply', 'يمكن اختيار أكثر من إجابة') }}
                                    </span>
                                @elseif ($question->isEssay())
                                    <span class="rounded-full bg-sky-50 px-2.5 py-0.5 text-[11px] font-bold text-sky-700 dark:bg-sky-500/15 dark:text-sky-300">
                                        {{ $t('Essay', 'سؤال مقالي') }}
                                    </span>
                                @endif
                            </div>
                            <span class="text-xs font-bold app-muted">
                                {{ number_format((float) ($question->points ?? 0), 1) }} {{ $t('pts', 'درجة') }}
                            </span>
                        </div>
                        <p class="app-title text-base sm:text-lg font-bold mt-3 whitespace-pre-line break-words">{{ $question->question_text }}</p>
                    </div>

                    @if ($question->image_path)
                        <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/50 p-3">
                            <img src="{{ url('img/' . $question->image_path) }}" alt="{{ $t('Question image', 'صورة السؤال') }}" loading="lazy"
                                 class="max-h-80 w-full object-contain">
                        </div>
                    @endif

                    @if ($question->isEssay())
                        <!-- Essay Response -->
                        <div class="mt-2">
                            <label for="essay_{{ $question->id }}" class="block text-sm font-semibold app-title mb-2">
                                {{ $t('Your Essay Answer', 'إجابتك المقالية') }}:
                            </label>
                            <textarea id="essay_{{ $question->id }}" name="text_responses[{{ $question->id }}]" rows="5" maxlength="5000"
                                      placeholder="{{ $t('Write your detailed answer here...', 'اكتب إجابتك بالتفصيل هنا...') }}"
                                      class="w-full rounded-xl border border-slate-300 bg-white p-4 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-900/70 dark:text-slate-100 dark:placeholder:text-slate-500">{{ $savedText }}</textarea>
                        </div>
                    @else
                        <!-- Options (single radio OR multi-select checkbox) -->
                        <div class="space-y-2.5">
                            @foreach ($question->options as $option)
                                @php
                                    $isSelected = in_array((int) $option->id, $selectedIds, true);
                                @endphp
                                <label class="option-item flex items-center gap-3 p-4 border border-slate-200 dark:border-slate-700 rounded-xl cursor-pointer hover:bg-indigo-50/60 dark:hover:bg-slate-700/40 transition {{ $isSelected ? 'bg-indigo-50/70 border-indigo-400 dark:bg-indigo-500/10 dark:border-indigo-500/50' : '' }}">
                                    <input type="{{ $isMultiSelect ? 'checkbox' : 'radio' }}"
                                           name="responses[{{ $question->id }}]{{ $isMultiSelect ? '[]' : '' }}"
                                           value="{{ $option->id }}"
                                           {{ $isSelected ? 'checked' : '' }}
                                           class="{{ $isMultiSelect ? 'premium-checkbox-blue' : 'premium-radio-blue' }}" />
                                    <span class="app-title text-sm sm:text-base font-medium break-words">{{ $option->option_text }}</span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <div class="bg-amber-50 border border-amber-200 dark:bg-amber-500/10 dark:border-amber-500/30 rounded-2xl p-6 text-center">
                    <p class="text-amber-800 dark:text-amber-200 font-semibold">{{ $t('No questions in this quiz', 'لا توجد أسئلة في هذا الكويز حالياً') }}</p>
                </div>
            @endforelse

            <!-- Submit Bar -->
            <div class="surface-card rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 p-4 sm:p-6 flex flex-col sm:flex-row gap-3">
                <button type="submit" id="submitQuizBtn"
                        class="flex-1 px-6 py-3 bg-emerald-600 text-white rounded-xl font-bold text-sm hover:bg-emerald-700 transition">
                    {{ $t('Submit Quiz', 'تسليم الكويز') }}
                </button>
                <button type="button" id="saveDraftBtn"
                        class="flex-1 px-6 py-3 border border-slate-300 dark:border-slate-600 app-title rounded-xl font-bold text-sm hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                    {{ $t('Save Draft', 'حفظ المسودة محلياً') }}
                </button>
            </div>
            <p id="draftStatus" class="hidden text-center text-xs font-bold text-emerald-600 dark:text-emerald-400"></p>
        </form>

        <!-- Warning -->
        <div class="bg-rose-50 border border-rose-200 dark:bg-rose-500/10 dark:border-rose-500/30 rounded-2xl p-4 text-xs sm:text-sm text-rose-700 dark:text-rose-300">
            <p>
                <strong>{{ $t('Important:', 'تنبيه مهم:') }}</strong>
                {{ $t('You can only take this quiz once. Please review your answers before submitting!', 'يمكنك أداء هذا الاختبار مرة واحدة فقط. راجع إجاباتك جيداً قبل الضغط على تسليم!') }}
            </p>
        </div>
    </div>

    <script>
        (function () {
            const draftKey = 'quiz_{{ $attempt->id }}_draft_v2';
            const form = document.getElementById('quizForm');
            const timerEl = document.getElementById('timer');
            const submitBtn = document.getElementById('submitQuizBtn');
            const saveDraftBtn = document.getElementById('saveDraftBtn');
            const draftStatus = document.getElementById('draftStatus');
            const confirmMsg = @js($t('Are you sure you want to submit your answers?', 'هل أنت متأكد من تسليم إجاباتك الآن؟'));
            const timeUpMsg = @js($t('Time is up! Your answers will be submitted.', 'انتهى الوقت! سيتم تسليم إجاباتك تلقائياً.'));
            const draftSavedMsg = @js($t('Draft saved on this device.', 'تم حفظ إجاباتك كمسودة على هذا الجهاز بنجاح.'));

            let isSubmitting = false;
            let timeRemaining = {{ (int) $secondsRemaining }};

            function collectDraft() {
                const payload = { options: {}, texts: {} };
                form.querySelectorAll('input[type="radio"]:checked, input[type="checkbox"]:checked').forEach((el) => {
                    if (!payload.options[el.name]) {
                        payload.options[el.name] = [];
                    }
                    payload.options[el.name].push(el.value);
                });
                form.querySelectorAll('textarea').forEach((el) => {
                    if (el.value !== '') {
                        payload.texts[el.name] = el.value;
                    }
                });
                return payload;
            }

            function saveDraft(showNotice = false) {
                try {
                    localStorage.setItem(draftKey, JSON.stringify(collectDraft()));
                    if (showNotice && draftStatus) {
                        draftStatus.textContent = draftSavedMsg;
                        draftStatus.classList.remove('hidden');
                        setTimeout(() => draftStatus.classList.add('hidden'), 3000);
                    }
                } catch (e) {}
            }

            function restoreDraft() {
                try {
                    const raw = localStorage.getItem(draftKey);
                    if (!raw) return;
                    const payload = JSON.parse(raw);
                    if (payload && payload.options) {
                        Object.entries(payload.options).forEach(([name, values]) => {
                            if (!Array.isArray(values)) return;
                            form.querySelectorAll('input').forEach((el) => {
                                if (el.name === name && values.includes(el.value)) {
                                    el.checked = true;
                                }
                            });
                        });
                    }
                    if (payload && payload.texts) {
                        Object.entries(payload.texts).forEach(([name, value]) => {
                            const textarea = Array.from(form.querySelectorAll('textarea')).find((el) => el.name === name);
                            if (textarea && textarea.value === '' && typeof value === 'string') {
                                textarea.value = value;
                            }
                        });
                    }
                } catch (e) {}
            }

            function clearDraftAndSubmit(auto = false) {
                if (isSubmitting) return;
                isSubmitting = true;
                try { localStorage.removeItem(draftKey); } catch (e) {}
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.classList.add('opacity-70', 'cursor-wait');
                }
                if (auto) {
                    form.submit();
                }
            }

            restoreDraft();
            form.addEventListener('change', () => saveDraft(false));
            form.addEventListener('input', () => saveDraft(false));
            if (saveDraftBtn) {
                saveDraftBtn.addEventListener('click', () => saveDraft(true));
            }

            form.addEventListener('submit', (e) => {
                if (isSubmitting) {
                    e.preventDefault();
                    return;
                }
                if (!confirm(confirmMsg)) {
                    e.preventDefault();
                    return;
                }
                clearDraftAndSubmit(false);
            });

            window.addEventListener('beforeunload', (e) => {
                if (isSubmitting) return;
                e.preventDefault();
                e.returnValue = '';
            });

            function updateTimer() {
                const mins = String(Math.floor(timeRemaining / 60)).padStart(2, '0');
                const secs = String(timeRemaining % 60).padStart(2, '0');
                timerEl.textContent = mins + ':' + secs;

                if (timeRemaining <= 300) {
                    timerEl.classList.remove('text-indigo-600', 'dark:text-indigo-400');
                    timerEl.classList.add('text-rose-600', 'dark:text-rose-400');
                }
                if (timeRemaining <= 60) {
                    timerEl.classList.add('animate-pulse');
                }

                if (timeRemaining > 0) {
                    timeRemaining--;
                    setTimeout(updateTimer, 1000);
                } else {
                    alert(timeUpMsg);
                    clearDraftAndSubmit(true);
                }
            }

            updateTimer();
        })();
    </script>
@endsection
