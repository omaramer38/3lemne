@extends('layouts.admin')

@section('content')
<div class="space-y-8 animate-in fade-in duration-500">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6">
        <div class="flex items-center gap-4">
            <a href="{{ route('admin.platform.quizzes.show', $quiz) }}" class="p-3 bg-white border border-slate-100 rounded-2xl text-slate-400 hover:text-blue-600 transition shadow-sm">
                <i data-lucide="arrow-right" class="w-5 h-5"></i>
            </a>
            <div>
                <h1 class="text-3xl font-black text-slate-800 tracking-tight">{{ __('Student Answer Details') }}</h1>
                <p class="text-slate-500 font-medium">{{ __('Student:') }} <span class="text-blue-600">{{ $attempt->student->full_name }}</span> | {{ __('Quiz:') }} {{ $quiz->title }}</p>
            </div>
        </div>
    </div>

    <!-- Summary Stats -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <div class="bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm text-center">
            <p class="text-slate-400 text-[10px] font-black uppercase mb-2">{{ __('Final Score') }}</p>
            <div class="flex items-center justify-center gap-2">
                <span class="text-4xl font-black {{ $attempt->score >= ($questions->count() / 2) ? 'text-emerald-600' : 'text-rose-600' }}">
                    {{ $attempt->score }}
                </span>
                <span class="text-xl text-slate-300 font-bold">/ {{ $questions->count() }}</span>
            </div>
        </div>
        <div class="bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm text-center">
            <p class="text-slate-400 text-[10px] font-black uppercase mb-2">{{ __('Percentage') }}</p>
            <p class="text-3xl font-black text-slate-800">
                {{ round(($attempt->score / max(1, $questions->count())) * 100, 1) }}%
            </p>
        </div>
        <div class="bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm text-center">
            <p class="text-slate-400 text-[10px] font-black uppercase mb-2">{{ __('Correct Answers') }}</p>
            <p class="text-3xl font-black text-emerald-500">{{ $attempt->score }}</p>
        </div>
        <div class="bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm text-center">
            <p class="text-slate-400 text-[10px] font-black uppercase mb-2">{{ __('Solving Time') }}</p>
            <p class="text-2xl font-black text-blue-500">
                {{ $attempt->submitted_at ? $attempt->started_at->diffInMinutes($attempt->submitted_at) . ' ' . __('Minute') : '-' }}
            </p>
        </div>
    </div>

    <!-- Questions List -->
    <div class="space-y-6">
        @foreach($questions as $index => $question)
            @php
                $studentResponse = $responses->get($question->id);
                $isCorrect = $studentResponse && $studentResponse->option->is_correct;
                $skipped = !$studentResponse;
            @endphp
            <div class="bg-white rounded-[2.5rem] border {{ $skipped ? 'border-amber-100 bg-amber-50/10' : ($isCorrect ? 'border-emerald-100 bg-emerald-50/10' : 'border-rose-100 bg-rose-50/10') }} shadow-sm overflow-hidden">
                <div class="p-8">
                    <div class="flex flex-col lg:flex-row gap-8">
                        <!-- Question Info -->
                        <div class="flex-1 space-y-6">
                            <div class="flex items-start gap-4">
                                <span class="flex-shrink-0 w-10 h-10 {{ $skipped ? 'bg-amber-500' : ($isCorrect ? 'bg-emerald-500' : 'bg-rose-500') }} text-white rounded-xl flex items-center justify-center font-black text-lg shadow-lg">
                                    {{ $index + 1 }}
                                </span>
                                <div class="space-y-4">
                                    <div class="flex items-center gap-3">
                                        <h3 class="text-xl font-bold text-slate-800 leading-relaxed">
                                            {{ $question->question_text }}
                                        </h3>
                                        <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase {{ $skipped ? 'bg-amber-100 text-amber-700' : ($isCorrect ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700') }}">
                                            {{ $skipped ? __('Skipped') : ($isCorrect ? __('Correct Answer') : __('Incorrect Answer')) }}
                                        </span>
                                    </div>
                                    @if($question->image_path)
                                        <div class="rounded-2xl overflow-hidden border border-slate-100 max-w-md shadow-sm">
                                            <img src="{{ url('img/' . $question->image_path) }}" alt="Question Image" class="w-full h-auto">
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Options -->
                            <div class="grid gap-3">
                                @foreach($question->options as $option)
                                    @php
                                        $isStudentChoice = $studentResponse && $studentResponse->quiz_option_id === $option->id;
                                        $isCorrectOption = $option->is_correct;
                                        
                                        $optionClass = 'bg-slate-50 border-slate-100 text-slate-600';
                                        if ($isStudentChoice) {
                                            $optionClass = $isCorrectOption ? 'bg-emerald-100 border-emerald-200 text-emerald-800 ring-2 ring-emerald-500/20' : 'bg-rose-100 border-rose-200 text-rose-800 ring-2 ring-rose-500/20';
                                        } elseif ($isCorrectOption) {
                                            $optionClass = 'bg-emerald-50 border-emerald-100 text-emerald-700 border-dashed';
                                        }
                                    @endphp
                                    <div class="flex items-center justify-between p-4 rounded-2xl border {{ $optionClass }} transition-all">
                                        <div class="flex items-center gap-3">
                                            @if($isStudentChoice)
                                                <div class="w-6 h-6 rounded-full {{ $isCorrectOption ? 'bg-emerald-500' : 'bg-rose-500' }} text-white flex items-center justify-center shadow-sm">
                                                    <i data-lucide="{{ $isCorrectOption ? 'check' : 'x' }}" class="w-4 h-4"></i>
                                                </div>
                                            @elseif($isCorrectOption)
                                                <div class="w-6 h-6 rounded-full bg-emerald-100 text-emerald-500 flex items-center justify-center">
                                                    <i data-lucide="check" class="w-4 h-4"></i>
                                                </div>
                                            @else
                                                <div class="w-6 h-6 rounded-full bg-slate-200 text-slate-400 flex items-center justify-center text-[10px] font-black">
                                                    {{ chr(64 + $loop->iteration) }}
                                                </div>
                                            @endif
                                            <span class="font-bold">{{ $option->option_text }}</span>
                                        </div>
                                        
                                        @if($isStudentChoice)
                                            <span class="text-[10px] font-black uppercase tracking-tighter opacity-70">{{ __('Student Choice') }}</span>
                                        @elseif($isCorrectOption)
                                            <span class="text-[10px] font-black uppercase tracking-tighter opacity-70">{{ __('Correct Answer') }}</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
