@extends('layouts.app')

@section('content')
    @php $isAr = app()->getLocale() === 'ar'; @endphp

    <div class="space-y-6 max-w-5xl mx-auto pb-12">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <a href="{{ route('quizzes.index', $subject) }}"
                   class="inline-flex items-center gap-1.5 text-sm font-semibold text-blue-600 hover:text-blue-700 mb-2">
                    <i data-lucide="{{ $isAr ? 'arrow-right' : 'arrow-left' }}" class="w-4 h-4"></i>
                    <span>{{ $isAr ? 'العودة للاختبارات' : __('Back to Quizzes') }}</span>
                </a>
                <h1 class="text-3xl font-bold text-gray-800">{{ $quiz->title }}</h1>
                @if (filled($quiz->description))
                    <p class="text-gray-500 mt-1">{{ $quiz->description }}</p>
                @endif
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('quizzes.results', [$subject, $quiz]) }}"
                   style="background-color:#4f46e5;color:#ffffff;"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-bold hover:bg-indigo-700 transition shadow-sm">
                    <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
                    <span>{{ __('Student Results') }}</span>
                </a>
                <a href="{{ route('quizzes.analysis', [$subject, $quiz]) }}"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 text-sm font-bold hover:bg-slate-50 transition shadow-sm">
                    <i data-lucide="pie-chart" class="w-4 h-4"></i>
                    <span>{{ __('Question Analysis') }}</span>
                </a>
                @if ($totalAttemptsCount === 0)
                    <a href="{{ route('quizzes.edit', [$subject, $quiz]) }}"
                       class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 text-sm font-bold hover:bg-slate-50 transition shadow-sm">
                        <i data-lucide="edit" class="w-4 h-4"></i>
                        <span>{{ __('Edit Quiz') }}</span>
                    </a>
                @endif
            </div>
        </div>

        <!-- Quiz Info Cards -->
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
            <div class="bg-white rounded-xl p-4 border border-gray-200 shadow-sm">
                <p class="text-xs font-bold text-gray-500">{{ __('Start Time') }}</p>
                <p class="text-base font-bold text-gray-800 mt-1" dir="ltr">{{ $quiz->start_time?->format('d/m H:i') ?? '—' }}</p>
            </div>
            <div class="bg-white rounded-xl p-4 border border-gray-200 shadow-sm">
                <p class="text-xs font-bold text-gray-500">{{ __('End Time') }}</p>
                <p class="text-base font-bold text-gray-800 mt-1" dir="ltr">{{ $quiz->end_time?->format('d/m H:i') ?? '—' }}</p>
            </div>
            <div class="bg-white rounded-xl p-4 border border-gray-200 shadow-sm">
                <p class="text-xs font-bold text-gray-500">{{ __('Duration') }}</p>
                <p class="text-base font-bold text-gray-800 mt-1">{{ $quiz->duration_minutes }} {{ __('minutes') }}</p>
            </div>
            <div class="bg-white rounded-xl p-4 border border-gray-200 shadow-sm">
                <p class="text-xs font-bold text-gray-500">{{ __('Questions') }}</p>
                <p class="text-base font-bold text-gray-800 mt-1">{{ $questionsCount }}</p>
            </div>
            <div class="bg-white rounded-xl p-4 border border-gray-200 shadow-sm">
                <p class="text-xs font-bold text-gray-500">{{ __('Total Score') }}</p>
                <p class="text-base font-bold text-blue-600 mt-1">{{ number_format((float) $quiz->total_score, 1) }}</p>
            </div>
        </div>

        <!-- Public Link -->
        <div class="bg-sky-50 rounded-2xl border border-sky-200 p-5 space-y-3">
            <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                <div>
                    <p class="text-sm font-bold text-sky-800">{{ __('Public quiz link') }}</p>
                    <p class="text-xs text-slate-600 mt-0.5">{{ __('Send this link to students to enter the quiz from their phones.') }}</p>
                </div>
                <button type="button" onclick="copyPublicLink()"
                        style="background-color:#4f46e5;color:#ffffff;"
                        class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-bold hover:bg-indigo-700 transition whitespace-nowrap shrink-0">
                    {{ __('Copy Link') }}
                </button>
            </div>
            <div class="rounded-xl bg-white border border-sky-100 px-4 py-3 text-sm text-slate-700 break-all text-left" dir="ltr" id="publicQuizLink">{{ $quiz->public_url }}</div>
        </div>

        <!-- Group Schedule -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-lg font-bold text-gray-800">{{ __('Group Schedule') }}</h2>
                <span class="text-xs font-semibold text-gray-500">
                    {{ $quiz->groups->count() ? $quiz->groups->count() . ' ' . __('groups') : __('All groups use main schedule') }}
                </span>
            </div>

            @if ($quiz->groups->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach ($quiz->groups as $group)
                        <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                            <p class="font-bold text-gray-800 text-sm">{{ $group->name }}</p>
                            <p class="mt-1 text-xs text-gray-600" dir="ltr">
                                {{ \Carbon\Carbon::parse($group->pivot->start_time)->format('d/m/Y H:i') }}
                                -
                                {{ \Carbon\Carbon::parse($group->pivot->end_time)->format('d/m/Y H:i') }}
                            </p>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-gray-500">
                    {{ __('This quiz is available to every group in the subject using the main start and end time above.') }}
                </p>
            @endif
        </div>

        <!-- Questions Preview -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 space-y-6">
            <h2 class="text-lg font-bold text-gray-800">{{ __('Questions Preview') }}</h2>

            @forelse ($quiz->questions as $index => $question)
                <div class="border-b border-gray-100 pb-6 last:border-b-0 last:pb-0">
                    <div class="flex items-start justify-between gap-3 mb-3">
                        <p class="font-bold text-gray-800 leading-relaxed">
                            {{ __('Question') }} {{ $index + 1 }}: {{ $question->question_text }}
                        </p>
                        <span class="text-xs font-bold text-slate-600 bg-slate-100 px-2.5 py-1 rounded-lg whitespace-nowrap shrink-0">
                            {{ __('Points:') }} {{ number_format((float) $question->points, 1) }}
                        </span>
                    </div>
                    @if ($question->image_path)
                        <div class="mb-4">
                            <img src="{{ url('img/' . $question->image_path) }}" alt="{{ __('Question image') }}"
                                 class="max-h-72 rounded-xl border border-gray-200 object-contain">
                        </div>
                    @endif

                    @if (($question->type ?? 'multiple_choice') === 'essay')
                        <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 space-y-1">
                            <p class="text-xs font-bold text-emerald-800">
                                {{ $isAr ? 'سؤال مقالي — الإجابة النموذجية:' : __('Essay Question — Model Answer:') }}
                            </p>
                            <p class="text-sm text-emerald-900 whitespace-pre-line">
                                {{ filled($question->model_answer) ? $question->model_answer : ($isAr ? 'لم تُضف إجابة نموذجية.' : __('No model answer provided.')) }}
                            </p>
                        </div>
                    @else
                        <div class="space-y-2">
                            @foreach ($question->options as $option)
                                <div class="flex items-center gap-3 p-3 rounded-xl {{ $option->is_correct ? 'bg-green-50 border border-green-200' : 'bg-gray-50' }}">
                                    @if ($option->is_correct)
                                        <i data-lucide="check-circle" class="w-5 h-5 text-green-600 shrink-0"></i>
                                    @else
                                        <i data-lucide="circle" class="w-5 h-5 text-gray-400 shrink-0"></i>
                                    @endif
                                    <span class="text-sm text-gray-800">{{ $option->option_text }}</span>
                                    @if ($option->is_correct)
                                        <span class="ms-auto text-xs font-bold text-green-700 bg-green-100 px-2.5 py-0.5 rounded-lg whitespace-nowrap shrink-0">
                                            {{ __('Correct Answer') }}
                                        </span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <p class="text-gray-500 text-center py-6">{{ __('No questions added yet.') }}</p>
            @endforelse
        </div>

        <!-- Attempts Summary (Paginated + Per-Teacher Student Name Isolation) -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-lg font-bold text-gray-800">{{ __('Student Attempts') }}</h2>
                <span class="text-xs font-bold text-slate-500 bg-slate-100 px-2.5 py-1 rounded-full">
                    {{ $totalAttemptsCount }}
                </span>
            </div>

            @if ($totalAttemptsCount > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr class="whitespace-nowrap">
                                <th class="px-4 py-3 text-start font-bold text-gray-700">{{ __('Student') }}</th>
                                <th class="px-4 py-3 text-start font-bold text-gray-700">{{ __('Attempted') }}</th>
                                <th class="px-4 py-3 text-center font-bold text-gray-700">{{ __('Score') }}</th>
                                <th class="px-4 py-3 text-center font-bold text-gray-700">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($attempts as $attempt)
                                @php
                                    $studentName = $studentNameOverrides->get($attempt->student_id)
                                        ?: ($attempt->student?->full_name ?? ($isAr ? 'طالب محذوف' : __('Deleted Student')));
                                @endphp
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-4 py-3 font-medium text-gray-900">{{ $studentName }}</td>
                                    <td class="px-4 py-3 text-gray-600 whitespace-nowrap" dir="ltr">
                                        {{ $attempt->started_at?->format('d/m/Y H:i') ?? '—' }}
                                    </td>
                                    <td class="px-4 py-3 text-center whitespace-nowrap">
                                        @if ($attempt->status === 'absent')
                                            <span class="text-gray-400">—</span>
                                        @elseif ($attempt->is_completed && $attempt->score !== null)
                                            <span class="font-bold text-gray-900">{{ number_format((float) $attempt->score, 1) }} / {{ number_format((float) $quiz->total_score, 1) }}</span>
                                        @else
                                            <span class="text-gray-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-center whitespace-nowrap">
                                        @if ($attempt->status === 'absent')
                                            <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700">
                                                {{ $isAr ? 'غائب' : __('Absent') }}
                                            </span>
                                        @elseif ($attempt->is_completed)
                                            <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800">
                                                {{ __('Completed') }}
                                            </span>
                                        @else
                                            <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800">
                                                {{ __('In Progress') }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="pt-2 flex justify-center">
                    {{ $attempts->links() }}
                </div>
            @else
                <p class="text-gray-500 text-center py-8">{{ __('No student attempts yet') }}</p>
            @endif
        </div>
    </div>

    <!-- Inline Toast -->
    <div id="quizShowCopyToast"
         class="hidden fixed bottom-6 start-1/2 -translate-x-1/2 rtl:translate-x-1/2 z-50 bg-slate-900 text-white text-sm font-bold px-5 py-2.5 rounded-full shadow-xl">
        {{ __('Quiz link copied') }}
    </div>

    <script>
        function showQuizShowToast() {
            const toast = document.getElementById('quizShowCopyToast');
            if (!toast) return;
            toast.classList.remove('hidden');
            clearTimeout(window.__quizShowToastTimer);
            window.__quizShowToastTimer = setTimeout(() => toast.classList.add('hidden'), 2200);
        }

        function fallbackCopyPublicLink(text) {
            const temp = document.createElement('textarea');
            temp.value = text;
            temp.setAttribute('readonly', '');
            temp.style.position = 'fixed';
            temp.style.opacity = '0';
            document.body.appendChild(temp);
            temp.select();
            try {
                document.execCommand('copy');
                showQuizShowToast();
            } finally {
                document.body.removeChild(temp);
            }
        }

        function copyPublicLink() {
            const el = document.getElementById('publicQuizLink');
            const text = el ? el.textContent.trim() : '';
            if (!text) return;
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text)
                    .then(showQuizShowToast)
                    .catch(() => fallbackCopyPublicLink(text));
            } else {
                fallbackCopyPublicLink(text);
            }
        }
    </script>
@endsection
