@extends('layouts.app')

@section('content')
    <div class="space-y-6 max-w-4xl mx-auto">
        @php
            $isAr = app()->getLocale() === 'ar';
            $scoringResults = $attempt->questionScoringResults()->keyBy('question_id');
            $correctCount = $scoringResults->where('is_correct', true)->count();
            $totalQuestions = $questions->count();
            $studentPivot = $attempt->student?->subjects?->firstWhere('id', $subject->id)?->pivot;
            $displayName = ($studentPivot?->student_name) ?: ($attempt->student?->full_name ?? __('Student'));
            $percentage = $quiz->total_score > 0 ? min(($attempt->score / $quiz->total_score) * 100, 100) : 0;
            $durationSeconds = ($attempt->submitted_at && $attempt->started_at) ? $attempt->started_at->diffInSeconds($attempt->submitted_at) : null;
        @endphp
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-800">{{ __('Quiz Attempt Details') }}</h1>
                <p class="text-gray-500 mt-2">
                    {{ __('Reviewing') }} <span class="font-bold text-gray-700">{{ $displayName }}</span> {{ __('answers for') }} 
                    <span class="font-bold text-indigo-600">{{ $quiz->title }}</span>
                </p>
            </div>
            <a href="{{ route('quizzes.results', [$subject, $quiz]) }}" class="text-indigo-600 hover:text-indigo-700">
                <i data-lucide="{{ $isAr ? 'arrow-right' : 'arrow-left' }}" class="w-5 h-5"></i>
            </a>
        </div>

        <!-- Student & Quiz Summary Card -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="md:col-span-1 bg-white rounded-2xl border border-gray-200 p-6 shadow-sm flex flex-col items-center text-center">
                <div class="w-20 h-20 bg-indigo-50 rounded-full flex items-center justify-center mb-4">
                    <i data-lucide="user" class="w-10 h-10 text-indigo-600"></i>
                </div>
                <h2 class="text-xl font-bold text-gray-900">{{ $displayName }}</h2>
                <p class="text-sm text-gray-500 mt-1" dir="ltr">{{ $attempt->student?->phone ?? '-' }}</p>
                
                <div class="mt-6 w-full pt-6 border-t border-gray-100">
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-sm text-gray-500">{{ __('Status') }}</span>
                        <span class="px-2 py-1 rounded-full text-xs font-bold {{ $attempt->status === 'absent' ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">
                            {{ __($attempt->status === 'absent' ? 'Did Not Enter' : 'Submitted') }}
                        </span>
                    </div>
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-sm text-gray-500">{{ __('Started') }}</span>
                        <span class="text-sm font-medium text-gray-700" dir="ltr">{{ $attempt->started_at?->format('H:i') ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-500">{{ __('Submitted') }}</span>
                        <span class="text-sm font-medium text-gray-700" dir="ltr">{{ $attempt->submitted_at?->format('H:i') ?? '-' }}</span>
                    </div>
                </div>
            </div>

            <div class="md:col-span-2 bg-white rounded-2xl border border-gray-200 p-8 shadow-sm flex flex-col justify-center">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <p class="text-sm font-medium text-gray-500 uppercase tracking-wider">{{ __('Final Score') }}</p>
                        <p class="text-5xl font-black text-gray-900 mt-2" dir="ltr">
                            {{ number_format((float) $attempt->score, 1) }} <span class="text-2xl text-gray-400 font-normal">/ {{ number_format((float) $quiz->total_score, 1) }}</span>
                        </p>
                    </div>
                    <div class="text-right">
                        <div class="inline-flex items-center justify-center w-20 h-20 rounded-full border-4 {{ $percentage >= 50 ? 'border-green-500' : 'border-red-500' }}">
                            <span class="text-xl font-bold">{{ round($percentage) }}%</span>
                        </div>
                    </div>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div class="bg-gray-50 rounded-xl p-4 border border-gray-100">
                        <p class="text-xs text-gray-500 font-bold uppercase">{{ __('Correct Answers') }}</p>
                        <p class="text-2xl font-bold text-green-600 mt-1" dir="ltr">{{ $correctCount }} / {{ $totalQuestions }}</p>
                    </div>
                    <div class="bg-gray-50 rounded-xl p-4 border border-gray-100">
                        <p class="text-xs text-gray-500 font-bold uppercase">{{ __('Time Taken') }}</p>
                        <p class="text-2xl font-bold text-indigo-600 mt-1">
                            {{ $durationSeconds !== null ? round($durationSeconds / 60, 1) : '-' }} {{ __('min') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Answers Section -->
        <h3 class="text-xl font-bold text-gray-800 pt-4">{{ __('Detailed Responses') }}</h3>
        <div class="space-y-6">
            @foreach ($questions as $index => $question)
                @php
                    $questionResponses = $responses->get($question->id) ?? collect();
                    $studentOptionIds = $questionResponses->pluck('quiz_option_id')->all();
                    
                    $correctOptionIds = $question->options->where('is_correct', true)->pluck('id')->all();
                    $questionScore = $scoringResults->get($question->id);
                    $isCorrect = (bool) ($questionScore?->is_correct ?? false);
                    $isPartiallyCorrect = (bool) ($questionScore?->is_partially_correct ?? false);
                    $earnedPoints = $questionScore?->earned_points ?? 0;
                @endphp
                <div class="bg-white rounded-2xl border {{ $questionResponses->isEmpty() ? 'border-gray-200' : ($isCorrect ? 'border-green-200 ring-1 ring-green-100' : ($isPartiallyCorrect ? 'border-amber-200 ring-1 ring-amber-100' : 'border-red-200 ring-1 ring-red-100')) }} overflow-hidden shadow-sm">
                    <div class="p-6 border-b border-gray-50 {{ $questionResponses->isEmpty() ? 'bg-gray-50/50' : ($isCorrect ? 'bg-green-50/30' : ($isPartiallyCorrect ? 'bg-amber-50/30' : 'bg-red-50/30')) }}">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded bg-white border border-gray-200 text-xs font-bold text-gray-500">Q{{ $index + 1 }}</span>
                                    @if($questionResponses->isEmpty())
                                        <span class="px-2 py-0.5 rounded bg-gray-200 text-gray-700 text-[10px] font-black uppercase">{{ __('Skipped') }}</span>
                                    @elseif($isCorrect)
                                        <span class="px-2 py-0.5 rounded bg-green-600 text-white text-[10px] font-black uppercase">{{ __('Correct') }}</span>
                                    @elseif($isPartiallyCorrect)
                                        <span class="px-2 py-0.5 rounded bg-amber-500 text-white text-[10px] font-black uppercase">{{ __('Partial') }}</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded bg-red-600 text-white text-[10px] font-black uppercase">{{ __('Incorrect') }}</span>
                                    @endif
                                </div>
                                <h4 class="text-lg font-semibold text-gray-800 mt-2">{{ $question->question_text }}</h4>
                            </div>
                            <div class="text-right">
                                <p class="text-xs text-gray-500 font-bold uppercase">{{ __('Points') }}</p>
                                <p class="text-lg font-bold {{ $isCorrect ? 'text-green-600' : ($isPartiallyCorrect ? 'text-amber-600' : 'text-gray-400') }}" dir="ltr">
                                    {{ number_format($earnedPoints, 1) }} / {{ number_format((float) $question->points, 1) }}
                                </p>
                            </div>
                        </div>
                        
                        @if($question->image_path)
                            <div class="mt-4">
                                <img src="{{ url('img/' . $question->image_path) }}" alt="Question" class="max-h-64 rounded-xl border border-gray-200">
                            </div>
                        @endif
                    </div>

                    @if ($question->isEssay())
                        @php
                            $essayResp = $questionResponses->first();
                        @endphp
                        <div class="p-6 space-y-4">
                            <!-- Student's Written Response -->
                            <div class="p-4 rounded-xl border border-gray-200 bg-gray-50">
                                <span class="text-xs font-bold uppercase tracking-wider text-gray-500 block mb-1">{{ __("إجابة الطالب:") }}</span>
                                <p class="text-gray-900 whitespace-pre-line text-sm">{{ $essayResp?->text_response ?: __('لم يقم الطالب بكتابة أي إجابة.') }}</p>
                            </div>

                            <!-- Model Answer -->
                            @if ($question->model_answer)
                                <div class="p-4 rounded-xl border border-blue-200 bg-blue-50/50">
                                    <span class="text-xs font-bold uppercase tracking-wider text-blue-600 block mb-1">{{ __("الإجابة النموذجية:") }}</span>
                                    <p class="text-gray-800 whitespace-pre-line text-sm">{{ $question->model_answer }}</p>
                                </div>
                            @endif

                            <!-- AI Assessment / Current Grade -->
                            <div class="p-4 rounded-xl border border-emerald-200 bg-emerald-50/30 space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-700 flex items-center gap-1">
                                        🤖 {{ __("تقييم الذكاء الاصطناعي:") }}
                                    </span>
                                    @if ($essayResp?->is_manually_graded)
                                        <span class="px-2 py-0.5 rounded bg-purple-100 text-purple-700 text-xs font-bold">
                                            {{ __('تم التعديل يدويًا بواسطة المعلم') }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-sm text-gray-700">{{ $essayResp?->ai_feedback ?: __('لا توجد ملاحظات.') }}</p>
                            </div>

                            <!-- Teacher Manual Override Form -->
                            @if ($essayResp)
                                <div class="pt-4 border-t border-gray-100">
                                    <form action="{{ route('quizzes.attempts.responses.override', [$subject, $quiz, $attempt, $essayResp]) }}" method="POST" class="space-y-3 bg-gray-50 p-4 rounded-xl border border-gray-200">
                                        @csrf
                                        <div class="flex items-center justify-between">
                                            <label class="text-sm font-bold text-gray-800 flex items-center gap-1">
                                                <i data-lucide="edit-3" class="w-4 h-4 text-blue-600"></i>
                                                {{ __('تعديل درجة السؤال يدويًا (Manual Override):') }}
                                            </label>
                                            <span class="text-xs text-gray-500">{{ __('الدرجة العظمى: ') }} {{ number_format($question->points, 1) }}</span>
                                        </div>

                                        <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                                            <div class="md:col-span-1">
                                                <label class="block text-xs font-medium text-gray-600 mb-1">{{ __('الدرجة') }}</label>
                                                <input type="number" step="0.25" min="0" max="{{ $question->points }}" name="score" value="{{ old('score', $essayResp->score) }}"
                                                    class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" required>
                                            </div>
                                            <div class="md:col-span-3">
                                                <label class="block text-xs font-medium text-gray-600 mb-1">{{ __('الملاحظات / التغذية الراجعة') }}</label>
                                                <input type="text" name="ai_feedback" maxlength="2000" value="{{ old('ai_feedback', $essayResp->ai_feedback) }}"
                                                    placeholder="{{ __('ملاحظات المعلم على إجابة الطالب...') }}"
                                                    class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                            </div>
                                        </div>

                                        <div class="flex justify-end">
                                            <button type="submit"
                                                    onclick="this.disabled=true; this.form.submit();"
                                                    class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg transition flex items-center gap-1">
                                                <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                                {{ __('حفظ وتحديث درجة الطالب') }}
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="p-6 space-y-3">
                            @foreach ($question->options as $option)
                                @php
                                    $isStudentChoice = in_array($option->id, $studentOptionIds);
                                    $isCorrectOption = $option->is_correct;
                                    
                                    $bgClass = 'bg-gray-50 border-gray-100';
                                    if ($isStudentChoice && $isCorrectOption) $bgClass = 'bg-green-100 border-green-200 ring-1 ring-green-100';
                                    elseif ($isStudentChoice && !$isCorrectOption) $bgClass = 'bg-red-100 border-red-200 ring-1 ring-red-100';
                                    elseif ($isCorrectOption) $bgClass = 'bg-green-50 border-green-100';
                                @endphp
                                <div class="flex items-center gap-4 p-4 rounded-xl border {{ $bgClass }} transition-all">
                                    <div class="flex-shrink-0">
                                        @if ($isStudentChoice && $isCorrectOption)
                                            <div class="w-6 h-6 bg-green-600 rounded-full flex items-center justify-center">
                                                <i data-lucide="check" class="w-4 h-4 text-white"></i>
                                            </div>
                                        @elseif ($isStudentChoice && !$isCorrectOption)
                                            <div class="w-6 h-6 bg-red-600 rounded-full flex items-center justify-center">
                                                <i data-lucide="x" class="w-4 h-4 text-white"></i>
                                            </div>
                                        @elseif ($isCorrectOption)
                                            <div class="w-6 h-6 bg-green-200 rounded-full flex items-center justify-center">
                                                <i data-lucide="check" class="w-4 h-4 text-green-700"></i>
                                            </div>
                                        @else
                                            <div class="w-6 h-6 border-2 border-gray-300 rounded-full"></div>
                                        @endif
                                    </div>
                                    <div class="flex-1">
                                        <p class="text-sm font-medium {{ ($isStudentChoice || $isCorrectOption) ? 'text-gray-900' : 'text-gray-600' }}">
                                            {{ $option->option_text }}
                                        </p>
                                    </div>
                                    @if($isStudentChoice)
                                        <span class="text-[10px] font-bold uppercase tracking-widest text-gray-500">{{ __("Student's Choice") }}</span>
                                    @endif
                                    @if($isCorrectOption && !$isStudentChoice)
                                        <span class="text-[10px] font-bold uppercase tracking-widest text-green-600">{{ __('Correct Answer') }}</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/lucide@latest"></script>
    <script>
        lucide.createIcons();
    </script>
@endsection
