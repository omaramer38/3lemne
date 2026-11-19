@extends('layouts.app')

@section('content')
    <div class="space-y-6 max-w-4xl mx-auto">
        <!-- Header with Score -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8">
            <div class="text-center">
                <p class="text-gray-600 text-lg mb-2">Your Score</p>
                <p class="text-6xl font-bold text-gray-900 mb-2">
                    {{ number_format($attempt->score, 1) }} / {{ number_format($quiz->total_score, 1) }}
                </p>
                @php
                    $percentage = $quiz->total_score > 0 ? min(($attempt->score / $quiz->total_score) * 100, 100) : 0;
                @endphp
                @if ($percentage >= 80)
                    <p class="text-xl font-semibold text-green-600">Excellent Work! 🎉</p>
                @elseif ($percentage >= 60)
                    <p class="text-xl font-semibold text-blue-600">Good Job! 👍</p>
                @elseif ($percentage >= 40)
                    <p class="text-xl font-semibold text-yellow-600">Fair Attempt 📚</p>
                @else
                    <p class="text-xl font-semibold text-red-600">Keep Practicing 📖</p>
                @endif

                <div class="grid grid-cols-3 gap-4 mt-8">
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-sm text-gray-600">Correct Answers</p>
                        <p class="text-2xl font-bold text-green-600 mt-1">
                            {{ $attempt->getCorrectAnswersCount() }}/{{ $quiz->questions()->count() }}
                        </p>
                    </div>
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-sm text-gray-600">Submitted At</p>
                        <p class="text-sm font-semibold text-gray-900 mt-1">
                            {{ $attempt->submitted_at->format('d/m/Y H:i') }}</p>
                    </div>
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-sm text-gray-600">Duration</p>
                        <p class="text-2xl font-bold text-gray-900 mt-1">
                            @php
                                $durationSeconds = $attempt->started_at->diffInSeconds($attempt->submitted_at);
                            @endphp
                            {{ round($durationSeconds / 60, 1) }} min
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Questions Review -->
        <div class="space-y-4">
            <h2 class="text-2xl font-bold text-gray-900">Answer Review</h2>

            @php
                $scoringResults = $attempt->questionScoringResults()->keyBy('question_id');
            @endphp

            @forelse ($quiz->questions as $index => $question)
                @php
                    $questionResponses = $attempt->responses->where('quiz_question_id', $question->id);
                    $selectedOptionIds = $questionResponses->pluck('quiz_option_id')->all();
                    $questionScore = $scoringResults->get($question->id);
                    $isQuestionCorrect = (bool) ($questionScore?->is_correct ?? false);
                @endphp
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 space-y-4">
                    <!-- Question -->
                    <div class="flex items-start gap-4">
                        <div class="flex-1">
                            <p class="font-semibold text-gray-900 text-lg">
                                Q{{ $index + 1 }}: {{ $question->question_text }}
                            </p>
                        </div>
                        <div class="text-right">
                            <p class="text-xs text-gray-400 mb-1">{{ number_format($question->points, 1) }} pts</p>
                            @if ($isQuestionCorrect)
                                <div class="flex items-center gap-2 text-green-600">
                                    <i data-lucide="check-circle" class="w-6 h-6"></i>
                                    <p class="font-semibold">Correct</p>
                                </div>
                            @elseif (empty($selectedOptionIds))
                                <div class="flex items-center gap-2 text-gray-400">
                                    <i data-lucide="minus-circle" class="w-6 h-6"></i>
                                    <p class="font-semibold">Skipped</p>
                                </div>
                            @else
                                <div class="flex items-center gap-2 text-red-600">
                                    <i data-lucide="x-circle" class="w-6 h-6"></i>
                                    <p class="font-semibold">Incorrect</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Options -->
                    <div class="space-y-2 pl-0">
                        @foreach ($question->options as $optionIndex => $option)
                            @php
                                $studentSelected = in_array($option->id, $selectedOptionIds);
                                $isCorrectOption = $option->is_correct;
                            @endphp

                            @if ($isCorrectOption && !$studentSelected)
                                <!-- Correct option (not selected by student) -->
                                <div class="flex items-start gap-3 p-4 bg-green-50 border border-green-200 rounded-lg">
                                    <i data-lucide="check-circle" class="w-5 h-5 text-green-600 flex-shrink-0 mt-0.5"></i>
                                    <div class="flex-1">
                                        <p class="text-gray-700">{{ $option->option_text }}</p>
                                        <p class="text-xs text-green-700 font-semibold mt-1">✓ Correct Answer</p>
                                    </div>
                                </div>
                            @elseif ($studentSelected && $isCorrectOption)
                                <!-- Student's correct answer -->
                                <div
                                    class="flex items-start gap-3 p-4 bg-green-50 border border-green-300 rounded-lg ring-2 ring-green-300">
                                    <i data-lucide="check-circle" class="w-5 h-5 text-green-600 flex-shrink-0 mt-0.5"></i>
                                    <div class="flex-1">
                                        <p class="text-gray-700 font-medium">{{ $option->option_text }}</p>
                                        <p class="text-xs text-green-700 font-semibold mt-1">✓ Your Answer (Correct)</p>
                                    </div>
                                </div>
                            @elseif ($studentSelected && !$isCorrectOption)
                                <!-- Student's wrong answer -->
                                <div class="flex items-start gap-3 p-4 bg-red-50 border border-red-300 rounded-lg ring-2 ring-red-300">
                                    <i data-lucide="x-circle" class="w-5 h-5 text-red-600 flex-shrink-0 mt-0.5"></i>
                                    <div class="flex-1">
                                        <p class="text-gray-700 font-medium">{{ $option->option_text }}</p>
                                        <p class="text-xs text-red-700 font-semibold mt-1">✗ Your Answer (Incorrect)</p>
                                    </div>
                                </div>
                            @else
                                <!-- Other options -->
                                <div class="flex items-start gap-3 p-4 bg-gray-50 border border-gray-200 rounded-lg">
                                    <i data-lucide="circle" class="w-5 h-5 text-gray-400 flex-shrink-0 mt-0.5"></i>
                                    <p class="text-gray-600">{{ $option->option_text }}</p>
                                </div>
                            @endif
                        @endforeach

                        @if (empty($selectedOptionIds))
                            <div class="p-4 bg-yellow-50 border border-yellow-200 rounded-lg text-yellow-800">
                                <p class="text-sm font-semibold">ⓘ You didn't answer this question</p>
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="bg-gray-50 border border-gray-200 rounded-lg p-8 text-center">
                    <p class="text-gray-600">No questions to review</p>
                </div>
            @endforelse
        </div>

        <!-- Back Button -->
        <div class="flex gap-4">
            <a href="{{ route('student.quizzes.list', $subject) }}"
                class="flex-1 px-6 py-3 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition text-center">
                Back to Quizzes
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/lucide@latest"></script>
    <script>
        lucide.createIcons();
    </script>
@endsection