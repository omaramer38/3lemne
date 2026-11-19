<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Session extends Model
{
    protected $table = 'user_sessions';

    protected $fillable = [
        'user_id',
        'subject_id',
        'group_id',
        'title',
        'description',
        'mode',
        'date',
        'time',
        'location',
        'duration',
        'schedule',
        'is_recurring',
        'recurrence_days',
        'recurrence_time',
        'recurrence_start_date',
        'recurrence_end_date',
        'session_link',
        'started_at',
        'ended_at',
        'status',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'date' => 'date',
        'time' => 'datetime:H:i',
        'schedule' => 'array',
        'is_recurring' => 'boolean',
        'recurrence_days' => 'array',
        'recurrence_start_date' => 'date',
        'recurrence_end_date' => 'date',
        'recurrence_time' => 'datetime:H:i',
    ];

    public function getDisplayModeAttribute(): string
    {
        return $this->mode ?: ($this->session_link ? 'online' : 'in_person');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }
}
