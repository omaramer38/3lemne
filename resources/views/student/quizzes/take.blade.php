@extends('layouts.app')

@section('content')
    <div class="space-y-6 max-w-4xl mx-auto">
        <!-- Header with Timer -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 sticky top-0 z-10">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">{{ $quiz->title }}</h1>
                    <p class="text-gray-600 mt-1">Questions: {{ $questions->count() }}</p>
                </div>
                <div class="text-right">
                    <p class="text-sm text-gray-600">Time Remaining</p>
                    <p id="timer" class="text-3xl font-bold text-red-600 font-mono">
                        {{ $quiz->duration_minutes }}:00
                    </p>
                </div>
            </div>
        </div>

        <!-- Quiz Form -->
        <form action="{{ route('quizzes.submit', [$subject, $quiz, $attempt]) }}" method="POST" id="quizForm" class="space-y-6">
            @csrf

            @forelse ($questions as $index => $question)
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 space-y-4">
                    <!-- Question Number and Text -->
                    <div class="border-b pb-4">
                        <p class="text-lg font-semibold text-gray-900">Question {{ $index + 1 }} of {{ $questions->count() }}</p>
                        <p class="text-base text-gray-700 mt-3">{{ $question->question_text }}</p>
                    </div>

                    @if ($question->image_path)
                        <div class="overflow-hidden rounded-lg border border-gray-200 bg-gray-50 p-3">
                            <img src="{{ url('img/' . $question->image_path) }}" alt="Question image"
                                class="max-h-80 w-full object-contain">
                        </div>
                    @endif

                    @if ($question->isEssay())
                        <!-- Essay Response -->
                        <div class="mt-4">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">{{ __('Your Essay Answer') }} ({{ $question->points }} {{ __('points') }}):</label>
                            <textarea name="text_responses[{{ $question->id }}]" rows="5"
                                placeholder="{{ __('Write your detailed answer here...') }}"
                                class="w-full rounded-lg border border-gray-300 p-4 text-gray-900 placeholder-gray-400 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"></textarea>
                        </div>
                    @else
                        <!-- Options -->
                        <div class="space-y-3">
                            @foreach ($question->options as $optionIndex => $option)
                                @php
                                    $isSelected = isset($responses[$question->id]) && $responses[$question->id] == $option->id;
                                @endphp
                                <label class="flex items-center p-4 border border-gray-300 rounded-lg cursor-pointer hover:bg-blue-50 transition {{ $isSelected ? 'bg-blue-50 border-blue-500 shadow-sm' : '' }}">
                                    <input type="radio" name="responses[{{ $question->id }}]" value="{{ $option->id }}"
                                        {{ $isSelected ? 'checked' : '' }}
                                        class="premium-radio-blue" />
                                    <span class="ml-4 text-gray-700 text-lg font-medium">{{ $option->option_text }}</span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-6 text-center">
                    <p class="text-yellow-800">No questions in this quiz</p>
                </div>
            @endforelse

            <!-- Submit Button -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 flex gap-4">
                <button type="submit" onclick="return confirm('Are you sure you want to submit your answers?')"
                    class="flex-1 px-6 py-3 bg-green-600 text-white rounded-lg font-semibold hover:bg-green-700 transition">
                    Submit Quiz
                </button>
                <button type="button" onclick="if(confirm('Are you sure you want to save as draft? You can continue later.')) { /* Auto-save draft */ }"
                    class="flex-1 px-6 py-3 border border-gray-300 text-gray-700 rounded-lg font-semibold hover:bg-gray-50 transition">
                    Save & Continue
                </button>
            </div>
        </form>

        <!-- Warning -->
        <div class="bg-red-50 border border-red-200 rounded-lg p-4 text-sm text-red-700">
            <p><strong>Important:</strong> You can only take this quiz once. Please review your answers before submitting!</p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/lucide@latest"></script>
    <script>
        // Timer
        let timeRemaining = {{ $secondsRemaining }};
        const timerElement = document.getElementById('timer');

        function updateTimer() {
            let minutes = Math.floor(timeRemaining / 60);
            let seconds = timeRemaining % 60;

            minutes = minutes < 10 ? '0' + minutes : minutes;
            seconds = seconds < 10 ? '0' + seconds : seconds;

            timerElement.textContent = minutes + ':' + seconds;

            // Change color when time is running out
            if (timeRemaining < 300) { // 5 minutes
                timerElement.classList.add('text-red-600');
            }
            if (timeRemaining < 60) { // 1 minute
                timerElement.classList.remove('text-red-600');
                timerElement.classList.add('animate-pulse');
            }

            if (timeRemaining > 0) {
                timeRemaining--;
                setTimeout(updateTimer, 1000);
            } else {
                alert('Time is up! Your answers will be submitted.');
                document.getElementById('quizForm').submit();
            }
        }

        updateTimer();

        // Auto-save draft every 30 seconds
        setInterval(() => {
            const formData = new FormData(document.getElementById('quizForm'));
            // Save to localStorage as backup
            localStorage.setItem('quiz_{{ $attempt->id }}_draft', JSON.stringify(Object.fromEntries(formData)));
        }, 30000);

        // Warn before leaving
        window.addEventListener('beforeunload', (e) => {
            e.preventDefault();
            e.returnValue = '';
            return '';
        });

        lucide.createIcons();
    </script>
@endsection
