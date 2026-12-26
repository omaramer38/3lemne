<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use App\Models\Quiz;
use App\Models\Subject;
use App\Models\QuizAttempt;
use App\Models\QuizResponse;
use App\Services\QuestionBankService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class QuizController extends Controller
{
    private function validateConcurrencyLimit(array $validated, Subject $subject, ?Quiz $excludeQuiz = null)
    {
        if ($this->shouldBlockQuizSchedulingForSystemLoad()) {
            throw ValidationException::withMessages([
                'start_time' => __('System is currently under high load. Please schedule your quiz later to ensure stability.')
            ]);
        }

        // Only load active/upcoming quizzes belonging to THIS teacher (avoids loading all historical quizzes)
        $now = Carbon::now();
        $teacherQuizzesQuery = Quiz::where('user_id', Auth::id())
            ->where(function ($q) use ($now) {
                $q->where('end_time', '>', $now)
                    ->orWhereHas('groups', fn ($gq) => $gq->where('group_quiz.end_time', '>', $now));
            });

        if ($excludeQuiz) {
            $teacherQuizzesQuery->where('id', '!=', $excludeQuiz->id);
        }

        $existingQuizzes = $teacherQuizzesQuery->with('groups:id')->get();

        // Scope student counts strictly to relevant subjects and groups (no platform-wide full-table scans)
        $relevantSubjectIds = $existingQuizzes->pluck('subject_id')
            ->push($subject->id)
            ->unique()
            ->values()
            ->all();

        $relevantGroupIds = collect($validated['groups'] ?? [])
            ->pluck('group_id')
            ->merge($existingQuizzes->flatMap(fn ($q) => $q->groups->pluck('id')))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $groupStudentCounts = !empty($relevantGroupIds)
            ? DB::table('student_subjects')
                ->whereIn('group_id', $relevantGroupIds)
                ->selectRaw('group_id, count(*) as total')
                ->groupBy('group_id')
                ->pluck('total', 'group_id')
            : collect();

        $subjectStudentCounts = !empty($relevantSubjectIds)
            ? DB::table('student_subjects')
                ->whereIn('subject_id', $relevantSubjectIds)
                ->selectRaw('subject_id, count(*) as total')
                ->groupBy('subject_id')
                ->pluck('total', 'subject_id')
            : collect();

        $proposedSlots = [];
        if (!empty($validated['groups'])) {
            foreach ($validated['groups'] as $groupData) {
                $groupId = $groupData['group_id'];
                $proposedSlots[] = [
                    'start' => Carbon::parse($groupData['start_time']),
                    'end'   => Carbon::parse($groupData['end_time']),
                    'student_count' => (int) ($groupStudentCounts[$groupId] ?? 0),
                ];
            }
        } else {
            $proposedSlots[] = [
                'start' => Carbon::parse($validated['start_time']),
                'end'   => Carbon::parse($validated['end_time']),
                'student_count' => (int) ($subjectStudentCounts[$subject->id] ?? 0),
            ];
        }

        $teacherConcurrentLimit = 500;
        $platformConcurrentLimit = 800;

        foreach ($proposedSlots as $slot) {
            $slotStart = $slot['start'];
            $slotEnd   = $slot['end'];

            $overlappingStudentsCount = 0;

            foreach ($existingQuizzes as $quiz) {
                if ($quiz->groups->isNotEmpty()) {
                    foreach ($quiz->groups as $group) {
                        $gStart = Carbon::parse($group->pivot->start_time);
                        $gEnd   = Carbon::parse($group->pivot->end_time);
                        if ($gStart->lt($slotEnd) && $gEnd->gt($slotStart)) {
                            $overlappingStudentsCount += (int) ($groupStudentCounts[$group->id] ?? 0);
                        }
                    }
                } else {
                    $qStart = Carbon::parse($quiz->start_time);
                    $qEnd   = Carbon::parse($quiz->end_time);
                    if ($qStart->lt($slotEnd) && $qEnd->gt($slotStart)) {
                        $overlappingStudentsCount += (int) ($subjectStudentCounts[$quiz->subject_id] ?? 0);
                    }
                }
            }

            if (($overlappingStudentsCount + $slot['student_count']) > $teacherConcurrentLimit) {
                throw ValidationException::withMessages([
                    'start_time' => __('Sorry, the quiz cannot be added at this time because your concurrent students exceed the allowed limit (500 students). Please choose another time.')
                ]);
            }

            // Platform-wide concurrent limit across both regular quizzes and group-specific schedules
            $globalSubjectIds = DB::table('quizzes')
                ->where('start_time', '<', $slotEnd)
                ->where('end_time', '>', $slotStart)
                ->when($excludeQuiz, fn ($q) => $q->where('id', '!=', $excludeQuiz->id))
                ->whereNotExists(function ($sub) {
                    $sub->select(DB::raw(1))
                        ->from('group_quiz')
                        ->whereColumn('group_quiz.quiz_id', 'quizzes.id');
                })
                ->pluck('subject_id');

            $globalGroupIds = DB::table('group_quiz')
                ->where('start_time', '<', $slotEnd)
                ->where('end_time', '>', $slotStart)
                ->when($excludeQuiz, fn ($q) => $q->where('quiz_id', '!=', $excludeQuiz->id))
                ->pluck('group_id');

            $globalActiveStudents = 0;
            if ($globalSubjectIds->isNotEmpty() || $globalGroupIds->isNotEmpty()) {
                $globalActiveStudents = DB::table('student_subjects')
                    ->where(function ($q) use ($globalSubjectIds, $globalGroupIds) {
                        if ($globalSubjectIds->isNotEmpty()) {
                            $q->whereIn('subject_id', $globalSubjectIds);
                        }
                        if ($globalGroupIds->isNotEmpty()) {
                            $q->orWhereIn('group_id', $globalGroupIds);
                        }
                    })
                    ->count();
            }

            if (($globalActiveStudents + $slot['student_count']) > $platformConcurrentLimit) {
                throw ValidationException::withMessages([
                    'start_time' => __('Too many active students expected platform-wide at this time (> 800). Please schedule your quiz later.')
                ]);
            }
        }
    }

    private function shouldBlockQuizSchedulingForSystemLoad(): bool
    {
        if (!app()->isProduction()) {
            return false;
        }

        $status = app(\App\Services\SystemLoadMonitor::class)->getSystemLoadStatus();

        return $status === \App\Services\SystemLoadMonitor::STATUS_CRITICAL;
    }

    private function validateQuiz(Request $request, Subject $subject): array
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'start_time' => 'required|date_format:Y-m-d\TH:i',
            'end_time' => 'required|date_format:Y-m-d\TH:i|after:start_time',
            'duration_minutes' => 'required|integer|min:1|max:480',
            'questions' => 'required|array|min:1|max:100',
            'questions.*.type' => 'nullable|string|in:multiple_choice,essay',
            'questions.*.bank_question_id' => [
                'nullable',
                'integer',
                Rule::exists('questions', 'id')->where(fn ($query) => $query->where('subject_id', $subject->id)),
            ],
            'questions.*.text' => 'required|string|max:1000',
            'questions.*.model_answer' => 'nullable|string|max:5000',
            'questions.*.points' => 'required|numeric|min:0.5|max:1000',
            'questions.*.image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:max_width=4000,max_height=4000',
            'questions.*.existing_image' => 'nullable|string|max:255',
            'questions.*.options' => 'nullable|array|max:6',
            'questions.*.options.*.text' => 'nullable|string|max:500',
            'questions.*.correct_option' => 'nullable|integer|min:0|max:5',
            'questions.*.correct_options' => 'nullable|array|max:6',
            'questions.*.correct_options.*' => 'integer|min:0|max:5',
            'groups' => 'nullable|array|max:50',
            'groups.*.group_id' => [
                'required',
                'distinct',
                Rule::exists('groups', 'id')->where(fn ($query) => $query->where('subject_id', $subject->id)),
            ],
            'groups.*.start_time' => 'required|date_format:Y-m-d\TH:i',
            'groups.*.end_time' => 'required|date_format:Y-m-d\TH:i|after:groups.*.start_time',
        ], [
            'title.required' => __('يرجى إدخال عنوان الكويز.'),
            'start_time.required' => __('يرجى تحديد وقت بدء الكويز.'),
            'end_time.required' => __('يرجى تحديد وقت نهاية الكويز.'),
            'end_time.after' => __('وقت نهاية الكويز يجب أن يكون بعد وقت البدء.'),
            'duration_minutes.required' => __('يرجى تحديد مدة الكويز بالدقائق.'),
            'duration_minutes.min' => __('مدة الكويز يجب أن تكون دقيقة واحدة على الأقل.'),
            'questions.required' => __('يجب إضافة سؤال واحد على الأقل للكويز.'),
            'questions.min' => __('يجب إضافة سؤال واحد على الأقل للكويز.'),
            'questions.max' => __('الحد الأقصى لعدد الأسئلة في الاختبار الواحد هو 100 سؤال.'),
            'questions.*.text.required' => __('نص السؤال مطلوب.'),
            'questions.*.points.required' => __('درجة السؤال مطلوبة.'),
            'questions.*.points.min' => __('درجة السؤال يجب أن تكون 0.5 على الأقل.'),
            'questions.*.points.max' => __('درجة السؤال يجب ألا تتجاوز 1000.'),
        ]);

        $validator->after(function ($validator) use ($request) {
            $duration = (int) $request->input('duration_minutes', 0);
            $startRaw = $request->input('start_time');
            $endRaw = $request->input('end_time');
            if ($duration > 0 && $startRaw && $endRaw) {
                try {
                    $windowMinutes = Carbon::parse($startRaw)->diffInMinutes(Carbon::parse($endRaw), false);
                    if ($windowMinutes > 0 && $duration > $windowMinutes) {
                        $validator->errors()->add('duration_minutes', __('مدة الاختبار لا يمكن أن تكون أطول من الفترة الزمنية بين وقت البدء والانتهاء.'));
                    }
                } catch (\Throwable) {
                    // Format errors already handled above
                }
            }

            if ($duration > 0) {
                foreach ((array) $request->input('groups', []) as $gIdx => $groupSlot) {
                    $gStart = $groupSlot['start_time'] ?? null;
                    $gEnd = $groupSlot['end_time'] ?? null;
                    if (!$gStart || !$gEnd) {
                        continue;
                    }
                    try {
                        $gWindowMinutes = Carbon::parse($gStart)->diffInMinutes(Carbon::parse($gEnd), false);
                        if ($gWindowMinutes > 0 && $duration > $gWindowMinutes) {
                            $validator->errors()->add("groups.{$gIdx}.end_time", __('مدة الاختبار أطول من الفترة الزمنية المحددة لهذه المجموعة.'));
                        }
                    } catch (\Throwable) {
                        // Format errors already handled above
                    }
                }
            }

            $questions = $request->input('questions', []);
            foreach ($questions as $idx => $q) {
                $qNumber = $idx + 1;
                $type = $q['type'] ?? 'multiple_choice';

                if ($type === 'multiple_choice') {
                    $options = $q['options'] ?? [];
                    if (!is_array($options) || count($options) < 2 || count($options) > 6) {
                        $validator->errors()->add("questions.{$idx}.options", __("السؤال رقم {$qNumber}: يجب أن يحتوي على خيارين إلى 6 خيارات."));
                    } else {
                        foreach ($options as $optIdx => $opt) {
                            if (empty(trim($opt['text'] ?? ''))) {
                                $validator->errors()->add("questions.{$idx}.options.{$optIdx}.text", __("السؤال رقم {$qNumber}: نص الخيار رقم " . ($optIdx + 1) . " مطلوب."));
                            }
                        }
                    }

                    $hasSingle = isset($q['correct_option']) && is_numeric($q['correct_option']);
                    $hasMultiple = isset($q['correct_options']) && is_array($q['correct_options']) && count($q['correct_options']) > 0;
                    if (!$hasSingle && !$hasMultiple) {
                        $validator->errors()->add("questions.{$idx}.correct_option", __("السؤال رقم {$qNumber}: يرجى تحديد الإجابة الصحيحة بالنقر على الدائرة أو المربع بجانب الخيار."));
                    }
                } elseif ($type === 'essay') {
                    if (empty(trim($q['model_answer'] ?? ''))) {
                        $validator->errors()->add("questions.{$idx}.model_answer", __("السؤال رقم {$qNumber}: الإجابة النموذجية مطلوبة ليتمكن الذكاء الاصطناعي من تصحيح إجابات الطلاب."));
                    }
                }
            }
        });

        $validated = $validator->validate();

        // Strip options for essay questions to ensure clean data
        foreach ($validated['questions'] as $idx => $qData) {
            if (($qData['type'] ?? 'multiple_choice') === 'essay') {
                $validated['questions'][$idx]['options'] = [];
            }
        }

        $validated['start_time'] = str_replace('T', ' ', $validated['start_time']);
        $validated['end_time'] = str_replace('T', ' ', $validated['end_time']);

        return $validated;
    }

    public function __construct(
        private readonly QuestionBankService $questionBankService
    ) {
        $this->middleware('auth');
        $this->middleware('role:teacher');
    }

    public function index(Request $request, Subject $subject)
    {
        $this->authorize('view', $subject);

        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');
        $now = Carbon::now();

        $quizzesQuery = $subject->quizzes()
            ->with('groups:id,name')
            ->withCount([
                'questions',
                'attempts',
                'attempts as completed_attempts_count' => fn ($q) => $q
                    ->where('is_completed', true)
                    ->where('status', '!=', 'absent'),
            ]);

        if ($search !== '') {
            $safe = addcslashes($search, '%_\\');
            $quizzesQuery->where(function ($q) use ($safe) {
                $q->where('title', 'like', "%{$safe}%")
                    ->orWhere('description', 'like', "%{$safe}%");
            });
        }

        if ($status === 'upcoming') {
            $quizzesQuery->where(function ($q) use ($now) {
                $q->where(function ($sub) use ($now) {
                    $sub->doesntHave('groups')->where('start_time', '>', $now);
                })->orWhere(function ($sub) use ($now) {
                    $sub->whereHas('groups')
                        ->whereDoesntHave('groups', fn ($gq) => $gq->where('group_quiz.start_time', '<=', $now));
                });
            });
        } elseif ($status === 'live') {
            $quizzesQuery->where(function ($q) use ($now) {
                $q->where(function ($sub) use ($now) {
                    $sub->doesntHave('groups')
                        ->where('start_time', '<=', $now)
                        ->where('end_time', '>=', $now);
                })->orWhereHas('groups', fn ($gq) => $gq
                    ->where('group_quiz.start_time', '<=', $now)
                    ->where('group_quiz.end_time', '>=', $now));
            });
        } elseif ($status === 'ended') {
            $quizzesQuery->where(function ($q) use ($now) {
                $q->where(function ($sub) use ($now) {
                    $sub->doesntHave('groups')->where('end_time', '<', $now);
                })->orWhere(function ($sub) use ($now) {
                    $sub->whereHas('groups')
                        ->whereDoesntHave('groups', fn ($gq) => $gq->where('group_quiz.end_time', '>=', $now));
                });
            });
        }

        $quizzes = $quizzesQuery->latest()->paginate(10)->withQueryString();

        return view('quizzes.index', compact('subject', 'quizzes', 'search', 'status'));
    }

    public function create(Subject $subject)
    {
        $this->authorize('update', $subject);
        $subject->loadMissing(['units:id,subject_id,name', 'groups:id,subject_id,name']);
        return view('quizzes.create', compact('subject'));
    }

    public function store(Request $request, Subject $subject)
    {
        $this->authorize('update', $subject);

        $validated = $this->validateQuiz($request, $subject);
        $this->validateConcurrencyLimit($validated, $subject);

        $uploadedImagePaths = [];

        try {
            $quiz = DB::transaction(function () use ($request, $subject, $validated, &$uploadedImagePaths) {
                $quiz = $subject->quizzes()->create([
                    'user_id'          => Auth::id(),
                    'title'            => $validated['title'],
                    'description'      => $validated['description'] ?? null,
                    'start_time'       => $validated['start_time'],
                    'end_time'         => $validated['end_time'],
                    'duration_minutes' => $validated['duration_minutes'],
                    'total_score'      => collect($validated['questions'])->sum('points'),
                ]);

                foreach ($validated['questions'] as $order => $questionData) {
                    $savedImage = $this->storeQuizQuestion($request, $subject, $quiz, $questionData, $order, true);
                    if ($savedImage && str_starts_with($savedImage, "quizzes/{$quiz->id}/questions/")) {
                        $uploadedImagePaths[] = $savedImage;
                    }
                }

                $groupSyncData = [];
                if (!empty($validated['groups'])) {
                    foreach ($validated['groups'] as $groupSetting) {
                        $groupSyncData[$groupSetting['group_id']] = [
                            'start_time' => str_replace('T', ' ', $groupSetting['start_time']),
                            'end_time' => str_replace('T', ' ', $groupSetting['end_time']),
                        ];
                    }
                }
                $quiz->groups()->sync($groupSyncData);

                return $quiz;
            });
        } catch (\Throwable $e) {
            if (!empty($uploadedImagePaths)) {
                Storage::disk('public')->delete($uploadedImagePaths);
            }
            throw $e;
        }

        return redirect()->route('quizzes.show', [$subject, $quiz])
            ->with('success', __('Quiz created successfully!'));
    }

    public function show(Subject $subject, Quiz $quiz)
    {
        $this->authorize('view', $subject);
        $this->authorize('view', $quiz);
        abort_unless((int) $quiz->subject_id === (int) $subject->id, 404);

        $quiz->load(['questions.options', 'groups']);
        $questionsCount = $quiz->questions->count();
        $totalAttemptsCount = $quiz->attempts()->count();

        $attempts = $quiz->attempts()
            ->with('student:id,full_name')
            ->latest('started_at')
            ->paginate(20)
            ->withQueryString();

        $studentIds = $attempts->pluck('student_id')->filter()->unique()->values()->all();
        $studentNameOverrides = !empty($studentIds)
            ? DB::table('student_subjects')
                ->where('subject_id', $subject->id)
                ->whereIn('student_id', $studentIds)
                ->whereNotNull('student_name')
                ->where('student_name', '!=', '')
                ->pluck('student_name', 'student_id')
            : collect();

        return view('quizzes.show', compact(
            'subject',
            'quiz',
            'questionsCount',
            'totalAttemptsCount',
            'attempts',
            'studentNameOverrides'
        ));
    }

    public function edit(Subject $subject, Quiz $quiz)
    {
        $this->authorize('view', $subject);
        $this->authorize('update', $quiz);
        abort_unless((int) $quiz->subject_id === (int) $subject->id, 404);

        if ($quiz->attempts()->exists()) {
            return redirect()
                ->route('quizzes.index', $subject)
                ->with('error', app()->getLocale() === 'ar'
                    ? 'لا يمكن تعديل هذا الاختبار بعد وجود محاولات للطلاب حفاظًا على دقة الدرجات.'
                    : __('This quiz cannot be edited because students have already attempted it.'));
        }

        $subject->loadMissing(['units:id,subject_id,name', 'groups:id,subject_id,name']);
        $quiz->load(['questions.options', 'groups']);
        return view('quizzes.edit', compact('subject', 'quiz'));
    }

    public function update(Request $request, Subject $subject, Quiz $quiz)
    {
        $this->authorize('update', $quiz);
        abort_unless((int) $quiz->subject_id === (int) $subject->id, 404);

        if ($quiz->attempts()->exists()) {
            return redirect()
                ->route('quizzes.index', $subject)
                ->with('error', app()->getLocale() === 'ar'
                    ? 'لا يمكن تعديل هذا الاختبار بعد وجود محاولات للطلاب حفاظًا على دقة الدرجات.'
                    : __('This quiz cannot be edited because students have already attempted it.'));
        }

        $validated = $this->validateQuiz($request, $subject);
        $this->validateConcurrencyLimit($validated, $subject, $quiz);
        $oldImagePaths = $quiz->questions()
            ->whereNotNull('image_path')
            ->pluck('image_path')
            ->all();
        $retainedImagePaths = [];
        $newlyUploadedPaths = [];

        try {
            DB::transaction(function () use ($request, $subject, $quiz, $validated, &$retainedImagePaths, &$newlyUploadedPaths) {
                $quiz->update([
                    'title'            => $validated['title'],
                    'description'      => $validated['description'] ?? null,
                    'start_time'       => $validated['start_time'],
                    'end_time'         => $validated['end_time'],
                    'duration_minutes' => $validated['duration_minutes'],
                    'total_score'      => collect($validated['questions'])->sum('points'),
                ]);

                $quiz->bankQuestions()->detach();
                $quiz->questions()->delete();

                foreach ($validated['questions'] as $order => $questionData) {
                    $hasNewFile = $request->hasFile("questions.{$order}.image");
                    $imagePath = $this->storeQuizQuestion($request, $subject, $quiz, $questionData, $order, true);

                    if ($imagePath) {
                        $retainedImagePaths[] = $imagePath;
                        if ($hasNewFile) {
                            $newlyUploadedPaths[] = $imagePath;
                        }
                    }
                }

                $groupSyncData = [];
                if (!empty($validated['groups'])) {
                    foreach ($validated['groups'] as $groupSetting) {
                        $groupSyncData[$groupSetting['group_id']] = [
                            'start_time' => str_replace('T', ' ', $groupSetting['start_time']),
                            'end_time' => str_replace('T', ' ', $groupSetting['end_time']),
                        ];
                    }
                }
                $quiz->groups()->sync($groupSyncData);
            });
        } catch (\Throwable $e) {
            if (!empty($newlyUploadedPaths)) {
                Storage::disk('public')->delete($newlyUploadedPaths);
            }
            throw $e;
        }

        $obsoleteImages = array_filter(
            array_diff($oldImagePaths, $retainedImagePaths),
            fn ($path) => str_starts_with($path, "quizzes/{$quiz->id}/questions/")
        );
        if (!empty($obsoleteImages)) {
            Storage::disk('public')->delete(array_values($obsoleteImages));
        }

        return redirect()->route('quizzes.show', [$subject, $quiz])
            ->with('success', __('Quiz updated successfully!'));
    }

    public function destroy(Subject $subject, Quiz $quiz)
    {
        $this->authorize('delete', $quiz);
        abort_unless((int) $quiz->subject_id === (int) $subject->id, 404);

        $imagePaths = $quiz->questions()
            ->whereNotNull('image_path')
            ->pluck('image_path')
            ->filter(fn ($path) => str_starts_with($path, "quizzes/{$quiz->id}/questions/"))
            ->values()
            ->all();

        $quiz->delete();

        if (!empty($imagePaths)) {
            Storage::disk('public')->delete($imagePaths);
        }

        return redirect()->route('quizzes.index', $subject)
            ->with('success', __('Quiz deleted successfully!'));
    }

    public function results(Subject $subject, Quiz $quiz)
    {
        $this->authorize('view', $subject);
        $this->authorize('view', $quiz);
        abort_unless((int) $quiz->subject_id === (int) $subject->id, 404);

        $quiz->loadMissing('groups')->loadCount('questions');
        $attemptsQuery = $quiz->attempts()
            ->with([
                'student:id,full_name,phone,parents_phone',
                'student.subjects' => fn ($q) => $q->where('subjects.id', $subject->id),
            ])
            ->where('is_completed', true);

        $search = trim((string) request('search'));
        $status = request('status', 'all');
        $groupId = request('group_id');
        $scoreBelow = request('score_below');
        $scoreAbove = request('score_above');

        if ($search !== '') {
            $safe = addcslashes($search, '%_\\');
            $attemptsQuery->where(function ($outer) use ($subject, $safe) {
                $outer->whereHas('student.subjects', function ($sq) use ($subject, $safe) {
                    $sq->where('subjects.id', $subject->id)
                        ->where(function ($pq) use ($safe) {
                            $pq->where('student_subjects.student_name', 'like', "%{$safe}%")
                                ->orWhere('student_subjects.parents_phone', 'like', "%{$safe}%");
                        });
                })->orWhereHas('student', function ($query) use ($safe) {
                    $query->where('phone', 'like', "%{$safe}%")
                        ->orWhere('full_name', 'like', "%{$safe}%");
                });
            });
        }

        if ($status === 'entered') {
            $attemptsQuery->where('status', '!=', 'absent');
        } elseif ($status === 'missed') {
            $attemptsQuery->where('status', 'absent');
        } elseif ($status === 'submitted') {
            $attemptsQuery->where('status', 'submitted');
        } elseif ($status === 'timed_out') {
            $attemptsQuery->where('status', 'timed_out');
        }

        if ($groupId !== null && $groupId !== '') {
            $attemptsQuery->whereHas('student.subjects', function ($query) use ($subject, $groupId) {
                $query->whereKey($subject->id)
                    ->where('student_subjects.group_id', $groupId);
            });
        }

        if ($scoreBelow !== null && $scoreBelow !== '') {
            $attemptsQuery->where('score', '<=', (float) $scoreBelow);
        }

        if ($scoreAbove !== null && $scoreAbove !== '') {
            $attemptsQuery->where('score', '>=', (float) $scoreAbove);
        }

        // Compute global statistics across ALL matching completed non-absent attempts (1 SQL query)
        $statsRow = (clone $attemptsQuery)
            ->where('status', '!=', 'absent')
            ->selectRaw('COUNT(*) as total_count, AVG(score) as avg_score, MAX(score) as max_score, MIN(score) as min_score')
            ->first();

        $quizStats = (object) [
            'total_attempts' => (int) ($statsRow->total_count ?? 0),
            'avg_score' => (float) ($statsRow->avg_score ?? 0),
            'highest_score' => (float) ($statsRow->max_score ?? 0),
            'lowest_score' => (float) ($statsRow->min_score ?? 0),
        ];

        $attempts = $attemptsQuery
            ->orderBy('score', 'desc')
            ->paginate(20)
            ->withQueryString();

        // Precompute correct answers count for ONLY the 20 paginated rows (zero N+1!)
        $quiz->loadMissing('questions.options');
        $attempts->getCollection()->load([
            'responses',
            'responses.option:id,quiz_question_id,is_correct',
        ]);
        $correctCountsByAttempt = [];
        foreach ($attempts->getCollection() as $attemptItem) {
            $attemptItem->setRelation('quiz', $quiz);
            $correctCountsByAttempt[$attemptItem->id] = $attemptItem->getCorrectAnswersCount();
        }

        $availableGroups = $quiz->groups->isNotEmpty()
            ? $quiz->groups->sortBy('name')->values()
            : $subject->groups()->orderBy('name')->get();
        $availableGroupsById = $availableGroups->keyBy('id');

        $certificateTemplates = \App\Models\CertificateTemplate::where('user_id', Auth::id())
            ->where(fn ($q) => $q->where('subject_id', $subject->id)->orWhereNull('subject_id'))
            ->orderBy('title')
            ->get(['id', 'title', 'subject_id']);

        // Single-query score snapshot for live certificate eligibility preview (no N+1, highest score per student)
        $quizScoreSnapshot = $quiz->attempts()
            ->where('is_completed', true)
            ->where('status', '!=', 'absent')
            ->whereNotNull('score')
            ->orderByDesc('score')
            ->get(['student_id', 'score'])
            ->unique('student_id')
            ->values()
            ->map(fn ($a) => [
                'student_id' => (int) $a->student_id,
                'score' => (float) $a->score,
            ]);

        // Single-query map of already-issued certificates scoped strictly to students in this quiz
        $snapshotStudentIds = $quizScoreSnapshot->pluck('student_id')->all();
        $templateIds = $certificateTemplates->pluck('id')->all();
        $existingCerts = (!empty($snapshotStudentIds) && !empty($templateIds))
            ? \App\Models\StudentCertificate::where('teacher_id', Auth::id())
                ->where('subject_id', $subject->id)
                ->whereIn('certificate_template_id', $templateIds)
                ->whereIn('student_id', $snapshotStudentIds)
                ->get(['certificate_template_id', 'student_id'])
            : collect();

        $issuedCertsByTemplate = $existingCerts
            ->groupBy('certificate_template_id')
            ->map(fn ($rows) => $rows->pluck('student_id')->map(fn ($id) => (int) $id)->unique()->values()->all())
            ->all();

        $issuedStudentIdsSet = array_flip(
            $existingCerts->pluck('student_id')->map(fn ($id) => (int) $id)->unique()->all()
        );

        return view('quizzes.results', compact(
            'subject',
            'quiz',
            'attempts',
            'quizStats',
            'correctCountsByAttempt',
            'availableGroups',
            'availableGroupsById',
            'certificateTemplates',
            'quizScoreSnapshot',
            'issuedCertsByTemplate',
            'issuedStudentIdsSet'
        ));
    }

    public function analysis(Subject $subject, Quiz $quiz)
    {
        $this->authorize('view', $subject);
        $this->authorize('view', $quiz);
        abort_unless((int) $quiz->subject_id === (int) $subject->id, 404);

        $quiz->loadMissing('groups:id,name');
        $availableGroups = $quiz->groups->isNotEmpty()
            ? $quiz->groups->sortBy('name')->values()
            : $subject->groups()->orderBy('name')->get(['id', 'name']);

        // Strictly validate group_id (prevents array type crash & cross-subject group IDOR)
        $rawGroupId = request('group_id');
        $groupId = null;
        if (is_scalar($rawGroupId) && ctype_digit((string) $rawGroupId)) {
            $candidate = (int) $rawGroupId;
            if ($availableGroups->contains('id', $candidate)) {
                $groupId = $candidate;
            }
        }

        // Short TTL cache (works identically on Hostinger database/file cache & VPS Redis)
        $cacheKey = "quiz_analysis:{$quiz->id}:group:" . ($groupId ?? 'all');
        $cacheTtl = ($quiz->end_time && $quiz->end_time->isPast()) ? 120 : 20;

        $analysisPayload = Cache::remember($cacheKey, $cacheTtl, function () use ($subject, $quiz, $groupId) {
            $questions = $quiz->questions()
                ->with('options:id,quiz_question_id,option_text,is_correct')
                ->orderBy('question_order')
                ->get();

            $applyEligibleAttemptScope = function ($query) use ($subject, $quiz, $groupId) {
                $query->where('quiz_attempts.quiz_id', $quiz->id)
                    ->where('quiz_attempts.is_completed', true)
                    ->where('quiz_attempts.status', '!=', 'absent');

                if ($groupId !== null) {
                    $query->join('student_subjects as ss_filter', function ($join) use ($subject, $groupId) {
                        $join->on('ss_filter.student_id', '=', 'quiz_attempts.student_id')
                            ->where('ss_filter.subject_id', $subject->id)
                            ->where('ss_filter.group_id', $groupId);
                    });
                }
            };

            $totalParticipantsQuery = DB::table('quiz_attempts');
            $applyEligibleAttemptScope($totalParticipantsQuery);
            $totalParticipants = (int) $totalParticipantsQuery->distinct()->count('quiz_attempts.id');

            // 1. SQL-aggregated MCQ option counts via JOIN (zero whereIn ID lists, zero Eloquent hydration)
            $optionCountsQuery = DB::table('quiz_responses')
                ->join('quiz_attempts', 'quiz_attempts.id', '=', 'quiz_responses.quiz_attempt_id')
                ->whereNotNull('quiz_responses.quiz_option_id');
            $applyEligibleAttemptScope($optionCountsQuery);

            $optionCountMap = $optionCountsQuery
                ->groupBy('quiz_responses.quiz_question_id', 'quiz_responses.quiz_option_id')
                ->selectRaw('quiz_responses.quiz_question_id, quiz_responses.quiz_option_id, COUNT(DISTINCT quiz_responses.quiz_attempt_id) as pick_count')
                ->get()
                ->mapWithKeys(fn ($row) => [$row->quiz_question_id . ':' . $row->quiz_option_id => (int) $row->pick_count]);

            // 2. SQL-aggregated Essay stats (avg score + responses + correct >= 50%)
            $essayQuestionIds = $questions
                ->filter(fn ($q) => ($q->type ?? 'multiple_choice') === 'essay')
                ->pluck('id')
                ->all();

            $essayStatsMap = collect();
            if (!empty($essayQuestionIds)) {
                $essayQuery = DB::table('quiz_responses')
                    ->join('quiz_attempts', 'quiz_attempts.id', '=', 'quiz_responses.quiz_attempt_id')
                    ->whereIn('quiz_responses.quiz_question_id', $essayQuestionIds);
                $applyEligibleAttemptScope($essayQuery);

                $essayStatsMap = $essayQuery
                    ->groupBy('quiz_responses.quiz_question_id')
                    ->selectRaw('quiz_responses.quiz_question_id, COUNT(DISTINCT quiz_responses.quiz_attempt_id) as total_resp, AVG(quiz_responses.score) as avg_score')
                    ->get()
                    ->keyBy('quiz_question_id');
            }

            // 3. Lightweight stdClass tuples ONLY for MCQ exact-match scoring (supports multi-select!)
            $mcqQuestionIds = $questions
                ->filter(fn ($q) => ($q->type ?? 'multiple_choice') !== 'essay')
                ->pluck('id')
                ->all();

            $mcqSelectionsByQuestion = [];
            if (!empty($mcqQuestionIds)) {
                $mcqRowsQuery = DB::table('quiz_responses')
                    ->join('quiz_attempts', 'quiz_attempts.id', '=', 'quiz_responses.quiz_attempt_id')
                    ->whereIn('quiz_responses.quiz_question_id', $mcqQuestionIds)
                    ->whereNotNull('quiz_responses.quiz_option_id');
                $applyEligibleAttemptScope($mcqRowsQuery);

                foreach ($mcqRowsQuery->select('quiz_responses.quiz_question_id', 'quiz_responses.quiz_attempt_id', 'quiz_responses.quiz_option_id')->cursor() as $row) {
                    $mcqSelectionsByQuestion[$row->quiz_question_id][$row->quiz_attempt_id][] = (int) $row->quiz_option_id;
                }
            }

            // Essay pass counts (score >= 50% of question points) via lightweight cursor
            $essayScoresByQuestion = [];
            if (!empty($essayQuestionIds)) {
                $essayScoreQuery = DB::table('quiz_responses')
                    ->join('quiz_attempts', 'quiz_attempts.id', '=', 'quiz_responses.quiz_attempt_id')
                    ->whereIn('quiz_responses.quiz_question_id', $essayQuestionIds);
                $applyEligibleAttemptScope($essayScoreQuery);

                foreach ($essayScoreQuery->select('quiz_responses.quiz_question_id', 'quiz_responses.quiz_attempt_id', 'quiz_responses.score')->cursor() as $row) {
                    $essayScoresByQuestion[$row->quiz_question_id][$row->quiz_attempt_id] = $row->score !== null ? (float) $row->score : null;
                }
            }

            $questionsData = $questions->map(function ($question) use ($optionCountMap, $mcqSelectionsByQuestion, $essayStatsMap, $essayScoresByQuestion, $totalParticipants) {
                $isEssay = ($question->type ?? 'multiple_choice') === 'essay';
                $points = (float) $question->points;

                if ($isEssay) {
                    $stat = $essayStatsMap->get($question->id);
                    $scores = $essayScoresByQuestion[$question->id] ?? [];
                    $totalResponses = count($scores);
                    $correctCount = 0;
                    $incorrectCount = 0;
                    $pendingCount = 0;

                    foreach ($scores as $scoreVal) {
                        if ($scoreVal === null) {
                            $pendingCount++;
                        } elseif ($points > 0 && $scoreVal >= ($points * 0.5)) {
                            $correctCount++;
                        } else {
                            $incorrectCount++;
                        }
                    }

                    return (object) [
                        'id' => $question->id,
                        'type' => 'essay',
                        'text' => $question->question_text,
                        'image_path' => $question->image_path,
                        'points' => $points,
                        'correct_count' => $correctCount,
                        'incorrect_count' => $incorrectCount,
                        'pending_count' => $pendingCount,
                        'unanswered_count' => max($totalParticipants - $totalResponses, 0),
                        'avg_score' => $stat?->avg_score !== null ? (float) $stat->avg_score : null,
                        'options_stats' => collect(),
                        'total_responses' => $totalResponses,
                    ];
                }

                $correctOptionIds = $question->options
                    ->where('is_correct', true)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->sort()
                    ->values()
                    ->all();

                $attemptSelections = $mcqSelectionsByQuestion[$question->id] ?? [];
                $correctAttemptsCount = 0;
                $incorrectAttemptsCount = 0;

                foreach ($attemptSelections as $selectedIds) {
                    $selectedIds = array_values(array_unique($selectedIds));
                    sort($selectedIds);
                    if (!empty($correctOptionIds) && $selectedIds === $correctOptionIds) {
                        $correctAttemptsCount++;
                    } else {
                        $incorrectAttemptsCount++;
                    }
                }

                $totalResponses = count($attemptSelections);

                $optionsStats = $question->options->map(function ($option) use ($question, $optionCountMap) {
                    return (object) [
                        'text' => $option->option_text,
                        'is_correct' => (bool) $option->is_correct,
                        'count' => $optionCountMap->get($question->id . ':' . $option->id, 0),
                    ];
                });

                return (object) [
                    'id' => $question->id,
                    'type' => 'multiple_choice',
                    'text' => $question->question_text,
                    'image_path' => $question->image_path,
                    'points' => $points,
                    'correct_count' => $correctAttemptsCount,
                    'incorrect_count' => $incorrectAttemptsCount,
                    'pending_count' => 0,
                    'unanswered_count' => max($totalParticipants - $totalResponses, 0),
                    'avg_score' => null,
                    'options_stats' => $optionsStats,
                    'total_responses' => $totalResponses,
                ];
            });

            return [
                'questionsData' => $questionsData,
                'totalParticipants' => $totalParticipants,
            ];
        });

        $questionsData = $analysisPayload['questionsData'];
        $totalParticipants = $analysisPayload['totalParticipants'];

        return view('quizzes.analysis', compact('subject', 'quiz', 'questionsData', 'totalParticipants', 'availableGroups', 'groupId'));
    }

    public function showAttempt(Subject $subject, Quiz $quiz, QuizAttempt $attempt)
    {
        $this->authorize('view', $subject);
        $this->authorize('view', $quiz);
        abort_unless((int) $quiz->subject_id === (int) $subject->id, 404);
        abort_unless((int) $attempt->quiz_id === (int) $quiz->id, 404);

        $attempt->load([
            'student:id,full_name,phone,parents_phone',
            'student.subjects' => fn ($q) => $q->where('subjects.id', $subject->id)->select('subjects.id'),
            'responses',
        ]);
        $questions = $attempt->randomizedQuestions();
        $responses = $attempt->responses->groupBy('quiz_question_id');

        return view('quizzes.attempt_details', compact('subject', 'quiz', 'attempt', 'questions', 'responses'));
    }

    private function processImage(UploadedFile $file, string $path): string
    {
        // Security: detect MIME type from actual file bytes, not the user-supplied extension.
        // Laravel's 'image|mimes:...' rule already validated this, but we re-verify defensively.
        $mimeType = $file->getMimeType();
        $tempPath = $file->getRealPath();

        // Build a GD resource using the function that matches the real MIME type.
        // We guard every call with function_exists() so the code works even when GD
        // is compiled without WebP support or is absent altogether.
        $image = false;
        if ($mimeType === 'image/jpeg' && function_exists('imagecreatefromjpeg')) {
            $image = @imagecreatefromjpeg($tempPath);
        } elseif ($mimeType === 'image/png' && function_exists('imagecreatefrompng')) {
            $image = @imagecreatefrompng($tempPath);
        } elseif ($mimeType === 'image/webp' && function_exists('imagecreatefromwebp')) {
            $image = @imagecreatefromwebp($tempPath);
        }

        // GD could not load the image (extension missing or corrupt file).
        // Store the original as-is; Laravel's validation already confirmed it is a safe image.
        if (!$image) {
            $ext = match ($mimeType) {
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
                default      => 'jpg',
            };
            return Storage::disk('public')->putFileAs($path, $file, uniqid() . '.' . $ext);
        }

        // Resize proportionally if wider than 1200 px.
        $origWidth  = imagesx($image);
        $origHeight = imagesy($image);
        $maxWidth   = 1200;

        if ($origWidth > $maxWidth) {
            $newWidth  = $maxWidth;
            $newHeight = (int) round($origHeight * ($maxWidth / $origWidth));
            $canvas    = imagecreatetruecolor($newWidth, $newHeight);

            // Preserve alpha transparency (required for PNG and WebP).
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
            imagefill($canvas, 0, 0, $transparent);

            imagecopyresampled($canvas, $image, 0, 0, 0, 0, $newWidth, $newHeight, $origWidth, $origHeight);
            imagedestroy($image);
            $image = $canvas;
        }

        // Attempt WebP encoding first (best size/quality ratio).
        if (function_exists('imagewebp')) {
            $filename = uniqid() . '.webp';
            $fullPath = "{$path}/{$filename}";

            ob_start();
            $ok      = imagewebp($image, null, 80);
            $content = ob_get_clean();

            if ($ok && $content !== '' && $content !== false) {
                imagedestroy($image);
                Storage::disk('public')->put($fullPath, $content);
                return $fullPath;
            }
        }

        // Fall back to JPEG at 85% quality (works on all GD builds).
        $filename = uniqid() . '.jpg';
        $fullPath = "{$path}/{$filename}";

        ob_start();
        $ok      = imagejpeg($image, null, 85);
        $content = ob_get_clean();
        imagedestroy($image);

        if ($ok && $content !== '' && $content !== false) {
            Storage::disk('public')->put($fullPath, $content);
            return $fullPath;
        }

        // Final safety net: store the original file untouched.
        $ext = match ($mimeType) {
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            default      => 'jpg',
        };
        return Storage::disk('public')->putFileAs($path, $file, uniqid() . '.' . $ext);
    }

    private function storeQuizQuestion(
        Request $request,
        Subject $subject,
        Quiz $quiz,
        array $questionData,
        int $order,
        bool $allowExistingImage
    ): ?string {
        $file = $request->file("questions.{$order}.image");
        $imagePath = null;

        if ($file) {
            $imagePath = $this->processImage($file, "quizzes/{$quiz->id}/questions");
        } elseif ($allowExistingImage && !empty($questionData['existing_image'])) {
            $existing = (string) $questionData['existing_image'];
            $safeQuizPrefix = "quizzes/{$quiz->id}/questions/";
            $safeBankPrefix = "questions/{$subject->id}/";
            if (!str_contains($existing, '..') && (str_starts_with($existing, $safeQuizPrefix) || str_starts_with($existing, $safeBankPrefix))) {
                $imagePath = $existing;
            }
        }

        $type = $questionData['type'] ?? 'multiple_choice';
        $modelAnswer = $questionData['model_answer'] ?? null;
        $bankQuestion = null;

        if ($type === 'essay') {
            if (!empty($questionData['bank_question_id'])) {
                $bankQuestion = \App\Models\Question::where('subject_id', $subject->id)
                    ->findOrFail($questionData['bank_question_id']);
            } else {
                $bankQuestion = $this->questionBankService->createQuestionIfNotExists(
                    $subject->id,
                    $questionData['text'],
                    [],
                    Auth::id(),
                    null,
                    $questionData['points'],
                    $imagePath,
                    'essay',
                    $modelAnswer
                );
            }

            $question = $quiz->questions()->create([
                'question_id'    => $bankQuestion->id,
                'question_text'  => $bankQuestion->question_text,
                'type'           => 'essay',
                'model_answer'   => $modelAnswer,
                'points'         => $questionData['points'],
                'image_path'     => $imagePath,
                'question_order' => $order,
            ]);

            $quiz->bankQuestions()->syncWithoutDetaching([$bankQuestion->id]);

            return $imagePath;
        }

        if (!empty($questionData['bank_question_id'])) {
            $bankQuestion = \App\Models\Question::with('answers')
                ->where('subject_id', $subject->id)
                ->findOrFail($questionData['bank_question_id']);
        } else {
            $bankAnswers = collect($questionData['options'] ?? [])
                ->map(function ($optionText, $optionOrder) use ($questionData) {
                    $isCorrect = false;
                    if (!empty($questionData['correct_options']) && is_array($questionData['correct_options'])) {
                        $normalizedCorrect = array_map('strval', $questionData['correct_options']);
                        $isCorrect = in_array((string) $optionOrder, $normalizedCorrect, true);
                    } else {
                        $isCorrect = (int) $optionOrder === (int) ($questionData['correct_option'] ?? -1);
                    }

                    return [
                        'text'       => $optionText['text'],
                        'is_correct' => $isCorrect,
                    ];
                })
                ->values()
                ->all();

            $bankQuestion = $this->questionBankService->createQuestionIfNotExists(
                $subject->id,
                $questionData['text'],
                $bankAnswers,
                Auth::id(),
                null,
                $questionData['points'],
                $imagePath,
                'multiple_choice'
            );
        }

        $question = $quiz->questions()->create([
            'question_id'    => $bankQuestion->id,
            'question_text'  => $bankQuestion->question_text,
            'type'           => 'multiple_choice',
            'model_answer'   => null,
            'points'         => $questionData['points'],
            'image_path'     => $imagePath,
            'question_order' => $order,
        ]);

        foreach ($bankQuestion->answers as $optionOrder => $answer) {
            $question->options()->create([
                'option_text'   => $answer->answer_text,
                'is_correct'    => $answer->is_correct,
                'option_order'  => $optionOrder,
            ]);
        }

        $quiz->bankQuestions()->syncWithoutDetaching([$bankQuestion->id]);

        return $imagePath;
    }

    public function overrideEssayGrade(Request $request, Subject $subject, Quiz $quiz, QuizAttempt $attempt, QuizResponse $response)
    {
        $this->authorize('view', $subject);
        $this->authorize('view', $quiz);
        abort_unless((int) $quiz->subject_id === (int) $subject->id, 404);

        if ((int) $attempt->quiz_id !== (int) $quiz->id || (int) $response->quiz_attempt_id !== (int) $attempt->id) {
            abort(404);
        }

        $question = $response->question;
        $maxPoints = $question ? (float) $question->points : 100;

        $validated = $request->validate([
            'score' => "required|numeric|min:0|max:{$maxPoints}",
            'ai_feedback' => 'nullable|string|max:1000',
        ]);

        $response->update([
            'score' => $validated['score'],
            'ai_feedback' => $validated['ai_feedback'] ?? $response->ai_feedback,
            'is_manually_graded' => true,
            'graded_at' => now(),
        ]);

        $attempt->recalculateAndSave();

        // Invalidate cached analysis immediately so manual essay grading reflects right away
        Cache::forget("quiz_analysis:{$quiz->id}:group:all");
        $groupIdsForCache = $subject->groups()->pluck('id');
        foreach ($groupIdsForCache as $gid) {
            Cache::forget("quiz_analysis:{$quiz->id}:group:{$gid}");
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('Essay grade updated successfully.'),
                'score' => $response->score,
                'total_score' => $attempt->score,
            ]);
        }

        return back()->with('success', __('Essay grade updated successfully.'));
    }
}
