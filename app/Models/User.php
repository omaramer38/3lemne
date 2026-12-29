<?php

namespace App\Models;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'locale',
        'theme',
        'password',
        'role',
        'phone',
        'student_phone',
        'student_id',
        'address',
        'status',
        'plan_id',
        'max_students_override',
        'dismissed_announcement_id',
        'last_tutorial_dismissed_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        $clearTeacherFilterCache = static function (User $user): void {
            if ($user->role === 'teacher' || $user->getOriginal('role') === 'teacher') {
                Cache::forget('admin:teachers_filter_list');
            }
        };

        static::saved($clearTeacherFilterCache);
        static::deleted($clearTeacherFilterCache);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function student()
    {
        if ($this->role === 'student') {
            if ($this->student_id) {
                return $this->belongsTo(Student::class, 'student_id');
            }
            return $this->hasOne(Student::class, 'phone', 'student_phone');
        }

        return $this->hasOne(Student::class, 'user_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(Session::class);
    }

    public function getMaxStudentsLimit(): int
    {
        if ($this->max_students_override !== null) {
            return $this->max_students_override;
        }

        return $this->plan?->max_students ?? 0;
    }

    public function getTaughtStudentsCount(): int
    {
        $subjectStudentIds = \Illuminate\Support\Facades\DB::table('student_subjects')
            ->join('subjects', 'subjects.id', '=', 'student_subjects.subject_id')
            ->where('subjects.user_id', $this->id)
            ->pluck('student_subjects.student_id');

        return Student::where('user_id', $this->id)
            ->orWhereIn('id', $subjectStudentIds)
            ->distinct()
            ->count('id');
    }

    public function canAddMoreStudents(): bool
    {
        $limit = $this->getMaxStudentsLimit();
        if ($limit <= 0) {
            return false;
        }

        return $this->getTaughtStudentsCount() < $limit;
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function getStorageLimitBytes(): int
    {
        return $this->plan?->storage_limit_bytes ?? 0;
    }

    public function getUsedStorageBytes(): int
    {
        $subjectIds = $this->subjects()->pluck('id');

        $dbSum = (int) Material::whereIn('subject_id', $subjectIds)
            ->where('file_type', '!=', 'youtube_video')
            ->whereNotNull('file_size_bytes')
            ->sum('file_size_bytes');

        $legacyMaterials = Material::whereIn('subject_id', $subjectIds)
            ->where('file_type', '!=', 'youtube_video')
            ->whereNull('file_size_bytes')
            ->get();

        $legacySum = 0;
        foreach ($legacyMaterials as $material) {
            if (Storage::disk('public')->exists($material->file_path)) {
                $size = Storage::disk('public')->size($material->file_path);
                $material->updateQuietly(['file_size_bytes' => $size]);
                $legacySum += $size;
            }
        }

        return $dbSum + $legacySum;
    }

    public function getRemainingStorageBytes(): int
    {
        return max(0, $this->getStorageLimitBytes() - $this->getUsedStorageBytes());
    }

    public function canUploadBytes(int $bytes): bool
    {
        return $this->getRemainingStorageBytes() >= $bytes;
    }

    public function checkStudentLimit(): void
    {
        if (!$this->canAddMoreStudents()) {
            $limit = $this->getMaxStudentsLimit();
            $message = app()->getLocale() === 'ar'
                ? "لقد وصلت للحد الأقصى المسموح به من الطلاب لهذه الخطة (الحد: $limit طالب). فضلاً قم بترقية الخطة."
                : "You have reached the maximum student limit for this plan ($limit students). Please upgrade your plan.";
            
            throw \Illuminate\Validation\ValidationException::withMessages(['students' => $message]);
        }
    }

    public function checkStorageLimit(int $newFileBytes): void
    {
        if (!$this->canUploadBytes($newFileBytes)) {
            $remaining = number_format($this->getRemainingStorageBytes() / 1024 / 1024, 2);
            $message = app()->getLocale() === 'ar'
                ? "مساحة التخزين غير كافية. المساحة المتبقية: $remaining ميجابايت."
                : "Insufficient storage. Remaining space: $remaining MB.";
            
            throw \Illuminate\Validation\ValidationException::withMessages(['file' => $message]);
        }
    }
}
