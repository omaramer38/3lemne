<?php

namespace App\Policies;

use App\Models\Question;
use App\Models\Subject;
use App\Models\User;

class QuestionBankPolicy
{
    /**
     * Teacher can view question bank for subjects they own.
     */
    public function viewBank(User $user, Subject $subject): bool
    {
        return $user->id === $subject->user_id || $user->role === 'admin';
    }

    /**
     * Teacher can add questions to subjects they own.
     */
    public function create(User $user, Subject $subject): bool
    {
        return $user->id === $subject->user_id;
    }

    /**
     * Teacher can update questions they created, in subjects they own.
     */
    public function update(User $user, Question $question): bool
    {
        return $user->id === $question->subject->user_id;
    }

    /**
     * Teacher can delete questions they created, in subjects they own.
     */
    public function delete(User $user, Question $question): bool
    {
        return $user->id === $question->subject->user_id;
    }

    /**
     * Teacher can export question bank for subjects they own.
     */
    public function export(User $user, Subject $subject): bool
    {
        return $user->id === $subject->user_id || $user->role === 'admin';
    }
}
