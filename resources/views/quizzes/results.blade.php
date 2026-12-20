@extends('layouts.app')

@section('content')
    <div class="space-y-6 max-w-5xl mx-auto">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-800">{{ $quiz->title }} - {{ __('Results') }}</h1>
                <p class="text-gray-500 mt-2">{{ __('Student scores and statistics') }}</p>
            </div>
            <div class="flex items-center gap-4">
                <nav class="flex gap-1 bg-gray-100 p-1 rounded-xl">
                    <a href="{{ route('quizzes.results', [$subject, $quiz]) }}" 
                       class="px-4 py-2 rounded-lg text-sm font-medium transition {{ Route::is('quizzes.results') ? 'bg-white text-blue-600 shadow-sm' : 'text-gray-500 hover:text-gray-700' }}">
                        {{ __('Student Results') }}
                    </a>
                    <a href="{{ route('quizzes.analysis', [$subject, $quiz]) }}" 
                       class="px-4 py-2 rounded-lg text-sm font-medium transition {{ Route::is('quizzes.analysis') ? 'bg-white text-blue-600 shadow-sm' : 'text-gray-500 hover:text-gray-700' }}">
                        {{ __('Question Analysis') }}
                    </a>
                </nav>
                <a href="{{ route('quizzes.show', [$subject, $quiz]) }}" class="text-blue-600 hover:text-blue-700">
                    <i data-lucide="arrow-left" class="w-5 h-5"></i>
                </a>
            </div>
        </div>

        <!-- Statistics Cards -->
        @php
            $completedAttempts = $attempts->filter(fn($a) => $a->is_completed);
            $avgScore = $completedAttempts->avg('score') ?? 0;
            $highestScore = $completedAttempts->max('score') ?? 0;
            $lowestScore = $completedAttempts->min('score') ?? 0;
        @endphp

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-white rounded-lg p-4 border border-gray-200">
                <p class="text-sm text-gray-600">{{ __('Total Attempts') }}</p>
                <p class="text-2xl font-bold text-blue-600 mt-1">{{ $attempts->count() }}</p>
            </div>
            <div class="bg-white rounded-lg p-4 border border-gray-200">
                <p class="text-sm text-gray-600">{{ __('Average Score') }}</p>
                <p class="text-2xl font-bold text-green-600 mt-1">{{ number_format($avgScore, 1) }} / {{ number_format($quiz->total_score, 1) }}</p>
            </div>
            <div class="bg-white rounded-lg p-4 border border-gray-200">
                <p class="text-sm text-gray-600">{{ __('Highest Score') }}</p>
                <p class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($highestScore, 1) }} / {{ number_format($quiz->total_score, 1) }}</p>
            </div>
            <div class="bg-white rounded-lg p-4 border border-gray-200">
                <p class="text-sm text-gray-600">{{ __('Lowest Score') }}</p>
                <p class="text-2xl font-bold text-orange-600 mt-1">{{ number_format($lowestScore, 1) }} / {{ number_format($quiz->total_score, 1) }}</p>
            </div>
        </div>

        <form method="GET" action="{{ route('quizzes.results', [$subject, $quiz]) }}"
            class="premium-card bg-white p-8 shadow-sm border border-slate-100">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-6">
                <div class="xl:col-span-2">
                    <label for="search" class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3 block">{{ __('Student Search') }}</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i data-lucide="search" class="w-5 h-5 text-slate-400 group-focus-within:text-indigo-500 transition-premium"></i>
                        </div>
                        <input type="text" id="search" name="search" value="{{ request('search') }}"
                            placeholder="{{ __('Name, Phone...') }}"
                            class="w-full bg-slate-50 border-none rounded-2xl pl-12 pr-6 py-4 text-base font-medium focus:ring-4 focus:ring-indigo-500/10 transition-premium">
                    </div>
                </div>
                <div>
                    <label for="group_id" class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3 block">{{ __('Group') }}</label>
                    <select id="group_id" name="group_id"
                        class="w-full bg-slate-50 border-none rounded-2xl px-4 py-4 text-base font-medium focus:ring-4 focus:ring-indigo-500/10 transition-premium">
                        <option value="">{{ __('All Groups') }}</option>
                        @foreach ($availableGroups as $group)
                            <option value="{{ $group->id }}" {{ (string) request('group_id') === (string) $group->id ? 'selected' : '' }}>
                                {{ $group->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3 block">{{ __('Quiz Status') }}</label>
                    <select id="status" name="status"
                        class="w-full bg-slate-50 border-none rounded-2xl px-6 py-4 text-base font-medium focus:ring-4 focus:ring-indigo-500/10 transition-premium">
                        <option value="all" {{ request('status', 'all') === 'all' ? 'selected' : '' }}>{{ __('All') }}</option>
                        <option value="entered" {{ request('status') === 'entered' ? 'selected' : '' }}>{{ __('Entered Quiz') }}</option>
                        <option value="missed" {{ request('status') === 'missed' ? 'selected' : '' }}>{{ __('Did Not Enter') }}</option>
                        <option value="submitted" {{ request('status') === 'submitted' ? 'selected' : '' }}>{{ __('Submitted') }}</option>
                        <option value="timed_out" {{ request('status') === 'timed_out' ? 'selected' : '' }}>{{ __('Timed Out') }}</option>
                    </select>
                </div>
                <div>
                    <label for="score_above" class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3 block">{{ __('Min Score') }}</label>
                    <input type="number" id="score_above" name="score_above" min="0" max="100" value="{{ request('score_above') }}"
                        placeholder="e.g. 50"
                        class="w-full bg-slate-50 border-none rounded-2xl px-4 py-4 text-base font-medium focus:ring-4 focus:ring-indigo-500/10 transition-premium">
                </div>
                <div>
                    <label for="score_below" class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3 block">{{ __('Max Score') }}</label>
                    <input type="number" id="score_below" name="score_below" min="0" max="100" value="{{ request('score_below') }}"
                        placeholder="e.g. 90"
                        class="w-full bg-slate-50 border-none rounded-2xl px-4 py-4 text-base font-medium focus:ring-4 focus:ring-indigo-500/10 transition-premium">
                </div>
            </div>
            <div class="mt-8 pt-8 border-t border-slate-50 flex flex-col sm:flex-row items-center justify-between gap-4">
                <p class="text-xs font-bold text-slate-400 tracking-wide">{{ __('Filtering') }} {{ $attempts->total() }} {{ __('recorded results') }}</p>
                <div class="flex items-center gap-4 w-full sm:w-auto">
                    <a href="{{ route('quizzes.results', [$subject, $quiz]) }}"
                        class="flex-1 sm:flex-none text-center px-6 py-4 text-xs font-black uppercase tracking-[0.2em] text-slate-500 hover:text-indigo-600 transition-premium">
                        {{ __('Reset') }}
                    </a>
                    <button type="submit"
                        class="flex-1 sm:flex-none px-10 py-4 bg-slate-900 text-white rounded-2xl text-xs font-black uppercase tracking-[0.2em] hover:bg-indigo-600 transition-premium shadow-xl shadow-slate-200 dark:shadow-none">
                        {{ __('Apply Filters') }}
                    </button>
                </div>
            </div>
        </form>

        {{-- Bulk Issue Certificates for Top Scorers --}}
        <div class="surface-elevated rounded-2xl border border-amber-200/70 bg-amber-50/40 p-5 sm:p-6 dark:border-amber-500/20 dark:bg-amber-500/5">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-base font-black app-title flex items-center gap-2">
                        <i data-lucide="award" class="w-5 h-5 text-amber-500"></i>
                        <span>{{ __('إصدار شهادات للمتفوقين في هذا الكويز') }}</span>
                    </h2>
                    <p class="text-xs app-muted mt-0.5">{{ __('اختر قالب شهادة وحدد الحد الأدنى (نسبة % أو درجة) — سيتم إصدار الشهادات عبر الـ Queue وتظهر فورًا في بروفايل كل طالب.') }}</p>
                </div>
            </div>

            @if(isset($certificateTemplates) && $certificateTemplates->isNotEmpty())
                <form method="POST" action="{{ route('quizzes.issue-certificates', [$subject, $quiz]) }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                    @csrf
                    <div class="lg:col-span-2">
                        <label class="block text-[11px] font-bold app-muted mb-1">{{ __('اختر قالب الشهادة') }}</label>
                        <select name="certificate_template_id" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-900">
                            @foreach($certificateTemplates as $tpl)
                                <option value="{{ $tpl->id }}">{{ $tpl->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold app-muted mb-1">{{ __('المعيار') }}</label>
                        <select name="min_mode" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-900">
                            <option value="percent">{{ __('نسبة مئوية (%)') }}</option>
                            <option value="score">{{ __('درجة خام') }} ({{ number_format($quiz->total_score, 0) }})</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold app-muted mb-1">{{ __('الحد الأدنى') }}</label>
                        <input type="number" name="min_value" step="0.5" min="0" value="90" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-900">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold app-muted mb-1">{{ __('الدرجة على الشهادة') }}</label>
                        <select name="score_format" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-900">
                            <option value="both">{{ __('الدرجة + النسبة') }}</option>
                            <option value="fraction">{{ __('الدرجة فقط') }}</option>
                            <option value="percent">{{ __('النسبة % فقط') }}</option>
                            <option value="none">{{ __('بدون درجة') }}</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2 lg:col-span-5 flex justify-end pt-1">
                        <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-6 py-2.5 text-xs sm:text-sm font-black text-white shadow-md transition hover:bg-emerald-700">
                            <i data-lucide="award" class="w-4 h-4"></i>
                            <span>{{ __('إصدار الشهادات للطلاب المؤهلين') }}</span>
                        </button>
                    </div>
                </form>
            @else
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-white/70 dark:bg-slate-900/40 px-4 py-3 text-xs font-semibold app-muted">
                    <span>{{ __('لم تقم برفع أي قالب شهادة لهذه المادة بعد.') }}</span>
                    <a href="{{ route('certificates.index') }}" class="rounded-lg bg-indigo-600 px-3 py-1.5 font-bold text-white hover:bg-indigo-700">{{ __('إضافة قالب شهادة') }}</a>
                </div>
            @endif
        </div>

        <!-- Results Table -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-3 text-start text-sm font-medium text-gray-700">{{ __('Student Name') }}</th>
                        <th class="px-6 py-3 text-start text-sm font-medium text-gray-700">{{ __('Group') }}</th>
                        <th class="px-6 py-3 text-start text-sm font-medium text-gray-700">{{ __('Status') }}</th>
                        <th class="px-6 py-3 text-start text-sm font-medium text-gray-700">{{ __('Submission Type') }}</th>
                        <th class="px-6 py-3 text-start text-sm font-medium text-gray-700">{{ __('Started At') }}</th>
                        <th class="px-6 py-3 text-start text-sm font-medium text-gray-700">{{ __('Submitted At') }}</th>
                        <th class="px-6 py-3 text-start text-sm font-medium text-gray-700">{{ __('Duration') }}</th>
                        <th class="px-6 py-3 text-end text-sm font-medium text-gray-700">{{ __('Score') }}</th>
                        <th class="px-6 py-3 text-center text-sm font-medium text-gray-700">{{ __('Correct Answers') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($attempts as $attempt)
                        @php
                            $totalQuestions = $quiz->questions()->count();
                            $correctCount = $attempt->getCorrectAnswersCount();
                            $durationSeconds = $attempt->submitted_at ? $attempt->started_at->diffInSeconds($attempt->submitted_at) : null;
                            $durationDisplay = $durationSeconds !== null ? round($durationSeconds / 60, 1) : '-';
                            $groupName = optional($attempt->student->subjects->firstWhere('id', $subject->id))->pivot?->group_id
                                ? optional($availableGroups->firstWhere('id', optional($attempt->student->subjects->firstWhere('id', $subject->id))->pivot?->group_id))->name
                                : __('No Group');
                            $submissionType = match ($attempt->status) {
                                'submitted' => __('Submitted before time ended'),
                                'timed_out' => __('Auto-submitted when time ended'),
                                'absent' => __('Did Not Enter'),
                                default => str_replace('_', ' ', ucfirst($attempt->status)),
                            };
                        @endphp
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4">
                                <div>
                                    <p class="font-medium text-gray-900">{{ $attempt->student->full_name }}</p>
                                    <p class="text-sm text-gray-500">{{ $attempt->student->phone ?? optional($attempt->user)->email ?? '-' }}</p>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $groupName }}
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <span class="rounded-full px-3 py-1 font-medium {{ $attempt->status === 'absent' ? 'bg-red-100 text-red-700' : ($attempt->status === 'timed_out' ? 'bg-orange-100 text-orange-700' : 'bg-green-100 text-green-700') }}">
                                    {{ __($attempt->status === 'absent' ? 'Did Not Enter' : ($attempt->status === 'timed_out' ? 'Timed Out' : 'Submitted')) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $submissionType }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $attempt->started_at->format('d/m/Y H:i') }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $attempt->submitted_at?->format('d/m/Y H:i') ?? '-' }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                @php
                                    $durationSeconds = $attempt->submitted_at ? $attempt->started_at->diffInSeconds($attempt->submitted_at) : null;
                                    $durationDisplay = $durationSeconds !== null ? round($durationSeconds / 60, 1) : '-';
                                @endphp
                                {{ $durationDisplay }} min
                            </td>
                            <td class="px-6 py-4 text-end">
                                <div class="flex items-center justify-end gap-2">
                                    <div class="text-end">
                                        <p class="text-lg font-bold text-gray-900">
                                            {{ number_format($attempt->score, 1) }} / {{ number_format($quiz->total_score, 1) }}
                                        </p>
                                        @php
                                            $percentage = $quiz->total_score > 0 ? min(($attempt->score / $quiz->total_score) * 100, 100) : 0;
                                        @endphp
                                        @if ($percentage >= 80)
                                            <span class="text-xs text-green-700">{{ __('Excellent') }}</span>
                                        @elseif ($percentage >= 60)
                                            <span class="text-xs text-blue-700">{{ __('Good') }}</span>
                                        @elseif ($percentage >= 40)
                                            <span class="text-xs text-yellow-700">{{ __('Fair') }}</span>
                                        @else
                                            <span class="text-xs text-red-700">{{ __('Poor') }}</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <p class="text-sm font-medium text-gray-900">{{ $correctCount }}/{{ $totalQuestions }}</p>
                                    @if($attempt->is_completed)
                                        <a href="{{ route('quizzes.attempts.show', [$subject, $quiz, $attempt]) }}" 
                                           class="p-1 hover:bg-gray-100 rounded text-blue-600 transition" title="View Details">
                                            <i data-lucide="eye" class="w-4 h-4"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-8 text-center text-gray-500">
                                {{ __('No attempts matched the selected filters') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if ($attempts->hasPages())
            <div class="flex justify-center">
                {{ $attempts->links() }}
            </div>
        @endif
    </div>

    <script src="https://cdn.jsdelivr.net/npm/lucide@latest"></script>
    <script>
        lucide.createIcons();
    </script>
@endsection
