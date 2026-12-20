@extends('layouts.app')

@section('content')
    <div class="space-y-10 pb-40">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold text-gray-800">{{ $subject->name }} - {{ __('Quizzes') }}</h1>
                <p class="text-gray-500 mt-2">{{ __('Manage quizzes for this subject') }}</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('question-bank.index', $subject) }}" class="flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl
                                bg-indigo-600 text-white font-medium hover:bg-indigo-700 transition shadow-sm w-full sm:w-auto">
                    <i data-lucide="library" class="w-5 h-5"></i>
                    {{ __('Question Bank') }}
                </a>
                <a href="{{ route('quizzes.create', $subject) }}" class="flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl
                                bg-blue-600 text-white font-medium hover:bg-blue-700 transition shadow-sm w-full sm:w-auto">
                    <i data-lucide="plus" class="w-5 h-5"></i>
                    {{ __('Create Quiz') }}
                </a>
            </div>
        </div>

        <!-- Back to Subject -->
        <a href="{{ route('subjects.show', $subject) }}" class="text-blue-600 hover:text-blue-700">
            <i data-lucide="arrow-left" class="w-4 h-4 inline"></i> {{ __('Back to Subject') }}
        </a>

        <!-- Quizzes Table -->
        @if ($quizzes->count() > 0)
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-6 py-3 text-start text-sm font-medium text-gray-700">{{ __('Title') }}</th>
                            <th class="px-6 py-3 text-start text-sm font-medium text-gray-700">{{ __('Public Link') }}</th>
                            <th class="px-6 py-3 text-start text-sm font-medium text-gray-700">{{ __('Groups') }}</th>
                            <th class="px-6 py-3 text-start text-sm font-medium text-gray-700">{{ __('Start Time') }}</th>
                            <th class="px-6 py-3 text-start text-sm font-medium text-gray-700">{{ __('End Time') }}</th>
                            <th class="px-6 py-3 text-start text-sm font-medium text-gray-700">{{ __('Questions') }}</th>
                            <th class="px-6 py-3 text-start text-sm font-medium text-gray-700">{{ __('Total Score') }}</th>
                            <th class="px-6 py-3 text-start text-sm font-medium text-gray-700">{{ __('Attempts') }}</th>
                            <th class="px-6 py-3 text-end text-sm font-medium text-gray-700">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach ($quizzes as $quiz)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4">
                                    <p class="font-medium text-gray-900">{{ $quiz->title }}</p>
                                    <p class="text-sm text-gray-500">{{ Str::limit($quiz->description, 50) ?? __('No description') }}
                                    </p>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ $quiz->public_url }}" target="_blank" class="text-sky-600 hover:text-sky-700">
                                            {{ __('Open') }}
                                        </a>
                                        <button type="button" onclick="copyQuizLink('{{ $quiz->public_url }}')"
                                            class="text-xs px-2 py-1 rounded bg-sky-100 text-sky-700 hover:bg-sky-200">
                                            {{ __('Copy') }}
                                        </button>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    @if ($quiz->groups->isNotEmpty())
                                        {{ $quiz->groups->pluck('name')->join(', ') }}
                                    @else
                                        {{ __('All groups') }}
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    {{ $quiz->start_time->format('d/m/Y H:i') }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    {{ $quiz->end_time->format('d/m/Y H:i') }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    {{ $quiz->questions_count }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    {{ number_format($quiz->total_score, 1) }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    {{ $quiz->completed_attempts_count }}
                                </td>
                                <td class="px-6 py-4 text-end">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('quizzes.show', [$subject, $quiz]) }}"
                                            class="text-blue-600 hover:text-blue-700 text-sm" title="{{ __('View') }}">
                                            <i data-lucide="eye" class="w-4 h-4"></i>
                                        </a>
                                        @if ($quiz->attempts_count === 0)
                                            <a href="{{ route('quizzes.edit', [$subject, $quiz]) }}"
                                                class="text-amber-600 hover:text-amber-700 text-sm" title="{{ __('Edit') }}">
                                                <i data-lucide="edit" class="w-4 h-4"></i>
                                            </a>
                                        @endif
                                        <a href="{{ route('quizzes.results', [$subject, $quiz]) }}"
                                            class="text-green-600 hover:text-green-700 text-sm" title="{{ __('Student Results') }}">
                                            <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
                                        </a>
                                        <a href="{{ route('quizzes.analysis', [$subject, $quiz]) }}"
                                            class="text-indigo-600 hover:text-indigo-700 text-sm" title="{{ __('Question Analysis') }}">
                                            <i data-lucide="pie-chart" class="w-4 h-4"></i>
                                        </a>
                                        <form action="{{ route('quizzes.destroy', [$subject, $quiz]) }}" method="POST"
                                            class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" onclick="return confirm('{{ __('Are you sure?') }}')"
                                                class="text-red-600 hover:text-red-700 text-sm" title="{{ __('Delete') }}">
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
            <div class="bg-white rounded-lg p-8 border border-dashed border-gray-300 text-center">
                <p class="text-gray-500 text-lg">{{ __('No quizzes yet. Create your first quiz!') }}</p>
                <a href="{{ route('quizzes.create', $subject) }}"
                    class="mt-4 inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    {{ __('Create Quiz') }}
                </a>
            </div>
        @endif
    </div>
    
    <!-- Additional Mobile Spacer -->
    <div class="h-40 md:hidden"></div>

    <script src="https://cdn.jsdelivr.net/npm/lucide@latest"></script>
    <script>
        function copyQuizLink(link) {
            navigator.clipboard.writeText(link).then(() => alert('{{ __('Quiz link copied') }}'));
        }

        lucide.createIcons();
    </script>
@endsection
