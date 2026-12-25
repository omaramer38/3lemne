<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Subject;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;

class QuestionBankService
{
    /**
     * Normalize text for consistent hashing.
     * Lowercases, trims, and removes extra whitespace.
     */
    public function normalizeText(string $text): string
    {
        $text = mb_strtolower(trim($text));
        $text = preg_replace('/\s+/', ' ', $text);

        return $text;
    }

    /**
     * Generate a SHA-256 hash of the normalized question text.
     */
    public function generateHash(string $questionText): string
    {
        return hash('sha256', $this->normalizeText($questionText));
    }

    /**
     * Create a question in the bank if it doesn't already exist.
     * Returns the existing or newly created question.
     *
     * @param  int    $subjectId
     * @param  string $questionText
     * @param  array  $answers  [['text' => '...', 'is_correct' => bool], ...]
     * @param  int    $createdBy  Teacher user ID
     * @return Question
     */
    public function createQuestionIfNotExists(
        int $subjectId,
        string $questionText,
        array $answers,
        int $createdBy,
        ?int $unitId = null,
        float|int|string|null $points = null,
        ?string $imagePath = null,
        string $type = 'multiple_choice',
        ?string $modelAnswer = null
    ): Question {
        $hash = $this->generateHash($questionText);

        $existing = Question::where('subject_id', $subjectId)
            ->where('question_hash', $hash)
            ->with('answers')
            ->first();

        if ($existing) {
            $updates = [];
            if ($points !== null && $points !== '') {
                $updates['points'] = (float) $points;
            }
            if ($imagePath !== null) {
                $updates['image_path'] = $imagePath;
            }
            if ($type !== null) {
                $updates['type'] = $type;
            }
            if ($modelAnswer !== null) {
                $updates['model_answer'] = $modelAnswer;
            }
            if (!empty($updates)) {
                $existing->update($updates);
            }

            return $existing;
        }

        try {
            return DB::transaction(function () use ($subjectId, $questionText, $hash, $answers, $createdBy, $unitId, $points, $imagePath, $type, $modelAnswer) {
                $question = Question::create([
                    'subject_id'    => $subjectId,
                    'unit_id'       => $unitId,
                    'question_hash' => $hash,
                    'question_text' => $questionText,
                    'type'          => $type,
                    'model_answer'  => $modelAnswer,
                    'image_path'    => $imagePath,
                    'points'        => $points !== null && $points !== '' ? (float) $points : null,
                    'created_by'    => $createdBy,
                ]);

                foreach ($answers as $answer) {
                    $question->answers()->create([
                        'answer_text' => $answer['text'],
                        'is_correct'  => (bool) ($answer['is_correct'] ?? false),
                    ]);
                }

                $this->invalidateCache($subjectId, $unitId);

                return $question->load('answers');
            });
        } catch (QueryException $e) {
            $existing = Question::where('subject_id', $subjectId)
                ->where('question_hash', $hash)
                ->with('answers')
                ->first();

            if ($existing) {
                return $existing;
            }

            throw $e;
        }
    }

    /**
     * Update an existing question and its answers.
     */
    public function updateQuestion(Question $question, string $questionText, array $answers, ?int $unitId = null, float|int|string|null $points = null, ?string $imagePath = null): Question
    {
        return DB::transaction(function () use ($question, $questionText, $answers, $unitId, $points, $imagePath) {
            $hash = $this->generateHash($questionText);
            
            $payload = [
                'question_text' => $questionText,
                'question_hash' => $hash,
                'unit_id'       => $unitId,
                'points'        => $points !== null && $points !== '' ? (float) $points : null,
            ];

            if ($imagePath !== null) {
                $payload['image_path'] = $imagePath;
            }

            $question->update($payload);

            $question->answers()->delete();
            foreach ($answers as $answer) {
                $question->answers()->create([
                    'answer_text' => $answer['text'],
                    'is_correct'  => (bool) ($answer['is_correct'] ?? false),
                ]);
            }

            $this->invalidateCache($question->subject_id, $unitId);

            return $question->load('answers');
        });
    }

