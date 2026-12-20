<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class StudentPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->role === 'teacher' || $user->role === 'admin';
    }

    private function isTeacherOfStudent(User $user, Student $student): bool
    {
        return $user->isAdmin()
            || $user->id === $student->user_id
            || $student->subjects()->where('subjects.user_id', $user->id)->exists();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Student $student): bool
    {
        return $this->isTeacherOfStudent($user, $student);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->role === 'teacher';
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Student $student): bool
    {
        return $this->isTeacherOfStudent($user, $student);
    }

    /**
     * Determine whether the user can delete the model.
     * A teacher cannot globally delete a student who is also enrolled with other teachers.
     */
    public function delete(User $user, Student $student): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (!$this->isTeacherOfStudent($user, $student)) {
            return false;
        }

        return !$student->subjects()->where('subjects.user_id', '!=', $user->id)->exists();
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Student $student): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Student $student): bool
    {
        return false;
    }
}
