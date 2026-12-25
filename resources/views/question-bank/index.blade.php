@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        {{-- Header --}}
        <section class="bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-sm shadow-slate-200/50 dark:shadow-none">
            <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-6">
                <div class="space-y-3 max-w-2xl">
                    <div class="inline-flex items-center gap-3 rounded-full bg-emerald-50 dark:bg-emerald-500/10 px-4 py-2 text-sm font-semibold text-emerald-700 dark:text-emerald-300">
                        <i data-lucide="layers" class="w-4 h-4"></i>
                        {{ __('Question Bank') }}
                    </div>
                    <div>
                        <h1 class="text-3xl sm:text-4xl font-bold text-slate-900 dark:text-white">{{ $subject->name }}</h1>
                        <p class="mt-2 text-slate-500 dark:text-slate-400 text-sm sm:text-base">{{ __('Manage reusable questions for this subject') }}</p>
                    </div>
                </div>

                <div class="grid w-full gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <button type="button" onclick="document.getElementById('addQuestionModal').classList.remove('hidden')"
                            class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-2xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition shadow-lg shadow-emerald-500/20">
                        <i data-lucide="plus" class="w-5 h-5"></i>
                        {{ __('Add Question') }}
                    </button>
                    <button type="button" onclick="document.getElementById('importWordModal').classList.remove('hidden')"
                            class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-2xl bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700 transition shadow-sm shadow-blue-500/20">
                        <i data-lucide="file-up" class="w-5 h-5"></i>
                        {{ __('Import from Word') }}
                    </button>
                    <button type="button" onclick="document.getElementById('addUnitModal').classList.remove('hidden')"
                            class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-2xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-700 transition shadow-sm shadow-slate-900/20">
                        <i data-lucide="layers" class="w-5 h-5"></i>
                        {{ __('Add Unit') }}
                    </button>
                    <button type="button" onclick="document.getElementById('exportPdfModal').classList.remove('hidden')"
                            class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-2xl bg-rose-600 text-white text-sm font-semibold hover:bg-rose-700 transition shadow-sm shadow-rose-500/20">
                        <i data-lucide="file-text" class="w-5 h-5"></i>
                        {{ __('Export PDF') }}
                    </button>
                </div>
            </div>
        </section>

        {{-- Back to Subject --}}
        <a href="{{ route('subjects.show', $subject) }}" class="text-blue-600 hover:text-blue-700 dark:text-sky-400 dark:hover:text-sky-300 inline-flex items-center gap-1">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> {{ __('Back to Subject') }}
        </a>

        {{-- Success/Error Messages --}}
        @if (session('success'))
            <div class="rounded-xl bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/20 px-5 py-4 text-sm font-semibold text-emerald-700 dark:text-emerald-300">
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="rounded-xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/20 px-5 py-4 text-sm font-semibold text-rose-700 dark:text-rose-300">
                {{ session('error') }}
            </div>
        @endif

        {{-- Search --}}
        <form method="GET" action="{{ route('question-bank.index', $subject) }}" class="grid gap-4 md:grid-cols-[2fr_1fr_auto] items-end w-full max-w-4xl bg-slate-50 dark:bg-slate-950/50 border border-slate-200 dark:border-slate-800 rounded-[32px] p-4 shadow-sm shadow-slate-200/50 dark:shadow-none">
            <div class="relative min-w-0">
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="{{ __('Search questions...') }}"
                       class="w-full py-5 px-6 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl text-base font-medium placeholder:text-slate-400 focus:ring-4 focus:ring-emerald-500/10 focus:border-emerald-500 transition shadow-sm {{ app()->getLocale() === 'en' ? 'text-left' : 'text-right' }}"
                       @if(app()->getLocale() === 'en') dir="ltr" @else dir="rtl" @endif>
            </div>
            <div>
                <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">{{ __('Unit') }}</label>
                <select name="unit_id" class="w-full px-4 py-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl text-base text-slate-800 dark:text-white focus:outline-none focus:ring-4 focus:ring-emerald-500/10 focus:border-emerald-500 transition shadow-sm">
                    <option value="" @selected(request('unit_id') === null || request('unit_id') === '')>{{ __('All Units') }}</option>
                    <option value="general" @selected(request('unit_id') === 'general')>{{ __('General') }}</option>
                    <option value="" disabled>──────────</option>
                    @foreach($units as $unit)
                        <option value="{{ $unit->id }}" @selected((string) request('unit_id') === (string) $unit->id)>{{ $unit->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-wrap gap-2 items-center justify-end">
                <button type="submit"
                        class="inline-flex items-center justify-center min-w-[160px] h-14 px-6 bg-slate-900 text-white rounded-2xl font-black text-xs uppercase tracking-[0.2em] hover:bg-indigo-600 shadow-xl shadow-slate-200 dark:shadow-none transition">
                    {{ __('Search') }}
                </button>
                @if($search || request('unit_id'))
                    <a href="{{ route('question-bank.index', $subject) }}"
                       class="inline-flex items-center justify-center h-14 w-14 bg-slate-100 dark:bg-slate-800 text-slate-500 rounded-2xl hover:bg-rose-50 hover:text-rose-600 transition">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </a>
                @endif
            </div>
        </form>

        {{-- Questions List --}}
        <div class="pb-40">
            @if ($questions->count() > 0)
                {{-- Desktop Table --}}
                <div class="hidden md:block bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-[2rem] overflow-hidden shadow-sm">
                    <table class="w-full text-start border-collapse">
                        <thead>
                            <tr class="border-b border-slate-100 dark:border-slate-800/50">
                                <th class="px-6 py-5 text-start text-xs font-bold text-slate-400 uppercase tracking-widest">#</th>
                                <th class="px-6 py-5 text-start text-xs font-bold text-slate-400 uppercase tracking-widest">{{ __('Question') }}</th>
                                <th class="px-6 py-5 text-start text-xs font-bold text-slate-400 uppercase tracking-widest">{{ __('Details') }}</th>
                                <th class="px-6 py-5 text-start text-xs font-bold text-slate-400 uppercase tracking-widest">{{ __('Answers') }}</th>
                                <th class="px-6 py-5 text-end text-xs font-bold text-slate-400 uppercase tracking-widest">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50 dark:divide-slate-800/50">
                            @foreach ($questions as $index => $question)
                                <tr class="group hover:bg-slate-50/50 dark:hover:bg-slate-800/20 transition-colors">
                                    <td class="px-6 py-5 text-sm font-bold text-slate-400">
                                        {{ $questions->firstItem() + $index }}
                                    </td>
                                    <td class="px-6 py-5">
                                        <div class="max-w-md">
                                            <p class="text-sm font-bold text-slate-900 dark:text-white leading-relaxed line-clamp-2" title="{{ $question->question_text }}">
                                                {{ $question->question_text }}
                                            </p>
                                            <div class="flex items-center gap-2 mt-2">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-[10px] font-bold text-slate-500 uppercase">
                                                    {{ $question->unit ? $question->unit->name : __('General') }}
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-5">
                                        <div class="flex flex-col gap-1">
                                            <div class="flex items-center gap-1.5 text-xs font-bold text-emerald-600 dark:text-emerald-400">
                                                <i data-lucide="award" class="w-3.5 h-3.5"></i>
                                                {{ $question->points ?? 0 }} {{ __('Points') }}
                                            </div>
                                            <div class="text-[10px] font-medium text-slate-400">
                                                {{ $question->created_at->format('d/m/Y') }}
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-5">
                                        <div class="flex -space-x-1">
                                            @foreach ($question->answers as $ans)
                                                <div class="w-6 h-6 rounded-full border-2 border-white dark:border-slate-900 flex items-center justify-center {{ $ans->is_correct ? 'bg-emerald-500' : 'bg-slate-200 dark:bg-slate-700' }}" title="{{ $ans->answer_text }}">
                                                    @if($ans->is_correct)
                                                        <i data-lucide="check" class="w-3 h-3 text-white"></i>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-6 py-5 text-end">
                                        <div class="flex items-center justify-end gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                            <button type="button"
                                                    data-question="{{ json_encode([
                                                        'id' => $question->id,
                                                        'text' => $question->question_text,
                                                        'points' => $question->points,
                                                        'unit_id' => $question->unit_id,
                                                        'answers' => $question->answers->map(fn($a) => ['text' => $a->answer_text, 'is_correct' => $a->is_correct])
                                                    ], JSON_UNESCAPED_UNICODE) }}"
                                                    onclick="openEditModal(this.dataset.question)"
                                                    class="p-2 text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-500/10 rounded-xl transition-colors">
                                                <i data-lucide="edit-3" class="w-4 h-4"></i>
                                            </button>
                                            <form action="{{ route('question-bank.destroy', [$subject, $question]) }}" method="POST" class="inline">
                                                @csrf @method('DELETE')
                                                <button type="submit" onclick="return confirm('{{ __('Are you sure?') }}')"
                                                        class="p-2 text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-500/10 rounded-xl transition-colors">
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

                {{-- Mobile Cards --}}
                <div class="md:hidden space-y-4">
                    @foreach ($questions as $index => $question)
                        <div class="bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-3xl p-5 shadow-sm active:scale-[0.98] transition-transform">
                            <div class="flex items-start justify-between gap-4 mb-4">
                                <div class="flex-1">
                                    <div class="flex items-center gap-2 mb-2">
                                        <span class="px-2 py-0.5 rounded-lg bg-emerald-50 dark:bg-emerald-500/10 text-[10px] font-black text-emerald-600 uppercase tracking-tighter">
                                            {{ $question->points ?? 0 }} {{ __('PTS') }}
                                        </span>
                                        <span class="px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-[10px] font-bold text-slate-500 truncate max-w-[100px]">
                                            {{ $question->unit ? $question->unit->name : __('General') }}
                                        </span>
                                    </div>
                                    <p class="text-base font-bold text-slate-900 dark:text-white leading-relaxed">
                                        {{ $question->question_text }}
                                    </p>
                                    @if($question->image_path)
                                        <div class="mt-3">
                                            <img src="{{ url('img/' . $question->image_path) }}" alt="{{ __('Question Image') }}" class="max-h-48 rounded-xl object-contain border border-slate-100 dark:border-slate-800">
                                        </div>
                                    @endif
                                </div>
                                <div class="flex flex-col gap-2">
                                    <button type="button"
                                            data-question="{{ json_encode([
                                                'id' => $question->id,
                                                'text' => $question->question_text,
                                                'image_path' => $question->image_path,
                                                'image_url' => $question->image_path ? url('img/' . $question->image_path) : null,
                                                'points' => $question->points,
                                                'unit_id' => $question->unit_id,
                                                'answers' => $question->answers->map(fn($a) => ['text' => $a->answer_text, 'is_correct' => $a->is_correct])
                                            ], JSON_UNESCAPED_UNICODE) }}"
                                            onclick="openEditModal(this.dataset.question)"
                                            class="p-3 bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 rounded-2xl">
                                        <i data-lucide="edit-3" class="w-5 h-5"></i>
                                    </button>
                                    <form action="{{ route('question-bank.destroy', [$subject, $question]) }}" method="POST" class="inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" onclick="return confirm('{{ __('Are you sure?') }}')"
                                                class="p-3 bg-rose-50 dark:bg-rose-500/10 text-rose-600 rounded-2xl">
                                            <i data-lucide="trash-2" class="w-5 h-5"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                            
                            <div class="grid grid-cols-2 gap-2 pt-4 border-t border-slate-50 dark:border-slate-800/50">
                                @foreach ($question->answers as $ans)
                                    <div class="flex items-center gap-2 p-2 rounded-xl {{ $ans->is_correct ? 'bg-emerald-50 dark:bg-emerald-500/5 border border-emerald-100 dark:border-emerald-500/10' : 'bg-slate-50 dark:bg-slate-800/50' }}">
                                        <div class="w-2 h-2 rounded-full {{ $ans->is_correct ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}"></div>
                                        <span class="text-[10px] font-bold {{ $ans->is_correct ? 'text-emerald-700 dark:text-emerald-400' : 'text-slate-500' }} truncate">
                                            {{ $ans->answer_text }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Pagination --}}
                <div class="mt-10 flex justify-center">
                    {{ $questions->links() }}
                </div>
                
                {{-- Mobile Spacer --}}
                <div class="h-20 md:hidden"></div>
            @else
                <div class="bg-white dark:bg-slate-900 rounded-[2.5rem] p-12 border-2 border-dashed border-slate-200 dark:border-slate-800 text-center">
                    <div class="w-20 h-20 bg-slate-50 dark:bg-slate-800 rounded-3xl flex items-center justify-center mx-auto mb-6">
                        <i data-lucide="library" class="w-10 h-10 text-slate-300 dark:text-slate-600"></i>
                    </div>
                    <p class="text-slate-500 dark:text-slate-400 text-lg font-bold">
                        {{ $search ? __('No questions found matching your search.') : __('No questions in the bank yet.') }}
                    </p>
                </div>
            @endif
        </div>
    </div>

    {{-- Add Question Modal --}}
    <div id="addQuestionModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" onclick="document.getElementById('addQuestionModal').classList.add('hidden')"></div>
        <div class="relative bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-gray-200 dark:border-slate-800 w-full max-w-2xl max-h-[90vh] overflow-y-auto">
            <div class="sticky top-0 bg-white dark:bg-slate-900 border-b border-gray-200 dark:border-slate-800 px-6 py-4 rounded-t-2xl z-10">
                <div class="flex items-center justify-between">
                    <h2 class="text-xl font-bold text-gray-800 dark:text-white">{{ __('Add Question to Bank') }}</h2>
                    <button type="button" onclick="document.getElementById('addQuestionModal').classList.add('hidden')"
                            class="text-gray-400 hover:text-gray-600 dark:hover:text-white transition">
                        <i data-lucide="x" class="w-6 h-6"></i>
                    </button>
                </div>
            </div>

            <form action="{{ route('question-bank.store', $subject) }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-5">
                @csrf
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-slate-300 mb-2">{{ __('Question Text') }}</label>
                    <textarea name="question_text" required maxlength="2000" rows="3"
                              class="w-full px-4 py-3 border border-gray-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-gray-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500"
                              placeholder="{{ __('Type your question here...') }}">{{ old('question_text') }}</textarea>
                    @error('question_text')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-slate-300 mb-2">{{ __('Question Image (Optional)') }}</label>
                    <input type="file" name="image" accept="image/*"
                           class="w-full px-4 py-2.5 border border-gray-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-gray-800 dark:text-white text-sm file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100">
                    @error('image')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-slate-300 mb-2">{{ __('Default Points') }}</label>
                    <input type="number" name="points" min="0" step="0.5" value="{{ old('points') }}"
                           class="w-full px-4 py-3 border border-gray-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-gray-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500"
                           placeholder="{{ __('Optional default score when adding this question to a quiz') }}">
                    @error('points')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-slate-300 mb-2">{{ __('Unit') }}</label>
                    <select name="unit_id" class="w-full px-4 py-3 border border-gray-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-gray-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        <option value="">{{ __('General') }}</option>
                        @foreach($units as $unit)
                            <option value="{{ $unit->id }}" @selected(old('unit_id') == $unit->id)>{{ $unit->name }}</option>
                        @endforeach
                    </select>
                    @error('unit_id')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <div class="flex items-center justify-between mb-3">
                        <label class="text-sm font-bold text-gray-700 dark:text-slate-300">{{ __('Answers') }} <span class="text-xs text-gray-400">({{ __('select correct answers') }})</span></label>
                        <button type="button" onclick="addBankAnswer()"
                                class="text-emerald-600 hover:text-emerald-700 font-bold text-sm flex items-center gap-1">
                            <i data-lucide="plus-circle" class="w-4 h-4"></i> {{ __('Add Answer') }}
                        </button>
                    </div>
                    <div id="bankAnswersContainer" class="space-y-2">
                        <div class="bank-answer-row flex items-center gap-4 bg-white dark:bg-slate-900 p-2 rounded-[1.25rem] border border-slate-200 dark:border-slate-800 focus-within:border-emerald-500 focus-within:ring-4 focus-within:ring-emerald-500/10 transition-premium shadow-sm">
                            <div class="flex-shrink-0 ml-2">
                                <input type="checkbox" name="answers[0][is_correct]" value="1"
                                       class="premium-checkbox">
                            </div>
                            <input type="text" name="answers[0][text]" required maxlength="500"
                                   class="flex-1 bg-transparent border-none px-4 py-4 text-base font-medium text-slate-900 dark:text-white placeholder:text-slate-400 focus:ring-0"
                                   placeholder="{{ __('Answer text...') }}">
                            <button type="button" onclick="removeBankAnswer(this)" class="flex-shrink-0 p-3 text-slate-300 hover:text-rose-500 transition-premium">
                                <i data-lucide="trash-2" class="w-5 h-5"></i>
                            </button>
                        </div>
                        <div class="bank-answer-row flex items-center gap-4 bg-white dark:bg-slate-900 p-2 rounded-[1.25rem] border border-slate-200 dark:border-slate-800 focus-within:border-emerald-500 focus-within:ring-4 focus-within:ring-emerald-500/10 transition-premium shadow-sm">
                            <div class="flex-shrink-0 ml-2">
                                <input type="checkbox" name="answers[1][is_correct]" value="1"
                                       class="premium-checkbox">
                            </div>
                            <input type="text" name="answers[1][text]" required maxlength="500"
                                   class="flex-1 bg-transparent border-none px-4 py-4 text-base font-medium text-slate-900 dark:text-white placeholder:text-slate-400 focus:ring-0"
                                   placeholder="{{ __('Answer text...') }}">
                            <button type="button" onclick="removeBankAnswer(this)" class="flex-shrink-0 p-3 text-slate-300 hover:text-rose-500 transition-premium">
                                <i data-lucide="trash-2" class="w-5 h-5"></i>
                            </button>
                        </div>
                    </div>
                    @error('answers')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="document.getElementById('addQuestionModal').classList.add('hidden')"
                            class="flex-1 px-4 py-3 border border-gray-300 dark:border-slate-700 rounded-xl text-gray-600 dark:text-slate-300 font-bold hover:bg-gray-50 dark:hover:bg-slate-800 transition text-center">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit"
                            class="flex-1 px-4 py-3 bg-emerald-600 text-white rounded-xl font-bold hover:bg-emerald-700 shadow-lg shadow-emerald-500/20 transition">
                        {{ __('Save to Bank') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="addUnitModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" onclick="document.getElementById('addUnitModal').classList.add('hidden')"></div>
        <div class="relative bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-gray-200 dark:border-slate-800 w-full max-w-lg">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-slate-800">
                <div class="flex items-center justify-between">
                    <h2 class="text-xl font-bold text-gray-800 dark:text-white">{{ __('Add Unit') }}</h2>
                    <button type="button" onclick="document.getElementById('addUnitModal').classList.add('hidden')"
                            class="text-gray-400 hover:text-gray-600 dark:hover:text-white">
                        <i data-lucide="x" class="w-6 h-6"></i>
                    </button>
                </div>
            </div>

            <form action="{{ route('question-bank.units.store', $subject) }}" method="POST" class="p-6 space-y-5">
                @csrf
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-slate-300 mb-2">{{ __('Unit Name') }}</label>
                    <input type="text" name="name" required maxlength="255"
                           class="w-full px-4 py-3 border border-gray-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-gray-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500"
                           placeholder="{{ __('Enter unit name...') }}">
                </div>
                <div class="flex gap-3">
                    <button type="button" onclick="document.getElementById('addUnitModal').classList.add('hidden')"
                            class="flex-1 px-4 py-3 border border-gray-300 dark:border-slate-700 rounded-xl text-gray-600 dark:text-slate-300 font-bold hover:bg-gray-50 dark:hover:bg-slate-800 transition text-center">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit"
                            class="flex-1 px-4 py-3 bg-slate-900 text-white rounded-xl font-bold hover:bg-slate-700 shadow-lg shadow-slate-500/20 transition">
                        {{ __('Save Unit') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/lucide@latest"></script>
    <script>
        const unitOptions = @json($units->map(fn($unit) => ['id' => $unit->id, 'name' => $unit->name])->all());
        let bankAnswerCount = 2;

        function addBankAnswer() {
            const container = document.getElementById('bankAnswersContainer');
            if (container.querySelectorAll('.bank-answer-row').length >= 6) {
                alert('{{ __('Maximum 6 answers allowed') }}');
                return;
            }
            const row = document.createElement('div');
            row.className = 'bank-answer-row flex items-center gap-4 bg-white dark:bg-slate-900 p-2 rounded-[1.25rem] border border-slate-200 dark:border-slate-800 focus-within:border-emerald-500 focus-within:ring-4 focus-within:ring-emerald-500/10 transition-premium shadow-sm';
            row.innerHTML = `
                <div class="flex-shrink-0 ml-2">
                    <input type="checkbox" name="answers[${bankAnswerCount}][is_correct]" value="1"
                           class="premium-checkbox">
                </div>
                <input type="text" name="answers[${bankAnswerCount}][text]" required maxlength="500"
                       class="flex-1 bg-transparent border-none px-4 py-4 text-base font-medium text-slate-900 dark:text-white placeholder:text-slate-400 focus:ring-0"
                       placeholder="{{ __('Answer text...') }}">
                <button type="button" onclick="removeBankAnswer(this)" class="flex-shrink-0 p-3 text-slate-300 hover:text-rose-500 transition-premium">
                    <i data-lucide="trash-2" class="w-5 h-5"></i>
                </button>
            `;
            container.appendChild(row);
            bankAnswerCount++;
            lucide.createIcons();
        }

        function removeBankAnswer(btn) {
            const container = btn.closest('.space-y-2');
            if (container.querySelectorAll('.bank-answer-row').length > 2) {
                btn.closest('.bank-answer-row').remove();
            } else {
                alert('{{ __('At least 2 answers are required') }}');
            }
        }

        function openEditModal(question) {
            if (typeof question === 'string') {
                try {
                    question = JSON.parse(question);
                } catch (error) {
                    console.error('Failed to parse edit question payload:', error, question);
                    return;
                }
            }

            const modal = document.getElementById('editQuestionModal');
            const form = document.getElementById('editQuestionForm');
            const container = document.getElementById('editBankAnswersContainer');
            const unitContainer = document.getElementById('editQuestionUnitContainer');

            form.action = `{{ url('/subjects/'.$subject->id.'/question-bank') }}/${question.id}`;
            document.getElementById('edit_question_text').value = question.text;
            document.getElementById('edit_question_points').value = question.points ?? '';

            const imageWrapper = document.getElementById('edit_image_preview_wrapper');
            const imagePreview = document.getElementById('edit_image_preview');
            if (question.image_url) {
                imagePreview.src = question.image_url;
                imageWrapper.classList.remove('hidden');
            } else {
                imagePreview.src = '';
                imageWrapper.classList.add('hidden');
            }

            unitContainer.innerHTML = buildUnitSelectHtml(question.unit_id ?? '');
            container.innerHTML = '';
            question.answers.forEach((ans, idx) => {
                const row = createBankAnswerRow(idx, ans.text, ans.is_correct);
                container.appendChild(row);
            });

            modal.classList.remove('hidden');
            lucide.createIcons();
        }

        function escapeHtml(text) {
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function buildUnitSelectHtml(selectedUnitId = '') {
            const options = [
                `<option value="">${'{{ __('General') }}'}</option>`,
                ...unitOptions.map(unit => `
                    <option value="${unit.id}" ${selectedUnitId == unit.id ? 'selected' : ''}>
                        ${escapeHtml(unit.name)}
                    </option>
                `)
            ].join('');

            return `
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-slate-300 mb-2">${'{{ __('Unit') }}'}</label>
                    <select name="unit_id" class="w-full px-4 py-3 border border-gray-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-gray-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        ${options}
                    </select>
                </div>
            `;
        }

        function createBankAnswerRow(index, text = '', isCorrect = false) {
            const row = document.createElement('div');
            row.className = 'bank-answer-row flex items-center gap-4 bg-white dark:bg-slate-900 p-2 rounded-[1.25rem] border border-slate-200 dark:border-slate-800 focus-within:border-emerald-500 focus-within:ring-4 focus-within:ring-emerald-500/10 transition-premium shadow-sm';
            row.innerHTML = `
                <div class="flex-shrink-0 ml-2">
                    <input type="checkbox" name="answers[${index}][is_correct]" value="1" ${isCorrect ? 'checked' : ''}
                           class="premium-checkbox">
                </div>
                <input type="text" name="answers[${index}][text]" value="${escapeHtml(text)}" required maxlength="500"
                       class="flex-1 bg-transparent border-none px-4 py-4 text-base font-medium text-slate-900 dark:text-white placeholder:text-slate-400 focus:ring-0"
                       placeholder="{{ __('Answer text...') }}">
                <button type="button" onclick="removeBankAnswer(this)" class="flex-shrink-0 p-3 text-slate-300 hover:text-rose-500 transition-premium">
                    <i data-lucide="trash-2" class="w-5 h-5"></i>
                </button>
            `;
            return row;
        }

        function addEditBankAnswer() {
            const container = document.getElementById('editBankAnswersContainer');
            const count = container.querySelectorAll('.bank-answer-row').length;
            if (count >= 6) {
                alert('{{ __('Maximum 6 answers allowed') }}');
                return;
            }
            container.appendChild(createBankAnswerRow(count));
            lucide.createIcons();
        }

        // Close any open modal on ESC
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                ['addQuestionModal', 'editQuestionModal', 'addUnitModal', 'importWordModal', 'exportPdfModal'].forEach((id) => {
                    document.getElementById(id)?.classList.add('hidden');
                });
            }
        });

        // Re-show the exact modal where validation errors occurred
        @if ($errors->has('word_file') || $errors->has('default_points'))
            document.addEventListener('DOMContentLoaded', () => document.getElementById('importWordModal')?.classList.remove('hidden'));
        @elseif ($errors->has('name') && ! $errors->has('question_text'))
            document.addEventListener('DOMContentLoaded', () => document.getElementById('addUnitModal')?.classList.remove('hidden'));
        @elseif ($errors->any())
            document.addEventListener('DOMContentLoaded', () => document.getElementById('addQuestionModal')?.classList.remove('hidden'));
        @endif

        lucide.createIcons();
    </script>

    {{-- Edit Question Modal --}}
    <div id="editQuestionModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" onclick="document.getElementById('editQuestionModal').classList.add('hidden')"></div>
        <div class="relative bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-gray-200 dark:border-slate-800 w-full max-w-2xl max-h-[90vh] overflow-y-auto">
            <div class="sticky top-0 bg-white dark:bg-slate-900 border-b border-gray-200 dark:border-slate-800 px-6 py-4 rounded-t-2xl z-10">
                <div class="flex items-center justify-between">
                    <h2 class="text-xl font-bold text-gray-800 dark:text-white">{{ __('Edit Bank Question') }}</h2>
                    <button type="button" onclick="document.getElementById('editQuestionModal').classList.add('hidden')"
                            class="text-gray-400 hover:text-gray-600 dark:hover:text-white transition">
                        <i data-lucide="x" class="w-6 h-6"></i>
                    </button>
                </div>
            </div>

            <form id="editQuestionForm" method="POST" enctype="multipart/form-data" class="p-6 space-y-5">
                @csrf
                @method('PATCH')
                <div id="editQuestionUnitContainer" class="space-y-2"></div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-slate-300 mb-2">{{ __('Question Text') }}</label>
                    <textarea id="edit_question_text" name="question_text" required maxlength="2000" rows="3"
                              class="w-full px-4 py-3 border border-gray-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-gray-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500"
                              placeholder="{{ __('Type your question here...') }}"></textarea>
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-slate-300 mb-2">{{ __('Question Image (Optional)') }}</label>
                    <div id="edit_image_preview_wrapper" class="hidden mb-3">
                        <img id="edit_image_preview" src="" class="max-h-40 rounded-xl object-contain border border-slate-200 dark:border-slate-800 mb-2">
                        <label class="inline-flex items-center gap-2 text-xs text-rose-600 font-bold cursor-pointer">
                            <input type="checkbox" name="remove_image" value="1" class="rounded text-rose-600 focus:ring-rose-500">
                            {{ __('Delete current image') }}
                        </label>
                    </div>
                    <input type="file" name="image" accept="image/*"
                           class="w-full px-4 py-2.5 border border-gray-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-gray-800 dark:text-white text-sm file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100">
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-slate-300 mb-2">{{ __('Default Points') }}</label>
                    <input type="number" id="edit_question_points" name="points" min="0" step="0.5"
                           class="w-full px-4 py-3 border border-gray-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-gray-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500"
                           placeholder="{{ __('Optional default score when adding this question to a quiz') }}">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-3">
                        <label class="text-sm font-bold text-gray-700 dark:text-slate-300">{{ __('Answers') }}</label>
                        <button type="button" onclick="addEditBankAnswer()"
                                class="text-emerald-600 hover:text-emerald-700 font-bold text-sm flex items-center gap-1">
                            <i data-lucide="plus-circle" class="w-4 h-4"></i> {{ __('Add Answer') }}
                        </button>
                    </div>
                    <div id="editBankAnswersContainer" class="space-y-2">
                        {{-- Filled via JS --}}
                    </div>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="document.getElementById('editQuestionModal').classList.add('hidden')"
                            class="flex-1 px-4 py-3 border border-gray-300 dark:border-slate-700 rounded-xl text-gray-600 dark:text-slate-300 font-bold hover:bg-gray-50 dark:hover:bg-slate-800 transition text-center">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit"
                            class="flex-1 px-4 py-3 bg-emerald-600 text-white rounded-xl font-bold hover:bg-emerald-700 shadow-lg shadow-emerald-500/20 transition">
                        {{ __('Update Question') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
    {{-- Export PDF Modal --}}
    <div id="exportPdfModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" onclick="document.getElementById('exportPdfModal').classList.add('hidden')"></div>
        <div class="relative bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-gray-200 dark:border-slate-800 w-full max-w-md">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-slate-800 flex items-center justify-between">
                <h2 class="text-lg font-bold text-gray-800 dark:text-white">{{ app()->getLocale() === 'ar' ? 'تصدير بنك الأسئلة كـ PDF' : __('Export Question Bank PDF') }}</h2>
                <button type="button" onclick="document.getElementById('exportPdfModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 dark:hover:text-white">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <form action="{{ route('question-bank.export-pdf', $subject) }}" method="GET" class="p-6 space-y-5">
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-slate-300 mb-2">{{ app()->getLocale() === 'ar' ? 'الوحدة' : __('Unit') }}</label>
                    <select name="unit_id" class="w-full px-4 py-3 border border-gray-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-gray-800 dark:text-white">
                        <option value="">{{ __('All Units') }}</option>
                        <option value="general">{{ app()->getLocale() === 'ar' ? 'أسئلة عامة' : __('General') }}</option>
                        @foreach($units as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-slate-300 mb-2">{{ app()->getLocale() === 'ar' ? 'نوع النسخة' : __('PDF Version') }}</label>
                    <div class="grid grid-cols-1 gap-2.5">
                        <label class="flex items-start gap-3 p-3 rounded-xl border border-slate-200 dark:border-slate-700 cursor-pointer hover:border-emerald-400 transition">
                            <input type="radio" name="include_answers" value="1" checked class="mt-1 text-emerald-600 focus:ring-emerald-500">
                            <div>
                                <p class="text-sm font-bold text-slate-800 dark:text-white">{{ app()->getLocale() === 'ar' ? 'نسخة المدرس (بنموذج الإجابة)' : __('Teacher Copy (Answer Key)') }}</p>
                                <p class="text-xs text-slate-500">{{ app()->getLocale() === 'ar' ? 'توضح الإجابات الصحيحة باللون الأخضر' : __('Highlights correct answers in green') }}</p>
                            </div>
                        </label>
                        <label class="flex items-start gap-3 p-3 rounded-xl border border-slate-200 dark:border-slate-700 cursor-pointer hover:border-blue-400 transition">
                            <input type="radio" name="include_answers" value="0" class="mt-1 text-blue-600 focus:ring-blue-500">
                            <div>
                                <p class="text-sm font-bold text-slate-800 dark:text-white">{{ app()->getLocale() === 'ar' ? 'نسخة الطالب (بدون إجابات)' : __('Student Copy (Worksheet)') }}</p>
                                <p class="text-xs text-slate-500">{{ app()->getLocale() === 'ar' ? 'ورقة أسئلة جاهزة للطباعة أو الإرسال للطلاب' : __('Clean worksheet ready to print or share') }}</p>
                            </div>
                        </label>
                    </div>
                </div>
                <p class="text-[11px] text-slate-400">{{ app()->getLocale() === 'ar' ? 'الحد الأقصى للتصدير في المرة الواحدة: 500 سؤال (يمكنك التصفية حسب الوحدة للبنوك الكبيرة).' : __('Up to 500 questions per export. Filter by unit for larger banks.') }}</p>
                <div class="flex gap-3">
                    <button type="button" onclick="document.getElementById('exportPdfModal').classList.add('hidden')" class="flex-1 px-4 py-3 border border-gray-300 dark:border-slate-700 rounded-xl text-gray-600 dark:text-slate-300 font-bold hover:bg-gray-50 transition">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="flex-1 px-4 py-3 bg-rose-600 text-white rounded-xl font-bold hover:bg-rose-700 shadow-lg shadow-rose-500/20 transition inline-flex items-center justify-center gap-2">
                        <i data-lucide="download" class="w-4 h-4"></i>
                        <span>{{ app()->getLocale() === 'ar' ? 'تحميل PDF' : __('Download PDF') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Import Word Modal --}}
    <div id="importWordModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" onclick="document.getElementById('importWordModal').classList.add('hidden')"></div>
        <div class="relative bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-gray-200 dark:border-slate-800 w-full max-w-xl max-h-[90vh] overflow-y-auto">
            <div class="sticky top-0 bg-white dark:bg-slate-900 px-6 py-4 border-b border-gray-200 dark:border-slate-800 rounded-t-2xl z-10">
                <div class="flex items-center justify-between">
                    <h2 class="text-xl font-bold text-gray-800 dark:text-white">{{ __('Import Questions from Word') }}</h2>
                    <button type="button" onclick="document.getElementById('importWordModal').classList.add('hidden')"
                            class="text-gray-400 hover:text-gray-600 dark:hover:text-white">
                        <i data-lucide="x" class="w-6 h-6"></i>
                    </button>
                </div>
            </div>

            <form action="{{ route('question-bank.import-word', $subject) }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-5">
                @csrf

                <div class="bg-blue-50 dark:bg-blue-500/10 border border-blue-100 dark:border-blue-500/20 rounded-2xl p-4 space-y-3 text-xs">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <p class="font-bold text-blue-800 dark:text-blue-300 text-sm">{{ app()->getLocale() === 'ar' ? 'طريقة تجهيز ملف Word بسهولة:' : __('Easy Word Formatting Guide:') }}</p>
                        <a href="{{ route('question-bank.word-template', $subject) }}"
                           class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-[11px] transition shrink-0">
                            <i data-lucide="download" class="w-3.5 h-3.5"></i>
                            <span>{{ app()->getLocale() === 'ar' ? 'تحميل قالب Word جاهز' : __('Download Word Template') }}</span>
                        </a>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-3" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
                        <div class="bg-white/80 dark:bg-slate-900/60 border border-blue-100 dark:border-slate-700 rounded-xl p-3 space-y-1 text-slate-700 dark:text-slate-200">
                            <p class="font-bold text-blue-700 dark:text-blue-300 mb-1">{{ app()->getLocale() === 'ar' ? 'مثال 1 (باستخدام شرطة -)' : 'Example 1 (Bullets)' }}</p>
                            <p class="font-bold">س1: ما هو ناتج 5 + 7؟</p>
                            <p>- 10</p>
                            <p class="text-emerald-700 dark:text-emerald-400 font-bold">- 12 (صح)</p>
                            <p>- 14</p>
                        </div>
                        <div class="bg-white/80 dark:bg-slate-900/60 border border-blue-100 dark:border-slate-700 rounded-xl p-3 space-y-1 text-slate-700 dark:text-slate-200">
                            <p class="font-bold text-blue-700 dark:text-blue-300 mb-1">{{ app()->getLocale() === 'ar' ? 'مثال 2 (باستخدام أ) ب) ج))' : 'Example 2 (Letters)' }}</p>
                            <p class="font-bold">س2: ما هي عاصمة مصر؟</p>
                            <p>أ) الإسكندرية</p>
                            <p class="text-emerald-700 dark:text-emerald-400 font-bold">ب) القاهرة (correct)</p>
                            <p>ج) الجيزة</p>
                        </div>
                    </div>

                    <ul class="list-disc list-inside space-y-1 text-blue-700 dark:text-blue-300 text-[11px]">
                        <li>{{ app()->getLocale() === 'ar' ? 'لتمييز الإجابة الصحيحة اكتب بجانبها: (صح) أو (correct) أو * في آخر السطر.' : 'Mark correct answers with (صح), (correct), (✓), or a trailing *.' }}</li>
                        <li>{{ app()->getLocale() === 'ar' ? 'كل سؤال يجب أن يحتوي على إجابتين على الأقل (الأسئلة المكررة يتم تخطيها تلقائيًا).' : 'Each question needs at least 2 answers (duplicates are skipped automatically).' }}</li>
                    </ul>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 dark:text-slate-300 mb-2">{{ app()->getLocale() === 'ar' ? 'إضافة الأسئلة إلى وحدة (اختياري)' : __('Assign to Unit (Optional)') }}</label>
                        <select name="unit_id" class="w-full px-4 py-2.5 border border-gray-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-gray-800 dark:text-white text-sm">
                            <option value="">{{ app()->getLocale() === 'ar' ? 'أسئلة عامة' : __('General') }}</option>
                            @foreach($units as $unit)
                                <option value="{{ $unit->id }}" @selected(old('unit_id') == $unit->id)>{{ $unit->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-700 dark:text-slate-300 mb-2">{{ app()->getLocale() === 'ar' ? 'الدرجة الافتراضية (اختياري)' : __('Default Points (Optional)') }}</label>
                        <input type="number" name="default_points" min="0" max="1000" step="0.5" value="{{ old('default_points') }}"
                               placeholder="{{ app()->getLocale() === 'ar' ? 'مثال: 1' : 'e.g., 1' }}"
                               class="w-full px-4 py-2.5 border border-gray-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-gray-800 dark:text-white text-sm">
                        @error('default_points')
                            <p class="text-rose-600 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 dark:text-slate-300 mb-2">{{ __('Select .docx File') }} <span class="text-xs font-normal text-slate-400">({{ app()->getLocale() === 'ar' ? 'الحد الأقصى 5MB' : 'Max 5MB' }})</span></label>
                    <input type="file" name="word_file" required accept=".docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                           class="w-full px-4 py-3 border border-gray-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-gray-800 dark:text-white text-sm">
                    @error('word_file')
                        <p class="text-rose-600 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex gap-3">
                    <button type="button" onclick="document.getElementById('importWordModal').classList.add('hidden')"
                            class="flex-1 px-4 py-3 border border-gray-300 dark:border-slate-700 rounded-xl text-gray-600 dark:text-slate-300 font-bold hover:bg-gray-50 transition text-center">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit"
                            class="flex-1 px-4 py-3 bg-blue-600 text-white rounded-xl font-bold hover:bg-blue-700 shadow-lg shadow-blue-500/20 transition inline-flex items-center justify-center gap-2">
                        <i data-lucide="file-up" class="w-4 h-4"></i>
                        <span>{{ __('Upload & Import') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
