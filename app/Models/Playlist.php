<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class Playlist extends Model
{
    public const DEFAULT_MAX_PER_SUBJECT = 100;

    protected $fillable = [
        'subject_id',
        'name',
        'description',
        'price',
        'access_scope',
        'requires_payment',
        'is_active',
    ];

    public static function maxPerSubject(): int
    {
        return max(1, (int) config('saas.max_playlists_per_subject', self::DEFAULT_MAX_PER_SUBJECT));
    }

    protected $casts = [
        'price' => 'integer',
        'requires_payment' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        $clearAdminCount = static fn () => Cache::forget('admin:playlists_total_count');

        static::created($clearAdminCount);
        static::deleted($clearAdminCount);
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function materials()
    {
        return $this->hasMany(Material::class);
    }

    public function groups()
    {
        return $this->belongsToMany(Group::class, 'group_playlist');
    }

    public function students()
    {
        return $this->belongsToMany(Student::class, 'playlist_student')
            ->withPivot('has_paid')
            ->withTimestamps();
    }

    public function payments()
    {
        return $this->hasMany(PlaylistPayment::class);
    }

    public function views()
    {
        return $this->hasManyThrough(VideoView::class, Material::class, 'playlist_id', 'material_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes (Reusable & Fast)
    |--------------------------------------------------------------------------
    */

    // بلاي ليست متاحة لطالب معين
    public function scopeAccessibleByStudent(Builder $query, Student $student): Builder
    {
        return $query->where(function ($q) use ($student) {

            $q->where('access_scope', 'all')

                ->orWhere(function ($q) use ($student) {
                    $q->where('access_scope', 'groups')
                      ->whereHas('groups', function ($q) use ($student) {
                          $q->where('groups.id', $student->group_id);
                      });
                })

                ->orWhere(function ($q) use ($student) {
                    $q->where('access_scope', 'students')
                      ->whereHas('students', function ($q) use ($student) {
                          $q->where('students.id', $student->id);
                      });
                });

        });
    }

    /*
    |--------------------------------------------------------------------------
    | Core Logic (High Performance)
    |--------------------------------------------------------------------------
    */

    // يرجع Query مش Collection (أسرع)
    public function eligibleStudentsQuery(): Builder
    {
        return match ($this->access_scope) {

            'groups' => Student::query()
                ->whereExists(function ($query) {
                    $query->select(DB::raw(1))
                        ->from('student_subjects')
                        ->whereColumn('student_subjects.student_id', 'students.id')
                        ->where('student_subjects.subject_id', $this->subject_id)
                        ->whereIn('student_subjects.group_id', function ($sub) {
                            $sub->select('group_id')
                                ->from('group_playlist')
                                ->where('playlist_id', $this->id);
                        });
                }),

            'students' => $this->students()->getQuery(),

            'all' => $this->subject->students()->getQuery(),

            default => Student::query()->whereRaw('1 = 0'),
        };
    }

    // لو عايز Collection
    public function eligibleStudents()
    {
        return $this->eligibleStudentsQuery()->get();
    }

    public function eligibleStudentsCount(): int
    {
        return $this->eligibleStudentsQuery()
            ->select('students.id')
            ->distinct()
            ->count('students.id');
    }

    /*
    |--------------------------------------------------------------------------
    | Payment Logic
    |--------------------------------------------------------------------------
    */

    // الطلبة اللي دفعوا
    public function paidStudents()
    {
        return $this->students()->wherePivot('has_paid', true);
    }

    // هل الطالب يقدر يدخل؟
    public function canAccess(Student $student): bool
    {
        // check access scope
        $hasAccess = match ($this->access_scope) {
            'all' => true,

            'groups' => $this->groups()
                ->where('groups.id', $student->group_id)
                ->exists(),

            'students' => $this->students()
                ->where('students.id', $student->id)
                ->exists(),

            default => false,
        };

        if (!$hasAccess) {
            return false;
        }

        // check payment
        if ($this->requires_payment) {
            return $this->students()
                ->where('students.id', $student->id)
                ->wherePivot('has_paid', true)
                ->exists();
        }

        return true;
    }
}
