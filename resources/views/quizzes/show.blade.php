@extends('layouts.app')

@section('content')
    <div class="space-y-6 max-w-4xl mx-auto">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-800">{{ $quiz->title }}</h1>
                <p class="text-gray-500 mt-2">{{ $quiz->description }}</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('quizzes.index', $subject) }}" class="text-blue-600 hover:text-blue-700">
                    <i data-lucide="arrow-left" class="w-5 h-5"></i>
                </a>
            </div>
        </div>

        <!-- Quiz Info Cards -->
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
            <div class="bg-white rounded-lg p-4 border border-gray-200">
                <p class="text-sm text-gray-600">{{ __('Start Time') }}</p>
                <p class="text-lg font-semibold text-gray-800 mt-1">{{ $quiz->start_time->format('d/m H:i') }}</p>
            </div>
            <div class="bg-white rounded-lg p-4 border border-gray-200">
                <p class="text-sm text-gray-600">{{ __('End Time') }}</p>
                <p class="text-lg font-semibold text-gray-800 mt-1">{{ $quiz->end_time->format('d/m H:i') }}</p>
            </div>
            <div class="bg-white rounded-lg p-4 border border-gray-200">
                <p class="text-sm text-gray-600">{{ __('Duration') }}</p>
                <p class="text-lg font-semibold text-gray-800 mt-1">{{ $quiz->duration_minutes }} {{ __('minutes') }}</p>
            </div>
            <div class="bg-white rounded-lg p-4 border border-gray-200">
                <p class="text-sm text-gray-600">{{ __('Questions') }}</p>
                <p class="text-lg font-semibold text-gray-800 mt-1">{{ $quiz->questions()->count() }}</p>
            </div>
            <div class="bg-white rounded-lg p-4 border border-gray-200">
                <p class="text-sm text-gray-600">{{ __('Total Score') }}</p>
                <p class="text-lg font-semibold text-gray-800 mt-1">{{ number_format($quiz->total_score, 1) }}</p>
            </div>
        </div>

        <div class="bg-sky-50 rounded-lg border border-sky-200 p-4 space-y-3">
            <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                <div>
                    <p class="text-sm font-medium text-sky-700">{{ __('Public quiz link') }}</p>
                    <p class="text-sm text-slate-600">{{ __('Send this link to students to enter the quiz from their phones.') }}</p>
                </div>
                <button type="button" onclick="copyPublicLink()"
                    class="px-4 py-2 rounded-lg bg-sky-600 text-white hover:bg-sky-700 transition">
                    {{ __('Copy Link') }}
                </button>
            </div>
            <div class="rounded-lg bg-white border border-sky-100 px-4 py-3 text-sm text-slate-700 break-all" id="publicQuizLink">
                {{ $quiz->public_url }}
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-semibold text-gray-800">{{ __('Group Schedule') }}</h2>
                <span class="text-sm text-gray-500">{{ $quiz->groups->count() ? $quiz->groups->count() . ' ' . __('groups') : __('All groups use main schedule') }}</span>
            </div>

            @if ($quiz->groups->isNotEmpty())
                <div class="space-y-3">
                    @foreach ($quiz->groups as $group)
                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                            <p class="font-medium text-gray-800">{{ $group->name }}</p>
                            <p class="mt-1 text-sm text-gray-600">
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
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 space-y-6">
            <h2 class="text-xl font-semibold text-gray-800">{{ __('Questions Preview') }}</h2>

            @forelse ($quiz->questions as $index => $question)
                <div class="border-b pb-6 last:border-b-0">
                    <div class="flex items-center justify-between mb-3">
                        <p class="font-medium text-gray-800">
                            {{ __('Question') }} {{ $index + 1 }}: {{ $question->question_text }}
                        </p>
                        <span class="text-xs font-semibold text-slate-500 bg-slate-100 px-2 py-1 rounded">
                            {{ __('Points:') }} {{ number_format($question->points, 1) }}
                        </span>
                    </div>
                    @if ($question->image_path)
                        <div class="mb-4">
                            <img src="{{ url('img/' . $question->image_path) }}" alt="{{ __('Question image') }}"
                                class="max-h-72 rounded-lg border border-gray-200 object-contain">
                        </div>
                    @endif
                    <div class="space-y-2">
                        @foreach ($question->options as $option)
                            <div
                                class="flex items-center gap-3 p-3 rounded-lg {{ $option->is_correct ? 'bg-green-50 border border-green-200' : 'bg-gray-50' }}">
                                @if ($option->is_correct)
                                    <i data-lucide="check-circle" class="w-5 h-5 text-green-600"></i>
                                @else
                                    <i data-lucide="circle" class="w-5 h-5 text-gray-400"></i>
                                @endif
                                <span class="text-gray-700">{{ $option->option_text }}</span>
                                @if ($option->is_correct)
                                    <span class="ms-auto text-xs font-semibold text-green-700 bg-green-100 px-2 py-1 rounded">
                                        {{ __('Correct Answer') }}
                                    </span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <p class="text-gray-500">{{ __('No questions added yet.') }}</p>
            @endforelse
        </div>

        <!-- Attempts Summary -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 space-y-4">
            <h2 class="text-xl font-semibold text-gray-800">{{ __('Student Attempts') }}</h2>

            @if ($quiz->attempts()->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-start font-medium text-gray-700">{{ __('Student') }}</th>
                                <th class="px-4 py-3 text-start font-medium text-gray-700">{{ __('Attempted') }}</th>
                                <th class="px-4 py-3 text-start font-medium text-gray-700">{{ __('Score') }}</th>
                                <th class="px-4 py-3 text-start font-medium text-gray-700">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse ($quiz->attempts()->with('student.user')->get() as $attempt)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3">{{ $attempt->student->full_name }}</td>
                                    <td class="px-4 py-3">{{ $attempt->started_at->format('d/m/Y H:i') }}</td>
                                    <td class="px-4 py-3">
                                        @if ($attempt->is_completed && $attempt->score !== null)
                                            <span class="font-semibold">{{ number_format($attempt->score, 1) }} / {{ number_format($quiz->total_score, 1) }}</span>
                                        @else
                                            <span class="text-gray-500">-</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        @if ($attempt->is_completed)
                                            <span class="text-xs font-semibold px-2 py-1 rounded bg-green-100 text-green-800">
                                                {{ __('Completed') }}
                                            </span>
                                        @else
                                            <span class="text-xs font-semibold px-2 py-1 rounded bg-yellow-100 text-yellow-800">
                                                {{ __('In Progress') }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-gray-500">
                                        {{ __('No attempts yet') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-gray-500 text-center py-8">{{ __('No student attempts yet') }}</p>
            @endif
        </div>

        <!-- Edit Button -->
        @if (!$quiz->attempts()->exists())
            <div class="flex gap-2">
                <a href="{{ route('quizzes.edit', [$subject, $quiz]) }}"
                    class="flex-1 px-4 py-2 bg-amber-600 text-white rounded-lg font-medium hover:bg-amber-700 transition text-center">
                    {{ __('Edit Quiz') }}
                </a>
            </div>
        @endif
    </div>

    <script src="https://cdn.jsdelivr.net/npm/lucide@latest"></script>
    <script>
        function copyPublicLink() {
            const text = document.getElementById('publicQuizLink').textContent.trim();
            navigator.clipboard.writeText(text).then(() => alert('{{ __('Quiz link copied') }}'));
        }

        lucide.createIcons();
    </script>
@endsection
