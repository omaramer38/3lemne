@extends('layouts.app')

@section('content')
    @php
        $formQuestions = old('questions');

        if ($formQuestions === null) {
            $formQuestions = isset($quiz)
                ? $quiz->questions->map(function ($question) {
                    $correctOptions = $question->options->filter(fn($o) => $o->is_correct)->keys()->all();
                    return [
                        'bank_question_id' => $question->question_id,
                        'text' => $question->question_text,
                        'type' => $question->type ?? 'multiple_choice',
                        'model_answer' => $question->model_answer,
                        'points' => $question->points,
                        'existing_image' => $question->image_path,
                        'is_multiple' => count($correctOptions) > 1,
                        'correct_option' => count($correctOptions) === 1 ? $correctOptions[0] : null,
                        'correct_options' => $correctOptions,
                        'options' => $question->options->map(fn ($option) => [
                            'text' => $option->option_text,
                        ])->values()->all(),
                    ];
                })->values()->all()
                : [];
        }
    @endphp

    <div class="space-y-6 max-w-4xl mx-auto">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <h1 class="text-3xl font-bold text-gray-800">
                {{ isset($quiz) ? __('Edit Quiz') : __('Create Quiz') }}
            </h1>
        </div>

        @if ($errors->any())
            <div class="p-5 rounded-2xl bg-rose-50 border border-rose-300 text-rose-900 shadow-sm" id="serverErrorBanner">
                <div class="flex items-center gap-3 font-bold text-base mb-2 text-rose-700">
                    <i data-lucide="alert-octagon" class="w-6 h-6 text-rose-600 flex-shrink-0"></i>
                    <span>{{ __('يرجى تصحيح الأخطاء التالية لحفظ الكويز:') }}</span>
                </div>
                <ul class="list-disc list-inside text-sm space-y-1 text-rose-800 pr-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div id="clientErrorBanner" class="hidden p-5 rounded-2xl bg-rose-50 border-2 border-rose-300 text-rose-900 shadow-md">
            <div class="flex items-center gap-3 font-bold text-base mb-1 text-rose-700">
                <i data-lucide="alert-circle" class="w-6 h-6 text-rose-600 flex-shrink-0"></i>
                <span id="clientErrorTitle">{{ __('يرجى استكمال الحقول المطلوبة المحددة باللون الأحمر أدناه:') }}</span>
            </div>
            <p id="clientErrorSubtitle" class="text-sm text-rose-800 font-medium mt-1"></p>
        </div>

        <!-- Form -->
        <form action="{{ isset($quiz) ? route('quizzes.update', [$subject, $quiz]) : route('quizzes.store', $subject) }}"
            method="POST" id="quizForm" class="space-y-6" enctype="multipart/form-data" novalidate>
            @csrf
            @if (isset($quiz))
                @method('PATCH')
            @endif

            <!-- Basic Information -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 space-y-4">
                <h2 class="text-xl font-semibold text-gray-800">{{ __('Quiz Information') }}</h2>

                <div>
                    <label for="title" class="block text-sm font-medium text-gray-700 mb-2">{{ __('Quiz Title') }}</label>
                    <input type="text" id="title" name="title" required maxlength="255"
                        value="{{ old('title', $quiz->title ?? '') }}"
                        class="w-full px-4 py-2 border @error('title') border-rose-500 ring-2 ring-rose-200 @else border-gray-300 @enderror rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                        placeholder="{{ __('e.g., Chapter 1 Quiz') }}">
                    @error('title')
                        <p class="text-rose-600 text-sm mt-1 font-semibold">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700 mb-2">{{ __('Description (Optional)') }}</label>
                    <textarea id="description" name="description" rows="3" maxlength="500"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                        placeholder="{{ __('Add a description for the quiz...') }}">{{ old('description', $quiz->description ?? '') }}</textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="start_time" class="block text-sm font-medium text-gray-700 mb-2">{{ __('Start Time') }}</label>
                        <input type="datetime-local" id="start_time" name="start_time" required dir="ltr"
                            value="{{ old('start_time', isset($quiz) ? $quiz->start_time->format('Y-m-d\\TH:i') : '') }}"
                            class="w-full px-4 py-2 border @error('start_time') border-rose-500 ring-2 ring-rose-200 @else border-gray-300 @enderror rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-start">
                        @error('start_time')
                            <p class="text-rose-600 text-sm mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="end_time" class="block text-sm font-medium text-gray-700 mb-2">{{ __('End Time') }}</label>
                        <input type="datetime-local" id="end_time" name="end_time" required dir="ltr"
                            value="{{ old('end_time', isset($quiz) ? $quiz->end_time->format('Y-m-d\\TH:i') : '') }}"
                            class="w-full px-4 py-2 border @error('end_time') border-rose-500 ring-2 ring-rose-200 @else border-gray-300 @enderror rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-start">
                        @error('end_time')
                            <p class="text-rose-600 text-sm mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="duration_minutes" class="block text-sm font-medium text-gray-700 mb-2">{{ __('Duration (minutes)') }}</label>
                        <input type="number" id="duration_minutes" name="duration_minutes" required min="1" max="480" dir="ltr"
                            value="{{ old('duration_minutes', $quiz->duration_minutes ?? 30) }}"
                            class="w-full px-4 py-2 border @error('duration_minutes') border-rose-500 ring-2 ring-rose-200 @else border-gray-300 @enderror rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-start">
                        @error('duration_minutes')
                            <p class="text-rose-600 text-sm mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Group Assignments -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-xl font-semibold text-gray-800">{{ __('Group Specific Timings (Optional)') }}</h2>
                    <button type="button" onclick="addGroupAssignment()"
                        class="text-sm font-medium text-blue-600 hover:text-blue-700 flex items-center gap-1">
                        <i data-lucide="plus" class="w-4 h-4"></i> {{ __('Add Group Timing') }}
                    </button>
                </div>
                <p class="text-sm text-gray-500">
                    {{ __('Leave this section empty to use the main quiz time for all groups in this subject. Add one row per group if each group has its own schedule.') }}
                </p>
                <div id="groupAssignmentsContainer" class="space-y-4">
                    @foreach (old('groups', isset($quiz) ? $quiz->groups : []) as $i => $groupOverride)
                        @php
                            $groupId = is_array($groupOverride) ? ($groupOverride['group_id'] ?? '') : $groupOverride->id;
                            $startTime = is_array($groupOverride) 
                                ? ($groupOverride['start_time'] ?? '') 
                                : ($groupOverride->pivot ? \Carbon\Carbon::parse($groupOverride->pivot->start_time)->format('Y-m-d\TH:i') : '');
                            $endTime = is_array($groupOverride) 
                                ? ($groupOverride['end_time'] ?? '') 
                                : ($groupOverride->pivot ? \Carbon\Carbon::parse($groupOverride->pivot->end_time)->format('Y-m-d\TH:i') : '');
                        @endphp
                        <div class="group-assignment-row grid grid-cols-1 md:grid-cols-4 gap-4 items-end bg-gray-50 p-4 rounded-lg">
                            <div class="md:col-span-1">
                                <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Group') }}</label>
                                <select name="groups[{{ $i }}][group_id]" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">{{ __('Select Group...') }}</option>
                                    @foreach($subject->groups as $group)
                                        <option value="{{ $group->id }}" {{ $groupId == $group->id ? 'selected' : '' }}>{{ $group->name }}</option>
                                    @endforeach
                                </select>
                                @error("groups.$i.group_id")
                                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="md:col-span-1">
                                <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Start Time') }}</label>
                                <input type="datetime-local" name="groups[{{ $i }}][start_time]" required
                                    value="{{ $startTime }}"
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @error("groups.$i.start_time")
                                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="md:col-span-1">
                                <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('End Time') }}</label>
                                <input type="datetime-local" name="groups[{{ $i }}][end_time]" required
                                    value="{{ $endTime }}"
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @error("groups.$i.end_time")
                                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="md:col-span-1 flex justify-end">
                                <button type="button" onclick="this.closest('.group-assignment-row').remove()" class="text-red-600 hover:text-red-700 pb-2">
                                    <i data-lucide="trash-2" class="w-5 h-5"></i>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Questions -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <h2 class="text-xl font-bold text-slate-800">{{ __('Questions') }}</h2>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" onclick="openBankModal()"
                            class="flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-indigo-600 text-white font-bold hover:bg-indigo-700 shadow-lg shadow-indigo-500/20 transition-premium text-sm">
                            <i data-lucide="library" class="w-4 h-4"></i>
                            {{ __('Select from Bank') }}
                        </button>
                        <button type="button" onclick="addQuestion()"
                            class="flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-emerald-600 text-white font-bold hover:bg-emerald-700 shadow-lg shadow-emerald-500/20 transition-premium text-sm">
                            <i data-lucide="plus" class="w-4 h-4"></i>
                            {{ __('Add Question') }}
                        </button>
                    </div>
                </div>

                <div id="questionsContainer">
                    @foreach ($formQuestions as $index => $question)
                        @php
                            $questionText = $question['text'] ?? '';
                            $bankQuestionId = $question['bank_question_id'] ?? '';
                            $questionOptions = $question['options'] ?? [];
                            $existingImage = $question['existing_image'] ?? '';
                            $correctOption = (string) ($question['correct_option'] ?? '');
                        @endphp
                        @php
                            $questionType = $question['type'] ?? 'multiple_choice';
                            $modelAnswer = $question['model_answer'] ?? '';
                            $isEssay = $questionType === 'essay';
                        @endphp
                        <div class="question-item border border-gray-200 rounded-lg p-4 space-y-4"
                            data-question-index="{{ $index }}">
                            <div class="flex items-center justify-between">
                                <h3 class="font-medium text-gray-800">{{ __('Question') }} {{ $index + 1 }}</h3>
                                <button type="button" onclick="removeQuestion(this)" class="text-red-600 hover:text-red-700">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                                <input type="hidden" data-role="bank-question-id"
                                    name="questions[{{ $index }}][bank_question_id]" value="{{ $bankQuestionId }}">

                                <div class="md:col-span-4 flex items-center justify-between p-3 bg-slate-50 rounded-xl border border-slate-200">
                                    <label class="text-sm font-bold text-slate-700">{{ app()->getLocale() === 'ar' ? 'نوع السؤال:' : __('Question Type:') }}</label>
                                    <select name="questions[{{ $index }}][type]" onchange="toggleQuestionKind(this)"
                                        class="px-4 py-2 border border-slate-300 rounded-lg text-sm font-semibold focus:ring-2 focus:ring-emerald-500 bg-white">
                                        <option value="multiple_choice" {{ $questionType === 'multiple_choice' ? 'selected' : '' }}>{{ app()->getLocale() === 'ar' ? 'اختيار من متعدد' : __('Multiple Choice') }}</option>
                                        <option value="essay" {{ $isEssay ? 'selected' : '' }}>🤖 {{ app()->getLocale() === 'ar' ? 'سؤال مقالي (تصحيح ذكي)' : __('Essay (AI Graded)') }}</option>
                                    </select>
                                </div>

                                <div class="md:col-span-3">
                                    <label class="block text-sm font-bold text-slate-700 mb-2">{{ __('نص السؤال') }}</label>
                                    <textarea name="questions[{{ $index }}][text]" maxlength="1000" required
                                        class="w-full px-5 py-3 border @error("questions.$index.text") border-rose-500 ring-2 ring-rose-200 @else border-slate-200 @enderror rounded-xl focus:outline-none focus:ring-2 focus:ring-emerald-500"
                                        rows="4" placeholder="{{ __('Type your question here...') }}">{{ $questionText }}</textarea>
                                    @error("questions.$index.text")
                                        <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div class="md:col-span-1">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">{{ app()->getLocale() === 'ar' ? 'الدرجات' : __('Points') }}</label>
                                    <input type="number" name="questions[{{ $index }}][points]" required min="0.5" max="1000" step="0.5"
                                        value="{{ $question['points'] ?? '' }}"
                                        class="w-full px-4 py-2 border @error("questions.$index.points") border-rose-500 ring-2 ring-rose-200 @else border-gray-300 @enderror rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    @error("questions.$index.points")
                                        <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="model-answer-section md:col-span-4 {{ $isEssay ? '' : 'hidden' }}">
                                    <label class="block text-sm font-bold text-slate-700 mb-2">
                                        🤖 {{ __('الإجابة النموذجية (سيعتمد عليها الذكاء الاصطناعي لتصحيح إجابات الطلاب):') }}
                                    </label>
                                    <textarea name="questions[{{ $index }}][model_answer]" rows="3" maxlength="5000"
                                        class="w-full px-5 py-3 border @error("questions.$index.model_answer") border-rose-500 ring-2 ring-rose-200 @else border-emerald-300 @enderror rounded-xl bg-emerald-50/20 focus:outline-none focus:ring-2 focus:ring-emerald-500"
                                        placeholder="{{ __('اكتب الإجابة النموذجية والعناصر المطلوبة بالتفصيل هنا...') }}" {{ $isEssay ? 'required' : 'disabled' }}>{{ $modelAnswer }}</textarea>
                                    @error("questions.$index.model_answer")
                                        <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                                    @enderror
                                    <p class="text-xs text-slate-500 mt-1">{{ app()->getLocale() === 'ar' ? 'يقوم النظام بمقارنة إجابة الطالب بالإجابة النموذجية وحساب الدرجة مع ملاحظات واضحة.' : __('Automatically compares student answers with the model answer to suggest a score and feedback.') }}</p>
                                </div>

                                <div class="mcq-section md:col-span-4 {{ $isEssay ? 'hidden' : '' }}">
                                    <div class="flex items-center justify-between p-3 bg-slate-50 dark:bg-slate-800/50 rounded-2xl border border-slate-200 dark:border-slate-800">
                                        <span class="text-sm font-bold text-slate-700 dark:text-slate-300">{{ __('Allow Multiple Answers') }}</span>
                                        <label class="relative inline-flex items-center cursor-pointer">
                                            <input type="checkbox" name="questions[{{ $index }}][is_multiple]" value="1" 
                                                {{ ($question['is_multiple'] ?? false) ? 'checked' : '' }}
                                                {{ $isEssay ? 'disabled' : '' }}
                                                onchange="toggleQuestionType(this)"
                                                class="sr-only peer">
                                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-emerald-500"></div>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Question Image (Optional)') }}</label>
                                @if ($existingImage)
                                    <div class="mb-3">
                                        <img src="{{ url('img/' . $existingImage) }}" alt="Question image"
                                            class="max-h-56 rounded-lg border border-gray-200 object-contain">
                                    </div>
                                @endif
                                <input type="hidden" data-role="existing-image"
                                    name="questions[{{ $index }}][existing_image]" value="{{ $existingImage }}">
                                <input type="file" name="questions[{{ $index }}][image]" accept="image/*"
                                    class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <p class="mt-2 text-xs text-gray-500">{{ __('PNG, JPG, WEBP up to 5MB.') }}</p>
                            </div>

                            <div class="mcq-section space-y-3 {{ $isEssay ? 'hidden' : '' }}">
                                <div class="flex items-center justify-between">
                                    <label class="block text-sm font-medium text-gray-700">{{ __('Options (Select the correct answer)') }}</label>
                                    <button type="button" onclick="addOption(this)"
                                        class="text-blue-600 hover:text-blue-700 text-sm">
                                        <i data-lucide="plus" class="w-4 h-4 inline"></i> {{ __('Add Option') }}
                                    </button>
                                </div>

                                <div class="options-container space-y-3 p-2 rounded-xl @error("questions.$index.correct_option") border-2 border-rose-400 bg-rose-50/20 @enderror @error("questions.$index.options") border-2 border-rose-400 bg-rose-50/20 @enderror">
                                    @error("questions.$index.correct_option")
                                        <p class="text-rose-600 text-xs font-bold mb-2">{{ $message }}</p>
                                    @enderror
                                    @error("questions.$index.options")
                                        <p class="text-rose-600 text-xs font-bold mb-2">{{ $message }}</p>
                                    @enderror

                                    @foreach ($questionOptions as $optionIndex => $option)
                                        <div class="option-item flex items-center gap-3 sm:gap-4 bg-white dark:bg-slate-900 p-3 sm:p-2 rounded-[1.25rem] border @error("questions.$index.options.$optionIndex.text") border-rose-400 ring-2 ring-rose-200 @else border-slate-200 @enderror dark:border-slate-800 focus-within:border-emerald-500 focus-within:ring-4 focus-within:ring-emerald-500/10 transition-premium shadow-sm">
                                            <div class="flex-shrink-0 ms-1 sm:ms-2 flex items-center justify-center h-full">
                                                @if($question['is_multiple'] ?? false)
                                                    <input type="checkbox" name="questions[{{ $index }}][correct_options][]"
                                                        value="{{ $optionIndex }}" {{ in_array($optionIndex, $question['correct_options'] ?? []) ? 'checked' : '' }}
                                                        {{ $isEssay ? 'disabled' : '' }}
                                                        class="premium-checkbox">
                                                @else
                                                    <input type="radio" name="questions[{{ $index }}][correct_option]"
                                                        value="{{ $optionIndex }}" {{ (string)$correctOption === (string)$optionIndex ? 'checked' : '' }}
                                                        {{ $isEssay ? 'disabled' : '' }}
                                                        class="premium-radio">
                                                @endif
                                            </div>
                                            
                                            <div class="flex-1">
                                                <input type="text" name="questions[{{ $index }}][options][{{ $optionIndex }}][text]"
                                                    maxlength="500" {{ $isEssay ? 'disabled' : 'required' }} value="{{ $option['text'] ?? '' }}"
                                                    class="w-full bg-transparent border-none px-4 py-5 text-sm sm:text-base font-medium text-slate-900 dark:text-white placeholder:text-slate-400 focus:ring-0"
                                                    placeholder="{{ __('Enter option text...') }}">
                                                @error("questions.$index.options.$optionIndex.text")
                                                    <p class="text-rose-600 text-xs px-4 pb-2 font-semibold">{{ $message }}</p>
                                                @enderror
                                            </div>
                                            
                                            <button type="button" onclick="removeOption(this)" class="flex-shrink-0 p-3 text-slate-300 hover:text-rose-500 transition-premium">
                                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                                            </button>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach

                    @error('questions')
                        <p class="text-rose-600 text-sm font-bold mt-2">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Actions -->
            <div class="flex gap-4">
                <a href="{{ route('quizzes.index', $subject) }}"
                    class="flex-1 px-4 py-4 border border-slate-200 rounded-2xl text-slate-600 font-bold hover:bg-slate-50 transition-premium text-center">
                    {{ __('Cancel') }}
                </a>
                <button type="submit"
                    class="flex-1 px-4 py-4 bg-emerald-600 text-white rounded-2xl font-bold hover:bg-emerald-700 shadow-lg shadow-emerald-500/20 transition-premium">
                    {{ isset($quiz) ? __('Update Quiz') : __('Create Quiz') }}
                </button>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/lucide@latest"></script>
    <script>
        let questionCount = {{ count($formQuestions) }};

        function highlightFieldError(element, message) {
            if (!element) return;
            element.classList.add('border-rose-500', 'ring-2', 'ring-rose-200', 'bg-rose-50/20');
            element.classList.remove('border-gray-300', 'border-slate-200');

            // Find parent to append error message
            const parent = element.closest('.option-item') || element.closest('.md\\:col-span-1') || element.closest('.md\\:col-span-3') || element.closest('.md\\:col-span-4') || element.parentElement;
            
            const existingMsg = parent.querySelector('.client-error-msg');
            if (existingMsg) existingMsg.remove();

            const errorP = document.createElement('p');
            errorP.className = 'client-error-msg text-rose-600 text-xs mt-1.5 font-bold flex items-center gap-1';
            const dot = document.createElement('span');
            dot.className = 'inline-block w-1.5 h-1.5 rounded-full bg-rose-600';
            const textSpan = document.createElement('span');
            textSpan.textContent = message;
            errorP.appendChild(dot);
            errorP.appendChild(textSpan);
            parent.appendChild(errorP);

            const clearHandler = function() {
                element.classList.remove('border-rose-500', 'ring-2', 'ring-rose-200', 'bg-rose-50/20');
                element.classList.add('border-gray-300');
                if (errorP.parentNode) errorP.remove();
                element.removeEventListener('input', clearHandler);
                element.removeEventListener('change', clearHandler);
            };
            element.addEventListener('input', clearHandler);
            element.addEventListener('change', clearHandler);
        }

        function clearAllErrors() {
            document.querySelectorAll('.border-rose-500, .ring-rose-200').forEach(el => {
                el.classList.remove('border-rose-500', 'ring-2', 'ring-rose-200', 'bg-rose-50/20');
                el.classList.add('border-gray-300');
            });
            document.querySelectorAll('.client-error-msg').forEach(el => el.remove());
            const clientBanner = document.getElementById('clientErrorBanner');
            if (clientBanner) clientBanner.classList.add('hidden');
        }

        function toggleQuestionKind(select) {
            const questionItem = select.closest('.question-item');
            const isEssay = select.value === 'essay';
            const mcqSections = questionItem.querySelectorAll('.mcq-section');
            const modelAnswerSection = questionItem.querySelector('.model-answer-section');
            const modelAnswerTextarea = questionItem.querySelector('textarea[name$="[model_answer]"]');

            if (isEssay) {
                mcqSections.forEach(s => {
                    s.classList.add('hidden');
                    s.querySelectorAll('input').forEach(inp => {
                        inp.disabled = true;
                        inp.required = false;
                    });
                });
                if (modelAnswerSection) modelAnswerSection.classList.remove('hidden');
                if (modelAnswerTextarea) {
                    modelAnswerTextarea.disabled = false;
                    modelAnswerTextarea.required = true;
                }
            } else {
                mcqSections.forEach(s => {
                    s.classList.remove('hidden');
                    s.querySelectorAll('input').forEach(inp => {
                        inp.disabled = false;
                    });
                });
                if (modelAnswerSection) modelAnswerSection.classList.add('hidden');
                if (modelAnswerTextarea) {
                    modelAnswerTextarea.disabled = true;
                    modelAnswerTextarea.required = false;
                }
            }
        }

        function toggleQuestionType(checkbox) {
            const questionItem = checkbox.closest('.question-item');
            const qIndex = questionItem.dataset.questionIndex;
            const options = questionItem.querySelectorAll('.option-item input[type="radio"], .option-item input[type="checkbox"]');
            
            options.forEach((opt, oIndex) => {
                const isChecked = opt.checked;
                const newOpt = document.createElement('input');
                newOpt.type = checkbox.checked ? 'checkbox' : 'radio';
                newOpt.name = checkbox.checked ? `questions[${qIndex}][correct_options][]` : `questions[${qIndex}][correct_option]`;
                newOpt.value = oIndex;
                newOpt.checked = isChecked;
                newOpt.className = checkbox.checked ? 'premium-checkbox' : 'premium-radio';
                
                opt.parentNode.replaceChild(newOpt, opt);
            });
        }

        function refreshQuestionIndexes() {
            const questionItems = Array.from(document.querySelectorAll('.question-item'));

            questionItems.forEach((item, questionIndex) => {
                item.dataset.questionIndex = questionIndex;

                const title = item.querySelector('h3');
                if (title) {
                    title.textContent = `{{ __('Question') }} ${questionIndex + 1}`;
                }

                const typeSelect = item.querySelector('select[name$="[type]"]');
                if (typeSelect) {
                    typeSelect.name = `questions[${questionIndex}][type]`;
                }

                const modelAnswerTextarea = item.querySelector('textarea[name$="[model_answer]"]');
                if (modelAnswerTextarea) {
                    modelAnswerTextarea.name = `questions[${questionIndex}][model_answer]`;
                }

                const isMultipleInput = item.querySelector('input[name$="[is_multiple]"]');
                if (isMultipleInput) {
                    isMultipleInput.name = `questions[${questionIndex}][is_multiple]`;
                }

                const questionTextarea = item.querySelector('textarea[name$="[text]"]');
                if (questionTextarea) {
                    questionTextarea.name = `questions[${questionIndex}][text]`;
                }

                const pointsInput = item.querySelector('input[name$="[points]"]');
                if (pointsInput) {
                    pointsInput.name = `questions[${questionIndex}][points]`;
                }

                const imageInput = item.querySelector('input[type="file"]');
                if (imageInput) {
                    imageInput.name = `questions[${questionIndex}][image]`;
                }

                const existingImageInput = item.querySelector('input[data-role="existing-image"]');
                if (existingImageInput) {
                    existingImageInput.name = `questions[${questionIndex}][existing_image]`;
                }

                const bankQuestionInput = item.querySelector('input[data-role="bank-question-id"]');
                if (bankQuestionInput) {
                    bankQuestionInput.name = `questions[${questionIndex}][bank_question_id]`;
                }

                const isMultiple = isMultipleInput ? isMultipleInput.checked : false;
                const optionItems = Array.from(item.querySelectorAll('.option-item'));
                optionItems.forEach((optionItem, optionIndex) => {
                    const input = optionItem.querySelector('input[type="radio"], input[type="checkbox"]');
                    const textInput = optionItem.querySelector('input[type="text"]');

                    if (input) {
                        input.name = isMultiple ? `questions[${questionIndex}][correct_options][]` : `questions[${questionIndex}][correct_option]`;
                        input.value = optionIndex;
                    }

                    if (textInput) {
                        textInput.name = `questions[${questionIndex}][options][${optionIndex}][text]`;
                    }
                });
            });

            questionCount = questionItems.length;
        }

        function addQuestion() {
            const container = document.getElementById('questionsContainer');
            const qi = questionCount;
            const questionDiv = document.createElement('div');
            questionDiv.className = 'question-item border border-gray-200 rounded-lg p-4 space-y-4';
            questionDiv.innerHTML = `
                    <div class="flex items-center justify-between">
                        <h3 class="font-medium text-gray-800">{{ __('Question') }} ${qi + 1}</h3>
                        <button type="button" onclick="removeQuestion(this)" class="text-red-600 hover:text-red-700">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <input type="hidden" data-role="bank-question-id" name="questions[${qi}][bank_question_id]" value="">
                        
                        <div class="md:col-span-4 flex items-center justify-between p-3 bg-slate-50 rounded-xl border border-slate-200">
                            <label class="text-sm font-bold text-slate-700">{{ app()->getLocale() === 'ar' ? 'نوع السؤال:' : __('Question Type:') }}</label>
                            <select name="questions[${qi}][type]" onchange="toggleQuestionKind(this)"
                                class="px-4 py-2 border border-slate-300 rounded-lg text-sm font-semibold focus:ring-2 focus:ring-emerald-500 bg-white">
                                <option value="multiple_choice">{{ app()->getLocale() === 'ar' ? 'اختيار من متعدد' : __('Multiple Choice') }}</option>
                                <option value="essay">🤖 {{ app()->getLocale() === 'ar' ? 'سؤال مقالي (تصحيح ذكي)' : __('Essay (AI Graded)') }}</option>
                            </select>
                        </div>

                        <div class="md:col-span-3">
                            <label class="block text-sm font-bold text-slate-700 mb-2">{{ __('نص السؤال') }}</label>
                            <textarea name="questions[${qi}][text]" maxlength="1000"
                                class="w-full px-5 py-3 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-emerald-500"
                                rows="4" placeholder="{{ __('Type your question here...') }}"></textarea>
                        </div>
                        <div class="md:col-span-1">
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ app()->getLocale() === 'ar' ? 'الدرجات' : __('Points') }}</label>
                            <input type="number" name="questions[${qi}][points]" min="0.5" max="1000" step="0.5" value="1"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>

                        <div class="model-answer-section md:col-span-4 hidden">
                            <label class="block text-sm font-bold text-slate-700 mb-2">
                                🤖 {{ __('الإجابة النموذجية (سيعتمد عليها الذكاء الاصطناعي لتصحيح إجابات الطلاب):') }}
                            </label>
                            <textarea name="questions[${qi}][model_answer]" rows="3" maxlength="5000" disabled
                                class="w-full px-5 py-3 border border-emerald-300 rounded-xl bg-emerald-50/20 focus:outline-none focus:ring-2 focus:ring-emerald-500"
                                placeholder="{{ __('اكتب الإجابة النموذجية والعناصر المطلوبة بالتفصيل هنا...') }}"></textarea>
                            <p class="text-xs text-slate-500 mt-1">{{ app()->getLocale() === 'ar' ? 'يقوم النظام بمقارنة إجابة الطالب بالإجابة النموذجية وحساب الدرجة مع ملاحظات واضحة.' : __('Automatically compares student answers with the model answer to suggest a score and feedback.') }}</p>
                        </div>

                        <div class="mcq-section md:col-span-4">
                            <div class="flex items-center justify-between p-3 bg-slate-50 dark:bg-slate-800/50 rounded-2xl border border-slate-200 dark:border-slate-800">
                                <span class="text-sm font-bold text-slate-700 dark:text-slate-300">{{ __('Allow Multiple Answers') }}</span>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="questions[${qi}][is_multiple]" value="1" onchange="toggleQuestionType(this)" class="sr-only peer">
                                    <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-emerald-500"></div>
                                </label>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Question Image (Optional)') }}</label>
                        <input type="hidden" data-role="existing-image" name="questions[${qi}][existing_image]" value="">
                        <input type="file" name="questions[${qi}][image]" accept="image/*"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <p class="mt-2 text-xs text-gray-500">{{ __('PNG, JPG, WEBP up to 5MB.') }}</p>
                    </div>
                    <div class="mcq-section space-y-3">
                        <div class="flex items-center justify-between">
                            <label class="block text-sm font-bold text-slate-700">{{ __('Options (Select the correct answer)') }}</label>
                            <button type="button" onclick="addOption(this)" class="text-emerald-600 hover:text-emerald-700 font-bold text-sm flex items-center gap-1">
                                <i data-lucide="plus-circle" class="w-4 h-4"></i> {{ __('Add Option') }}
                            </button>
                        </div>
                        <div class="options-container space-y-3 p-2 rounded-xl">
                            <div class="option-item flex items-center gap-3 sm:gap-4 bg-white dark:bg-slate-900 p-3 sm:p-2 rounded-[1.25rem] border border-slate-200 dark:border-slate-800 focus-within:border-emerald-500 focus-within:ring-4 focus-within:ring-emerald-500/10 transition-premium shadow-sm">
                                <div class="flex-shrink-0 ms-1 sm:ms-2 flex items-center justify-center h-full">
                                    <input type="radio" name="questions[${qi}][correct_option]" value="0" class="premium-radio">
                                </div>
                                <div class="flex-1">
                                    <input type="text" name="questions[${qi}][options][0][text]" maxlength="500"
                                        class="w-full bg-transparent border-none px-4 py-5 text-sm sm:text-base font-medium text-slate-900 dark:text-white placeholder:text-slate-400 focus:ring-0"
                                        placeholder="{{ __('Enter option text...') }}">
                                </div>
                                <button type="button" onclick="removeOption(this)" class="flex-shrink-0 p-3 text-slate-300 hover:text-rose-500 transition-premium">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </div>
                            <div class="option-item flex items-center gap-3 sm:gap-4 bg-white dark:bg-slate-900 p-3 sm:p-2 rounded-[1.25rem] border border-slate-200 dark:border-slate-800 focus-within:border-emerald-500 focus-within:ring-4 focus-within:ring-emerald-500/10 transition-premium shadow-sm">
                                <div class="flex-shrink-0 ms-1 sm:ms-2 flex items-center justify-center h-full">
                                    <input type="radio" name="questions[${qi}][correct_option]" value="1" class="premium-radio">
                                </div>
                                <div class="flex-1">
                                    <input type="text" name="questions[${qi}][options][1][text]" maxlength="500"
                                        class="w-full bg-transparent border-none px-4 py-5 text-sm sm:text-base font-medium text-slate-900 dark:text-white placeholder:text-slate-400 focus:ring-0"
                                        placeholder="{{ __('Enter option text...') }}">
                                </div>
                                <button type="button" onclick="removeOption(this)" class="flex-shrink-0 p-3 text-slate-300 hover:text-rose-500 transition-premium">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            container.appendChild(questionDiv);
            refreshQuestionIndexes();
            lucide.createIcons();
        }

        function removeQuestion(button) {
            button.closest('.question-item').remove();
            refreshQuestionIndexes();
        }

        function addOption(button) {
            const questionItem = button.closest('.question-item');
            const optionsContainer = questionItem.querySelector('.options-container');
            const optionCount = optionsContainer.querySelectorAll('.option-item').length;
            const questionNum = questionItem.dataset.questionIndex;
            const isMultipleInput = questionItem.querySelector('input[name$="[is_multiple]"]');
            const isMultiple = isMultipleInput ? isMultipleInput.checked : false;

            const inputType = isMultiple ? 'checkbox' : 'radio';
            const inputName = isMultiple ? `questions[${questionNum}][correct_options][]` : `questions[${questionNum}][correct_option]`;

            const optionDiv = document.createElement('div');
            optionDiv.className = 'option-item flex items-center gap-3 sm:gap-4 bg-white dark:bg-slate-900 p-3 sm:p-2 rounded-[1.25rem] border border-slate-200 dark:border-slate-800 focus-within:border-emerald-500 focus-within:ring-4 focus-within:ring-emerald-500/10 transition-premium shadow-sm mb-3';
            optionDiv.innerHTML = `
                    <div class="flex-shrink-0 ms-1 sm:ms-2 flex items-center justify-center h-full">
                        <input type="${inputType}" name="${inputName}" value="${optionCount}" class="${isMultiple ? 'premium-checkbox' : 'premium-radio'}">
                    </div>
                    <div class="flex-1">
                        <input type="text" name="questions[${questionNum}][options][${optionCount}][text]" maxlength="500"
                            class="w-full bg-transparent border-none px-4 py-5 text-sm sm:text-base font-medium text-slate-900 dark:text-white placeholder:text-slate-400 focus:ring-0"
                            placeholder="{{ __('Enter option text...') }}">
                    </div>
                    <button type="button" onclick="removeOption(this)" class="flex-shrink-0 p-3 text-slate-300 hover:text-rose-500 transition-premium">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                    </button>
                `;
            optionsContainer.appendChild(optionDiv);
            refreshQuestionIndexes();
            lucide.createIcons();
        }

        function removeOption(button) {
            const container = button.closest('.options-container');
            if (container.querySelectorAll('.option-item').length > 2) {
                button.closest('.option-item').remove();
                refreshQuestionIndexes();
            } else {
                highlightFieldError(container, @json(__('يجب وجود خيارين على الأقل لكل سؤال متعدد الاختيارات.')));
            }
        }

        function validateQuizForm(e) {
            clearAllErrors();
            let hasError = false;
            let firstErrorElement = null;

            const setError = (element, message) => {
                hasError = true;
                highlightFieldError(element, message);
                if (!firstErrorElement) {
                    firstErrorElement = element;
                }
            };

            // 1. Title
            const titleInput = document.getElementById('title');
            if (!titleInput.value.trim()) {
                setError(titleInput, '{{ __("يرجى إدخال عنوان الكويز.") }}');
            }

            // 2. Start Time
            const startTimeInput = document.getElementById('start_time');
            if (!startTimeInput.value) {
                setError(startTimeInput, '{{ __("يرجى تحديد وقت بدء الكويز.") }}');
            }

            // 3. End Time
            const endTimeInput = document.getElementById('end_time');
            if (!endTimeInput.value) {
                setError(endTimeInput, '{{ __("يرجى تحديد وقت نهاية الكويز.") }}');
            } else if (startTimeInput.value && new Date(endTimeInput.value) <= new Date(startTimeInput.value)) {
                setError(endTimeInput, '{{ __("وقت نهاية الكويز يجب أن يكون بعد وقت البدء.") }}');
            }

            // 4. Duration
            const durationInput = document.getElementById('duration_minutes');
            const parsedDuration = parseInt(durationInput.value, 10);
            if (!durationInput.value || isNaN(parsedDuration) || parsedDuration < 1 || parsedDuration > 480) {
                setError(durationInput, '{{ __("يرجى تحديد مدة الكويز بالدقائق (دقيقة واحدة على الأقل).") }}');
            } else if (startTimeInput.value && endTimeInput.value) {
                const windowMinutes = (new Date(endTimeInput.value) - new Date(startTimeInput.value)) / 60000;
                if (windowMinutes > 0 && parsedDuration > windowMinutes) {
                    setError(durationInput, @json(app()->getLocale() === 'ar' ? 'مدة الاختبار لا يمكن أن تتجاوز الفترة بين وقت البدء والانتهاء.' : 'Duration cannot exceed the time window between start and end time.'));
                }
            }

            // 4b. Group Specific Timings
            const seenGroups = new Set();
            document.querySelectorAll('.group-assignment-row').forEach((row) => {
                const groupSelect = row.querySelector('select[name$="[group_id]"]');
                const gStart = row.querySelector('input[name$="[start_time]"]');
                const gEnd = row.querySelector('input[name$="[end_time]"]');

                if (!groupSelect?.value) {
                    setError(groupSelect, @json(app()->getLocale() === 'ar' ? 'يرجى اختيار المجموعة.' : 'Please select a group.'));
                } else if (seenGroups.has(groupSelect.value)) {
                    setError(groupSelect, @json(app()->getLocale() === 'ar' ? 'تم تكرار نفس المجموعة أكثر من مرة.' : 'Duplicate group selected.'));
                } else {
                    seenGroups.add(groupSelect.value);
                }

                if (!gStart?.value) {
                    setError(gStart, '{{ __("يرجى تحديد وقت بدء الكويز.") }}');
                }
                if (!gEnd?.value) {
                    setError(gEnd, '{{ __("يرجى تحديد وقت نهاية الكويز.") }}');
                } else if (gStart?.value && new Date(gEnd.value) <= new Date(gStart.value)) {
                    setError(gEnd, '{{ __("وقت نهاية الكويز يجب أن يكون بعد وقت البدء.") }}');
                }
            });

            // 5. Questions
            const questionItems = document.querySelectorAll('.question-item');
            if (questionItems.length === 0) {
                hasError = true;
                const container = document.getElementById('questionsContainer');
                const errorP = document.createElement('p');
                errorP.className = 'client-error-msg p-4 rounded-xl bg-rose-50 border border-rose-300 text-rose-700 font-bold text-center';
                errorP.textContent = '{{ __("يجب إضافة سؤال واحد على الأقل للكويز.") }}';
                container.appendChild(errorP);
                if (!firstErrorElement) firstErrorElement = container;
            }

            questionItems.forEach((item, qIdx) => {
                const qNum = qIdx + 1;
                const typeSelect = item.querySelector('select[name$="[type]"]');
                const isEssay = typeSelect ? typeSelect.value === 'essay' : false;

                // Question text
                const textInput = item.querySelector('textarea[name$="[text]"]');
                if (!textInput.value.trim()) {
                    setError(textInput, `{{ __("السؤال رقم") }} ${qNum}: {{ __("نص السؤال مطلوب.") }}`);
                }

                // Points
                const pointsInput = item.querySelector('input[name$="[points]"]');
                if (!pointsInput.value || parseFloat(pointsInput.value) <= 0) {
                    setError(pointsInput, `{{ __("السؤال رقم") }} ${qNum}: {{ __("درجة السؤال مطلوبة (0.5 على الأقل).") }}`);
                }

                if (isEssay) {
                    // Model answer
                    const modelAnswerInput = item.querySelector('textarea[name$="[model_answer]"]');
                    if (!modelAnswerInput || !modelAnswerInput.value.trim()) {
                        setError(modelAnswerInput, `{{ __("السؤال رقم") }} ${qNum}: {{ __("الإجابة النموذجية مطلوبة ليتمكن الذكاء الاصطناعي من التصحيح.") }}`);
                    }

                    // Disable MCQ inputs so they don't submit empty fields
                    item.querySelectorAll('.mcq-section input').forEach(inp => {
                        inp.disabled = true;
                    });
                } else {
                    item.querySelectorAll('.mcq-section input').forEach(inp => {
                        inp.disabled = false;
                    });

                    // Options
                    const optionItems = item.querySelectorAll('.option-item');
                    if (optionItems.length < 2) {
                        const optContainer = item.querySelector('.options-container');
                        setError(optContainer, `{{ __("السؤال رقم") }} ${qNum}: {{ __("يجب إضافة خيارين على الأقل.") }}`);
                    }

                    optionItems.forEach((optItem, optIdx) => {
                        const optTextInput = optItem.querySelector('input[type="text"]');
                        if (optTextInput && !optTextInput.value.trim()) {
                            setError(optTextInput, `{{ __("السؤال رقم") }} ${qNum}: {{ __("يرجى كتابة نص الخيار رقم") }} ${optIdx + 1}`);
                        }
                    });

                    // Correct option selection
                    const hasChecked = item.querySelector('.options-container input[type="radio"]:checked, .options-container input[type="checkbox"]:checked');
                    if (!hasChecked) {
                        const optionsContainer = item.querySelector('.options-container');
                        setError(optionsContainer, `{{ __("السؤال رقم") }} ${qNum}: {{ __("يرجى تحديد الإجابة الصحيحة بالنقر على الدائرة أو المربع بجانب الخيار.") }}`);
                    }
                }
            });

            if (hasError) {
                e.preventDefault();
                e.stopPropagation();

                const clientBanner = document.getElementById('clientErrorBanner');
                if (clientBanner) {
                    clientBanner.classList.remove('hidden');
                    const sub = document.getElementById('clientErrorSubtitle');
                    if (sub) sub.textContent = '{{ __("توجد حقول غير مكتملة، يرجى مراجعة الحقول المحددة باللون الأحمر أدناه وتعديلها دون فقدان أي بيانات.") }}';
                }

                if (firstErrorElement) {
                    firstErrorElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    if (typeof firstErrorElement.focus === 'function') {
                        firstErrorElement.focus();
                    }
                }
                return false;
            }

            return true;
        }

        // Attach submit event listener
        document.getElementById('quizForm').addEventListener('submit', function(e) {
            if (!validateQuizForm(e)) {
                e.preventDefault();
            }
        });

        const subjectGroupsList = @json($subject->groups->map(fn ($g) => ['id' => $g->id, 'name' => $g->name])->values()->all(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        let groupAssignmentCount = {{ count(old('groups', $quiz->groups ?? [])) }};
        function addGroupAssignment() {
            const container = document.getElementById('groupAssignmentsContainer');
            const row = document.createElement('div');
            row.className = 'group-assignment-row grid grid-cols-1 md:grid-cols-4 gap-4 items-end bg-gray-50 p-4 rounded-lg';

            const groupOptions = subjectGroupsList
                .map(g => `<option value="${escapeAttr(String(g.id))}">${escapeHtml(String(g.name))}</option>`)
                .join('');

            row.innerHTML = `
                <div class="md:col-span-1">
                    <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Group') }}</label>
                    <select name="groups[${groupAssignmentCount}][group_id]" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">{{ __('Select Group...') }}</option>
                        ${groupOptions}
                    </select>
                </div>
                <div class="md:col-span-1">
                    <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Start Time') }}</label>
                    <input type="datetime-local" name="groups[${groupAssignmentCount}][start_time]" required dir="ltr" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-start">
                </div>
                <div class="md:col-span-1">
                    <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('End Time') }}</label>
                    <input type="datetime-local" name="groups[${groupAssignmentCount}][end_time]" required dir="ltr" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-start">
                </div>
                <div class="md:col-span-1 flex justify-end">
                    <button type="button" onclick="this.closest('.group-assignment-row').remove()" class="text-red-600 hover:text-red-700 pb-2">
                        <i data-lucide="trash-2" class="w-5 h-5"></i>
                    </button>
                </div>
            `;
            container.appendChild(row);
            groupAssignmentCount++;
            lucide.createIcons();
        }

        // Initialize
        document.querySelectorAll('.question-item').forEach(item => {
            const select = item.querySelector('select[name$="[type]"]');
            if (select) {
                toggleQuestionKind(select);
            }
        });
        refreshQuestionIndexes();
        lucide.createIcons();

        // === Question Bank Integration ===
        const bankApiUrl = @json(route('question-bank.api-search', $subject));
        let bankSearchTimeout = null;

        function openBankModal() {
            document.getElementById('bankSelectModal').classList.remove('hidden');
            searchBankQuestions('');
        }

        function closeBankModal() {
            document.getElementById('bankSelectModal').classList.add('hidden');
        }

        function searchBankQuestions(query) {
            const resultsEl = document.getElementById('bankSearchResults');
            resultsEl.innerHTML = `<p class="text-center text-gray-400 py-8">${escapeHtml(@json(app()->getLocale() === 'ar' ? 'جاري التحميل...' : 'Loading...'))}</p>`;

            const existingBankIds = new Set(
                Array.from(document.querySelectorAll('input[data-role="bank-question-id"]'))
                    .map(el => String(el.value || ''))
                    .filter(Boolean)
            );

            const unitFilter = document.getElementById('bankUnitFilter')?.value;
            const unitParam = unitFilter === 'general' ? 'unit_id=general' : (unitFilter ? `unit_id=${encodeURIComponent(unitFilter)}` : '');
            const queryString = [`q=${encodeURIComponent(query)}`, 'limit=50', unitParam].filter(Boolean).join('&');

            fetch(`${bankApiUrl}?${queryString}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => {
                if (!r.ok) throw new Error('Server error');
                return r.json();
            })
            .then(data => {
                if (!data.questions || data.questions.length === 0) {
                    resultsEl.innerHTML = `<p class="text-center text-gray-400 py-8">${escapeHtml(query ? @json(__('No questions found matching your search')) : @json(__('The question bank for this subject is currently empty')))}</p>`;
                    return;
                }
                resultsEl.innerHTML = '';
                data.questions.forEach(q => {
                    const alreadyAdded = existingBankIds.has(String(q.id));
                    const div = document.createElement('div');
                    div.className = alreadyAdded
                        ? 'p-4 border border-emerald-200 bg-emerald-50/40 rounded-xl opacity-75 cursor-not-allowed'
                        : 'p-4 border border-gray-200 rounded-xl hover:border-indigo-300 hover:bg-indigo-50/30 cursor-pointer transition';
                    const answersHtml = q.answers.map(a =>
                        `<span class="inline-flex items-center gap-1 text-xs px-2 py-1 rounded-lg ${a.is_correct ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600'}">` +
                        `${a.is_correct ? '✓' : '○'} ${escapeHtml(String(a.text).substring(0, 40))}</span>`
                    ).join(' ');
                    const addedBadge = alreadyAdded
                        ? `<span class="inline-flex items-center text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 ms-2">${escapeHtml(@json(app()->getLocale() === 'ar' ? 'مُضاف بالفعل' : 'Already added'))}</span>`
                        : '';
                    div.innerHTML = `
                        <p class="font-medium text-slate-800 text-sm mb-2">${escapeHtml(String(q.question_text).substring(0, 200))}${addedBadge}</p>
                        <div class="flex flex-wrap gap-1">${answersHtml}</div>
                    `;
                    if (!alreadyAdded) {
                        div.addEventListener('click', () => addBankQuestionToForm(q));
                    }
                    resultsEl.appendChild(div);
                });
            })
            .catch((err) => {
                console.error(err);
                resultsEl.innerHTML = `<p class="text-center text-red-400 py-8">${escapeHtml(@json(__('Failed to load questions. Please check your connection or try again later.')))}</p>`;
            });
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeBankModal();
            }
        });

        function addBankQuestionToForm(bankQuestion) {
            const container = document.getElementById('questionsContainer');
            const qi = questionCount;

            // Build options HTML
            const isMultiple = bankQuestion.answers.filter(a => a.is_correct).length > 1;
            let optionsHtml = '';
            bankQuestion.answers.forEach((answer, optIdx) => {
                const checkedAttr = answer.is_correct ? 'checked' : '';
                const inputType = isMultiple ? 'checkbox' : 'radio';
                const inputName = isMultiple ? `questions[${qi}][correct_options][]` : `questions[${qi}][correct_option]`;
                
                optionsHtml += `
                    <div class="option-item flex items-center gap-3 sm:gap-4 bg-white dark:bg-slate-900 p-3 sm:p-2 rounded-[1.25rem] border border-slate-200 dark:border-slate-800 focus-within:border-emerald-500 focus-within:ring-4 focus-within:ring-emerald-500/10 transition-premium shadow-sm mb-3">
                        <div class="flex-shrink-0 ms-1 sm:ms-2 flex items-center justify-center h-full">
                            <input type="${inputType}" name="${inputName}" value="${optIdx}" ${checkedAttr} class="${isMultiple ? 'premium-checkbox' : 'premium-radio'}">
                        </div>
                        <input type="text" name="questions[${qi}][options][${optIdx}][text]" maxlength="500" required
                            value="${escapeAttr(answer.text)}"
                            class="flex-1 bg-transparent border-none px-4 py-5 text-sm sm:text-base font-medium text-slate-900 dark:text-white placeholder:text-slate-400 focus:ring-0"
                            placeholder="{{ __('Enter option text...') }}">
                        <button type="button" onclick="removeOption(this)" class="flex-shrink-0 p-3 text-slate-300 hover:text-rose-500 transition-premium">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                    </div>
                `;
            });

            const questionDiv = document.createElement('div');
            questionDiv.className = 'question-item border border-indigo-200 bg-indigo-50/30 rounded-lg p-4 space-y-4';
            questionDiv.innerHTML = `
                <div class="flex items-center justify-between">
                    <h3 class="font-medium text-gray-800">{{ __('Question') }} ${qi + 1}
                        <span class="text-xs bg-indigo-100 text-indigo-700 px-2 py-0.5 rounded-full ml-2">{{ __('From Bank') }}</span>
                    </h3>
                    <button type="button" onclick="removeQuestion(this)" class="text-red-600 hover:text-red-700">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                    </button>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <input type="hidden" data-role="bank-question-id" name="questions[${qi}][bank_question_id]" value="${bankQuestion.id}">
                    <div class="md:col-span-3">
                        <label class="block text-sm font-bold text-slate-700 mb-2">{{ __('Question Text') }}</label>
                        <textarea name="questions[${qi}][text]" maxlength="1000" required
                            class="w-full px-5 py-3 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-emerald-500"
                            rows="4">${escapeHtml(bankQuestion.question_text)}</textarea>
                    </div>
                    <div class="md:col-span-1">
                        <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Points') }}</label>
                        <input type="number" name="questions[${qi}][points]" required min="0.5" max="1000" step="0.5" value="${bankQuestion.points ?? 1}"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div class="md:col-span-4">
                        <div class="flex items-center justify-between p-3 bg-slate-50 dark:bg-slate-800/50 rounded-2xl border border-slate-200 dark:border-slate-800">
                            <span class="text-sm font-bold text-slate-700 dark:text-slate-300">{{ __('Allow Multiple Answers') }}</span>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="questions[${qi}][is_multiple]" value="1" ${isMultiple ? 'checked' : ''} onchange="toggleQuestionType(this)" class="sr-only peer">
                                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-emerald-500"></div>
                            </label>
                        </div>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Question Image (Optional)') }}</label>
                    ${bankQuestion.image_url ? `<div class="mb-3"><img src="${escapeAttr(String(bankQuestion.image_url))}" alt="Question image" class="max-h-56 rounded-lg border border-gray-200 object-contain"></div>` : ''}
                    <input type="hidden" data-role="existing-image" name="questions[${qi}][existing_image]" value="${escapeAttr(String(bankQuestion.image_path || ''))}">
                    <input type="file" name="questions[${qi}][image]" accept="image/*"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <p class="mt-2 text-xs text-gray-500">{{ __('PNG, JPG, WEBP up to 5MB.') }}</p>
                </div>
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="block text-sm font-bold text-slate-700">{{ __('Options (Select the correct answer)') }}</label>
                        <button type="button" onclick="addOption(this)" class="text-emerald-600 hover:text-emerald-700 font-bold text-sm flex items-center gap-1">
                            <i data-lucide="plus-circle" class="w-4 h-4"></i> {{ __('Add Option') }}
                        </button>
                    </div>
                    <div class="options-container">${optionsHtml}</div>
                </div>
            `;

            container.appendChild(questionDiv);
            refreshQuestionIndexes();
            lucide.createIcons();
            closeBankModal();
        }

        function escapeHtml(text) {
            const d = document.createElement('div');
            d.textContent = text;
            return d.innerHTML;
        }

        function escapeAttr(text) {
            return text.replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/'/g,'&#39;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
        }

        ['input', 'change'].forEach((eventName) => {
            document.getElementById('questionsContainer').addEventListener(eventName, function (event) {
                if (!event.target.matches('textarea[name*="[text]"], input[name*="[options]"][type="text"], input[type="radio"], input[type="checkbox"]')) {
                    return;
                }

                const questionItem = event.target.closest('.question-item');
                const bankQuestionInput = questionItem?.querySelector('input[data-role="bank-question-id"]');

                if (bankQuestionInput) {
                    bankQuestionInput.value = '';
                }
            });
        });
    </script>

    {{-- Question Bank Selection Modal --}}
    <div id="bankSelectModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" onclick="closeBankModal()"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl border border-gray-200 w-full max-w-3xl max-h-[85vh] flex flex-col">
            <div class="sticky top-0 bg-white border-b border-gray-200 px-6 py-4 rounded-t-2xl z-10">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-3">
                    <h2 class="text-xl font-bold text-gray-800">{{ __('Select from Question Bank') }}</h2>
                    <div class="w-full sm:w-auto">
                        <select id="bankUnitFilter" onchange="searchBankQuestions(document.getElementById('bankSearchInput').value)"
                                class="w-full sm:w-auto px-4 py-2.5 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="">{{ __('All Units') }}</option>
                            <option value="general">{{ __('General') }}</option>
                            <option value="" disabled>──────────</option>
                            @foreach($subject->units as $unit)
                                <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <input type="text" id="bankSearchInput"
                       placeholder="{{ __('Search questions...') }}"
                       class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500"
                       oninput="clearTimeout(bankSearchTimeout); bankSearchTimeout = setTimeout(() => searchBankQuestions(this.value), 300);">
            </div>
            <div id="bankSearchResults" class="flex-1 overflow-y-auto p-6 space-y-4 custom-scrollbar" style="max-height: 60vh;">
                <p class="text-center text-gray-400 py-12">{{ __('Search for questions or browse the bank') }}</p>
            </div>
            <div class="border-t border-slate-100 bg-slate-50/50 px-6 py-4 rounded-b-2xl text-center">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">{{ __('Click a question to add it to your quiz') }}</p>
            </div>
        </div>
    </div>

    <style>
        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #e2e8f0;
            border-radius: 10px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: #cbd5e1;
        }
        .dark .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #334155;
        }
    </style>
@endsection
