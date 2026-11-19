@extends('layouts.app')

@section('content')
    <div class="space-y-6 max-w-5xl mx-auto">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-800">{{ $quiz->title }} - {{ __('Analysis') }}</h1>
                <p class="text-gray-500 mt-2">{{ __('Question performance and choice distribution') }}</p>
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

        <!-- Filter -->
        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
            <form method="GET" action="{{ route('quizzes.analysis', [$subject, $quiz]) }}" class="flex items-end gap-4">
                <div class="flex-1">
                    <label for="group_id" class="mb-2 block text-sm font-medium text-gray-700">{{ __('Filter by Group') }}</label>
                    <select id="group_id" name="group_id"
                        class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                        <option value="">{{ __('All Groups') }}</option>
                        @foreach ($availableGroups as $group)
                            <option value="{{ $group->id }}" {{ (string) request('group_id') === (string) $group->id ? 'selected' : '' }}>
                                {{ $group->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-blue-600 px-6 py-2.5 font-medium text-white hover:bg-blue-700">
                    {{ __('Apply') }}
                </button>
                <a href="{{ route('quizzes.analysis', [$subject, $quiz]) }}" class="rounded-lg bg-gray-100 px-6 py-2.5 font-medium text-gray-700 hover:bg-gray-200">
                    {{ __('Reset') }}
                </a>
            </form>
        </div>

        <!-- Summary -->
        <div class="bg-blue-50 border border-blue-100 rounded-xl p-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="bg-blue-100 p-2 rounded-lg">
                    <i data-lucide="users" class="w-5 h-5 text-blue-600"></i>
                </div>
                <div>
                    <p class="text-sm text-blue-600 font-medium">{{ __('Total Participants') }}</p>
                    <p class="text-xl font-bold text-blue-900">{{ $totalParticipants }} {{ __('Students') }}</p>
                </div>
            </div>
            <div class="text-end">
                <p class="text-sm text-blue-600 font-medium">{{ __('Total Questions') }}</p>
                <p class="text-xl font-bold text-blue-900">{{ $questionsData->count() }}</p>
            </div>
        </div>

        <!-- Questions Analysis -->
        <div class="space-y-6">
            @foreach ($questionsData as $index => $data)
                <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden shadow-sm">
                    <div class="p-6 border-b border-gray-100 bg-gray-50/50">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex-1">
                                <span class="text-xs font-bold text-blue-600 uppercase tracking-wider">{{ __('Question #') }}{{ $index + 1 }}</span>
                                <h3 class="text-lg font-semibold text-gray-800 mt-1">{{ $data->text }}</h3>
                            </div>
                            <div class="flex gap-4 text-center">
                                <div class="px-3 py-1 bg-green-50 text-green-700 rounded-lg border border-green-100">
                                    <p class="text-[10px] uppercase font-bold">{{ __('Correct') }}</p>
                                    <p class="text-lg font-bold">{{ $data->correct_count }}</p>
                                </div>
                                <div class="px-3 py-1 bg-red-50 text-red-700 rounded-lg border border-red-100">
                                    <p class="text-[10px] uppercase font-bold">{{ __('Incorrect') }}</p>
                                    <p class="text-lg font-bold">{{ $data->incorrect_count }}</p>
                                </div>
                            </div>
                        </div>
                        
                        @if($data->image_path)
                            <div class="mt-4">
                                <img src="{{ url('img/' . $data->image_path) }}" alt="Question image" class="max-h-64 rounded-xl border border-gray-200">
                            </div>
                        @endif
                    </div>

                    <div class="p-6">
                        <h4 class="text-sm font-bold text-gray-700 mb-4 uppercase tracking-wider">{{ __('Choice Distribution') }}</h4>
                        <div class="space-y-4">
                            @foreach ($data->options_stats as $option)
                                @php
                                    $percentage = $data->total_responses > 0 ? ($option->count / $data->total_responses) * 100 : 0;
                                    $isCorrect = $option->is_correct;
                                @endphp
                                <div class="relative">
                                    <div class="flex items-center justify-between mb-1 relative z-10 px-1">
                                        <div class="flex items-center gap-2">
                                            @if($isCorrect)
                                                <i data-lucide="check-circle" class="w-4 h-4 text-green-600"></i>
                                            @endif
                                            <span class="text-sm font-medium {{ $isCorrect ? 'text-green-700' : 'text-gray-700' }}">
                                                {{ $option->text }}
                                            </span>
                                        </div>
                                        <span class="text-sm font-bold text-gray-600">{{ $option->count }} {{ __('students') }} ({{ round($percentage) }}%)</span>
                                    </div>
                                    <div class="h-8 w-full bg-gray-100 rounded-lg overflow-hidden border border-gray-200">
                                        <div class="h-full {{ $isCorrect ? 'bg-green-100' : 'bg-blue-50' }} transition-all duration-500" 
                                             style="width: {{ $percentage }}%">
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        
                        @php
                            $successRate = $data->total_responses > 0 ? min(($data->correct_count / $data->total_responses) * 100, 100) : 0;
                        @endphp
                        <div class="mt-6 pt-6 border-t border-gray-100 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="text-sm text-gray-500">{{ __('Success Rate:') }}</span>
                                <span class="px-2 py-0.5 rounded text-sm font-bold {{ $successRate >= 70 ? 'bg-green-100 text-green-700' : ($successRate >= 40 ? 'bg-yellow-100 text-yellow-700' : 'bg-red-100 text-red-700') }}">
                                    {{ round($successRate, 1) }}%
                                </span>
                            </div>
                            <p class="text-xs text-gray-400">{{ __('Total responses:') }} {{ $data->total_responses }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/lucide@latest"></script>
    <script>
        lucide.createIcons();
    </script>
@endsection
