<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class AssignmentSubmission extends Model
{
    use HasFactory;

    protected $fillable = [
        'assignment_id',
        'student_id',
        'file_path',
        'original_filename',
        'file_type',
        'file_size_kb',
        'student_answers',
        'structured_result',
        'is_file_deleted',
        'submitted_at',
        'status',
        'score',
        'ai_feedback',
        'teacher_feedback',
        'is_manually_graded',
        'graded_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'graded_at' => 'datetime',
        'score' => 'decimal:2',
        'is_file_deleted' => 'boolean',
        'is_manually_graded' => 'boolean',
        'file_size_kb' => 'integer',
        'structured_result' => 'array',
    ];

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function hasFile(): bool
    {
        return !$this->is_file_deleted && !empty($this->file_path) && Storage::disk('public')->exists($this->file_path);
    }

    public function isGraded(): bool
    {
        return in_array($this->status, ['graded', 'missed']) && $this->score !== null;
    }

    /**
     * Delete physical file from storage to free up disk space while keeping grades and feedback.
     */
    public function deletePhysicalFile(): bool
    {
        if ($this->file_path && Storage::disk('public')->exists($this->file_path)) {
            Storage::disk('public')->delete($this->file_path);
        }

        return $this->update([
            'is_file_deleted' => true,
            'file_path' => null,
        ]);
    }
}
