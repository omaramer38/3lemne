@extends('layouts.app')

@section('content')
    <div class="space-y-10">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-800">{{ $subject->name }} - Quizzes</h1>
                <p class="text-gray-500 mt-2">Available quizzes for this subject</p>
            </div>
            <a href="{{ route('subjects.show', $subject) }}" class="text-blue-600 hover:text-blue-700">
                <i data-lucide="arrow-left" class="w-5 h-5"></i>
            </a>
        </div>

        <!-- Quiz Cards -->
        @if ($quizzes->count() > 0)
            <div class="space-y-4">
                @php
                    $upcomingCount = collect($quizzes)->filter(fn($q) => $q['is_upcoming'])->count();
                    $availableCount = collect($quizzes)->filter(fn($q) => $q['can_take'])->count();
                    $completedCount = collect($quizzes)->filter(fn($q) => $q['has_taken'])->count();
                @endphp

                <!-- Summary -->
                <div class="grid grid-cols-3 gap-4">
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 text-center">
                        <p class="text-sm text-gray-600">Available Now</p>
                        <p class="text-2xl font-bold text-blue-600 mt-1">{{ $availableCount }}</p>
                    </div>
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 text-center">
                        <p class="text-sm text-gray-600">Upcoming</p>
                        <p class="text-2xl font-bold text-yellow-600 mt-1">{{ $upcomingCount }}</p>
                    </div>
                    <div class="bg-green-50 border border-green-200 rounded-lg p-4 text-center">
                        <p class="text-sm text-gray-600">Completed</p>
                        <p class="text-2xl font-bold text-green-600 mt-1">{{ $completedCount }}</p>
                    </div>
                </div>

                <!-- Available Quizzes -->
                @php $hasAvailable = false; @endphp
                @foreach ($quizzes as $item)
                    @if ($item['can_take'])
                        @php $hasAvailable = true; @endphp
                        <div class="bg-white rounded-lg border border-green-200 p-6 hover:shadow-md transition">
                            <div class="flex items-start justify-between mb-4">
                                <div>
                                    <h2 class="text-xl font-bold text-gray-900">{{ $item['quiz']->title }}</h2>
                                    @if ($item['quiz']->description)
                                        <p class="text-gray-600 mt-1">{{ $item['quiz']->description }}</p>
                                    @endif
                                </div>
                                <span class="bg-green-100 text-green-800 text-xs font-semibold px-3 py-1 rounded-full">
                                    AVAILABLE
                                </span>
                            </div>

                            <div class="grid grid-cols-4 gap-4 mb-4">
                                <div>
                                    <p class="text-sm text-gray-600">Questions</p>
                                    <p class="font-semibold text-gray-900">{{ $item['quiz']->questions_count }}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Duration</p>
                                    <p class="font-semibold text-gray-900">{{ $item['quiz']->duration_minutes }} min</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Ends At</p>
                                    <p class="font-semibold text-gray-900">{{ $item['timing']->end_time->format('H:i') }}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Time Left</p>
                                    <p class="font-semibold text-gray-900">
                                        {{ $item['timing']->end_time->diffInMinutes(now()) }} min
                                    </p>
                                </div>
                            </div>

                            <form action="{{ route('quizzes.start', [$subject, $item['quiz']]) }}" method="POST">
                                @csrf
                                <button type="submit"
                                    class="w-full px-4 py-2 bg-green-600 text-white rounded-lg font-medium hover:bg-green-700 transition">
                                    Start Quiz
                                </button>
                            </form>
                        </div>
                    @endif
                @endforeach

                @if (!$hasAvailable)
                    <div class="bg-gray-50 border border-gray-200 rounded-lg p-6 text-center">
                        <p class="text-gray-600">No quizzes available right now</p>
                    </div>
                @endif

                <!-- Upcoming Quizzes -->
                @php $hasUpcoming = false; @endphp
                @foreach ($quizzes as $item)
                    @if ($item['is_upcoming'])
                        @php $hasUpcoming = true; @endphp
                        <div class="bg-white rounded-lg border border-yellow-200 p-6">
                            <div class="flex items-start justify-between mb-4">
                                <div>
                                    <h2 class="text-xl font-bold text-gray-900">{{ $item['quiz']->title }}</h2>
                                    @if ($item['quiz']->description)
                                        <p class="text-gray-600 mt-1">{{ $item['quiz']->description }}</p>
                                    @endif
                                </div>
                                <span class="bg-yellow-100 text-yellow-800 text-xs font-semibold px-3 py-1 rounded-full">
                                    UPCOMING
                                </span>
                            </div>

                            <div class="grid grid-cols-4 gap-4 mb-4">
                                <div>
                                    <p class="text-sm text-gray-600">Questions</p>
                                    <p class="font-semibold text-gray-900">{{ $item['quiz']->questions_count }}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Duration</p>
                                    <p class="font-semibold text-gray-900">{{ $item['quiz']->duration_minutes }} min</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Starts At</p>
                                    <p class="font-semibold text-gray-900">{{ $item['timing']->start_time->format('d/m H:i') }}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Starts In</p>
                                    <p class="font-semibold text-gray-900">
                                        {{ $item['timing']->start_time->diffInHours(now()) }}h
                                    </p>
                                </div>
                            </div>

                            <button disabled
                                class="w-full px-4 py-2 bg-gray-300 text-gray-600 rounded-lg font-medium cursor-not-allowed">
                                Coming Soon
                            </button>
                        </div>
                    @endif
                @endforeach

                <!-- Completed Quizzes -->
                @php $hasCompleted = false; @endphp
                @foreach ($quizzes as $item)
                    @if ($item['has_taken'])
                        @php $hasCompleted = true; @endphp
                        <div class="bg-white rounded-lg border border-green-200 p-6 opacity-75">
                            <div class="flex items-start justify-between mb-4">
                                <div>
                                    <h2 class="text-xl font-bold text-gray-900">{{ $item['quiz']->title }}</h2>
                                    @if ($item['quiz']->description)
                                        <p class="text-gray-600 mt-1">{{ $item['quiz']->description }}</p>
                                    @endif
                                </div>
                                <div class="text-right">
                                    <span class="bg-green-100 text-green-800 text-xs font-semibold px-3 py-1 rounded-full block mb-2">
                                        COMPLETED
                                    </span>
                                    <p class="text-2xl font-bold text-green-600">
                                        {{ number_format($item['attempt']->score, 1) }} / {{ number_format($item['quiz']->total_score, 1) }}
                                    </p>
                                </div>
                            </div>

                            <div class="grid grid-cols-4 gap-4 mb-4">
                                <div>
                                    <p class="text-sm text-gray-600">Questions</p>
                                    <p class="font-semibold text-gray-900">{{ $item['quiz']->questions_count }}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Submitted At</p>
                                    <p class="font-semibold text-gray-900">{{ $item['attempt']->submitted_at->format('d/m H:i') }}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Correct Answers</p>
                                    <p class="font-semibold text-gray-900">
                                        {{ $item['attempt']->getCorrectAnswersCount() }}/{{ $item['quiz']->questions_count }}
                                    </p>
                                </div>
                                <div>
                                    <a href="{{ route('quizzes.result', [$subject, $item['quiz'], $item['attempt']]) }}"
                                        class="text-blue-600 hover:text-blue-700 font-medium">
                                        View Result →
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        @else
            <div class="bg-white rounded-lg p-8 border border-dashed border-gray-300 text-center">
                <p class="text-gray-500 text-lg">No quizzes available for this subject yet.</p>
            </div>
        @endif
    </div>

    <script src="https://cdn.jsdelivr.net/npm/lucide@latest"></script>
    <script>
        lucide.createIcons();
    </script>
@endsection
