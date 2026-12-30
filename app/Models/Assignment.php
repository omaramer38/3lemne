<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Assignment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'subject_id',
        'title',
        'description',
        'instructions',
        'attachment_path',
        'model_answer',
        'grading_mode',
        'structured_answer_key',
        'answer_format_hint',
        'start_time',
        'due_time',
        'total_points',
        'allowed_file_types',
        'max_file_size_mb',
        'requires_monthly_payment',
        'is_active',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'due_time' => 'datetime',
        'total_points' => 'decimal:2',
        'max_file_size_mb' => 'integer',
        'requires_monthly_payment' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        $flushCache = function (Assignment $assignment) {
            \Illuminate\Support\Facades\Cache::forget('admin:assignments_overview_stats:v1');
            if ($assignment->subject_id) {
                \App\Services\StudentPortalCache::forgetSubjectAssignments((int) $assignment->subject_id);
            }
        };

        static::saved($flushCache);
        static::deleted($flushCache);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'assignment_group');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    public function isOpen(): bool
    {
        $now = now();
        return $this->is_active && $now->gte($this->start_time) && $now->lte($this->due_time);
    }

    public function isUpcoming(): bool
    {
        return $this->is_active && now()->lt($this->start_time);
    }

    public function isClosed(): bool
    {
        return !$this->is_active || now()->gt($this->due_time);
    }

    public function canStudentSubmit(Student $student): bool
    {
        if (!$this->isOpen()) {
            return false;
        }

        if ($this->requires_monthly_payment && !$student->hasPaidForSubjectMonth($this->subject)) {
            return false;
        }

        return true;
    }

    public function submissionForStudent(int $studentId): ?AssignmentSubmission
    {
        return $this->submissions()->where('student_id', $studentId)->first();
    }

    public function getSubmissionStatusForStudent(int $studentId): string
    {
        $sub = $this->submissionForStudent($studentId);
        if ($sub) {
            return $sub->status;
        }

        if ($this->isClosed()) {
            return 'missed';
        }

        if ($this->isOpen()) {
            return 'pending';
        }

        return 'upcoming';
    }

    public function allowedExtensions(): array
    {
        return array_map('trim', explode(',', $this->allowed_file_types ?? 'pdf,doc,docx,jpg,jpeg,png'));
    }
}