    /**
     * Search questions in a subject's question bank.
     *
     * @param  int         $subjectId
     * @param  string|null $search
     * @param  int         $perPage
     * @return LengthAwarePaginator
     */
    public function searchQuestions(int $subjectId, ?string $search = null, int $perPage = 20, int|string|null $unitId = null): LengthAwarePaginator
    {
        $query = Question::where('subject_id', $subjectId)
            ->with(['answers', 'creator:id,name', 'unit:id,name'])
            ->latest();

        if ($unitId === 'general') {
            $query->whereNull('unit_id');
        } elseif ($unitId !== null && $unitId !== '') {
            $query->where('unit_id', $unitId);
        }

        if ($search && trim($search) !== '') {
            $safe = addcslashes(trim($search), '%_\\');
            $query->where('question_text', 'like', "%{$safe}%");
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Get questions for a subject (API-optimized, with optional caching).
     *
     * @param  int         $subjectId
     * @param  string|null $search
     * @param  int         $limit
     * @return \Illuminate\Support\Collection
     */
    public function getQuestionsForApi(int $subjectId, ?string $search = null, int $limit = 50, int|string|null $unitId = null)
    {
        $cacheKey = "question_bank:{$subjectId}:recent" . ($unitId ? ":unit:{$unitId}" : '');

        // If no search, try cache
        if (!$search) {
            try {
                return Cache::remember(
                    $cacheKey,
                    300, // 5 minutes
                    fn () => Question::query()
                        ->select(['id', 'subject_id', 'question_text', 'image_path', 'created_at', 'unit_id', 'points'])
                        ->where('subject_id', $subjectId)
                        ->when($unitId === 'general', fn ($query) => $query->whereNull('unit_id'))
                        ->when($unitId !== null && $unitId !== '' && $unitId !== 'general', fn ($query) => $query->where('unit_id', $unitId))
                        ->with('answers:id,question_id,answer_text,is_correct')
                        ->latest()
                        ->limit($limit)
                        ->get()
                );
            } catch (\Exception $e) {
                // Redis/DB fail-safe: fall through to DB
                report($e);
            }
        }

        $query = Question::query()
            ->select(['id', 'subject_id', 'question_text', 'image_path', 'created_at', 'unit_id', 'points'])
            ->where('subject_id', $subjectId)
            ->when($unitId === 'general', fn ($query) => $query->whereNull('unit_id'))
            ->when($unitId !== null && $unitId !== '' && $unitId !== 'general', fn ($query) => $query->where('unit_id', $unitId))
            ->with('answers:id,question_id,answer_text,is_correct')
            ->latest();

        if ($search && trim($search) !== '') {
            $safe = addcslashes(trim($search), '%_\\');
            $query->where('question_text', 'like', "%{$safe}%");
        }

        return $query->limit($limit)->get();
    }

    /**
     * Attach bank questions to a quiz by creating quiz_questions + quiz_options entries.
     * Returns the created quiz question IDs.
     *
     * @param  \App\Models\Quiz $quiz
     * @param  array            $questionIds  Bank question IDs
     * @param  int              $startOrder   Starting order index
     * @param  float            $defaultPoints
     * @return array Created QuizQuestion IDs
     */
    public function attachToQuiz(Quiz $quiz, array $questionIds, int $startOrder = 0, float $defaultPoints = 0.0): array
    {
        $questions = Question::with('answers')
            ->where('subject_id', $quiz->subject_id)
            ->whereIn('id', $questionIds)
            ->get();

        $createdIds = [];

        foreach ($questions as $index => $question) {
            $quizQuestion = $quiz->questions()->create([
                'question_id'    => $question->id,
                'question_text'  => $question->question_text,
                'image_path'     => $question->image_path,
                'points'         => $question->points ?? $defaultPoints,
                'question_order' => $startOrder + $index,
            ]);

            foreach ($question->answers as $optionOrder => $answer) {
                $quizQuestion->options()->create([
                    'option_text'  => $answer->answer_text,
                    'is_correct'   => $answer->is_correct,
                    'option_order' => $optionOrder,
                ]);
            }

            $quiz->bankQuestions()->syncWithoutDetaching([$question->id]);
            $createdIds[] = $quizQuestion->id;
        }

        return $createdIds;
    }

    /**
     * Get questions for a subject for PDF export (bounded + optionally filtered by unit).
     *
     * @param  int             $subjectId
     * @param  int|string|null $unitId
     * @param  int             $limit
     * @return \Illuminate\Support\Collection
     */
    public function getAllQuestionsForExport(int $subjectId, int|string|null $unitId = null, int $limit = 500)
    {
        $query = Question::where('subject_id', $subjectId)
            ->with(['answers', 'unit:id,name'])
            ->when($unitId === 'general', fn ($q) => $q->whereNull('unit_id'))
            ->when(is_int($unitId), fn ($q) => $q->where('unit_id', $unitId))
            ->orderBy('unit_id')
            ->orderBy('created_at', 'asc');

        return $query->limit(max(1, min($limit, 500)))->get();
    }

    /**
     * Delete a question from the bank (only if not used in any quiz with attempts).
     *
     * @param  Question $question
     * @return bool
     */
    public function deleteQuestion(Question $question): bool
    {
        // Check if any quiz using this question has attempts
        $hasAttempts = $question->quizQuestions()
            ->whereHas('quiz.attempts')
            ->exists();

        if ($hasAttempts) {
            return false;
        }

        if ($question->image_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($question->image_path)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($question->image_path);
        }

        $subjectId = $question->subject_id;
        $unitId = $question->unit_id;
        $question->delete();
        $this->invalidateCache($subjectId, $unitId);

        return true;
    }

    /**
     * Invalidate cached question bank data for a subject.
     */
    private function invalidateCache(int $subjectId, int|string|null $unitId = null): void
    {
        try {
            // Always clear the "All Units" cache
            Cache::forget("question_bank:{$subjectId}:recent");
            
            // If a specific unit was changed, clear its cache too
            if ($unitId) {
                Cache::forget("question_bank:{$subjectId}:recent:unit:{$unitId}");
            }
            
            // Also clear "general" if it might be affected
            Cache::forget("question_bank:{$subjectId}:recent:unit:general");
        } catch (\Exception $e) {
            // Redis fail-safe: silently continue
        }
    }
}
