<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Authenticatable
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'full_name',
        'phone',
        'parents_phone',
        'password',
        'locale',
        'theme',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password' => 'hashed',
    ];

    protected static function booted(): void
    {
        $clearAdminCount = static fn () => Cache::forget('admin:students_total_count');

        static::created($clearAdminCount);
        static::deleted($clearAdminCount);
        static::restored($clearAdminCount);
        static::forceDeleted($clearAdminCount);
    }

    public function getNameAttribute(): string
    {
        return (string) $this->full_name;
    }

    public function getRoleAttribute(): string
    {
        return 'student';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'student_subjects')
            ->withPivot(['group_id', 'student_name', 'parents_phone'])
            ->withTimestamps();
    }

    public function quizAttempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function assignmentSubmissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(StudentPayment::class);
    }

    public function playlistPayments(): HasMany
    {
        return $this->hasMany(PlaylistPayment::class);
    }

    public function playlists(): BelongsToMany
    {
        return $this->belongsToMany(Playlist::class, 'playlist_student')
            ->withPivot('has_paid')
            ->withTimestamps();
    }

    public function videoViews(): HasMany
    {
        return $this->hasMany(VideoView::class);
    }

    /**
     * Check enrollment — uses already-loaded relation to avoid a DB query
     * when subjects have been eager-loaded by the controller.
     */
    public function isEnrolledInSubject(Subject $subject): bool
    {
        if ($this->relationLoaded('subjects')) {
            return $this->subjects->contains('id', $subject->id);
        }

        return $this->subjects()->whereKey($subject->id)->exists();
    }

    /**
     * In-memory cache keyed by subject+month so that multiple calls
     * within the same request (e.g. canAccessPlaylist loop) hit the DB only once.
     */
    private array $paidMonthCache = [];

    public function hasPaidForSubjectMonth(Subject $subject, ?Carbon $date = null): bool
    {
        $date ??= now();
        $cacheKey = $subject->id . ':' . $date->format('Y-m');

        if (!array_key_exists($cacheKey, $this->paidMonthCache)) {
            $this->paidMonthCache[$cacheKey] = $this->payments()
                ->where('subject_id', $subject->id)
                ->where('type', 'monthly')
                ->whereNotNull('paid_at')
                ->whereYear('paid_at', $date->year)
                ->whereMonth('paid_at', $date->month)
                ->exists();
        }

        return $this->paidMonthCache[$cacheKey];
    }

    public function canAccessPlaylist(Playlist $playlist): bool
    {
        $playlist->loadMissing(['subject', 'groups:id', 'students:id']);

        if (!$playlist->is_active || !$this->isEnrolledInSubject($playlist->subject)) {
            return false;
        }

        if ($playlist->access_scope === 'groups') {
            if ($this->relationLoaded('subjects')) {
                $studentGroup = $this->subjects->firstWhere('id', $playlist->subject_id)?->pivot?->group_id;
            } else {
                $studentGroup = $this->subjects()
                    ->whereKey($playlist->subject_id)
                    ->first()?->pivot?->group_id;
            }

            if (!$studentGroup || !$playlist->groups->contains('id', $studentGroup)) {
                return false;
            }
        } elseif ($playlist->access_scope === 'students' && !$playlist->students->contains('id', $this->id)) {
            return false;
        }

        if ($playlist->requires_payment) {
            if ($playlist->relationLoaded('students')) {
                $enrolled = $playlist->students->firstWhere('id', $this->id);
                return (bool) ($enrolled?->pivot?->has_paid ?? false);
            }

            return $playlist->students()
                ->where('student_id', $this->id)
                ->wherePivot('has_paid', true)
                ->exists();
        }

        return $this->hasPaidForSubjectMonth($playlist->subject);
    }

    public function canWatchMaterial(Material $material): bool
    {
        $material->loadMissing(['subject', 'playlist']);

        if (!$material->is_active || !$this->isEnrolledInSubject($material->subject)) {
            return false;
        }

        if ($material->isBunnyVideo() && $material->video_status !== 'ready') {
            return false;
        }

        if ($material->playlist) {
            return $this->canAccessPlaylist($material->playlist);
        }

        return $this->hasPaidForSubjectMonth($material->subject);
    }
}
