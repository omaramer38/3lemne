<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Group extends Model
{
    public const DEFAULT_MAX_STUDENTS = 100;
    public const DEFAULT_MAX_PER_SUBJECT = 50;

    protected $fillable = [
        'subject_id',
        'name',
    ];

    public static function maxStudents(): int
    {
        return max(1, (int) config('saas.max_students_per_group', self::DEFAULT_MAX_STUDENTS));
    }

    public static function maxGroupsPerSubject(): int
    {
        return max(1, (int) config('saas.max_groups_per_subject', self::DEFAULT_MAX_PER_SUBJECT));
    }

    public function hasCapacityFor(?int $excludeStudentId = null): bool
    {
        $query = $this->students();
        if ($excludeStudentId !== null) {
            $query->where('students.id', '!=', $excludeStudentId);
        }

        return $query->count() < self::maxStudents();
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'student_subjects', 'group_id', 'student_id')
                    ->withPivot('subject_id')
                    ->withTimestamps();
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(Session::class);
    }

    public function quizzes(): BelongsToMany
    {
        return $this->belongsToMany(Quiz::class, 'group_quiz')
                    ->withPivot('start_time', 'end_time')
                    ->withTimestamps();
    }

    public function playlists(): BelongsToMany
    {
        return $this->belongsToMany(Playlist::class, 'group_playlist');
    }

    public function assignments(): BelongsToMany
    {
        return $this->belongsToMany(Assignment::class, 'assignment_group')
                    ->withTimestamps();
    }
}
