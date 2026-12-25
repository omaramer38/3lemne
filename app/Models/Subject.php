<?php

namespace App\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Subject extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'description',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(Session::class);
    }

    public function materials(): HasMany
    {
        return $this->hasMany(Material::class);
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'student_subjects')
            ->withPivot(['group_id', 'student_name', 'parents_phone'])
            ->withTimestamps();
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    public function bankQuestions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(StudentPayment::class);
    }

    public function playlistPayments(): HasMany
    {
        return $this->hasMany(PlaylistPayment::class);
    }

    public function groups(): HasMany
    {
        return $this->hasMany(Group::class);
    }

    public function playlists(): HasMany
    {
        return $this->hasMany(Playlist::class);
    }

    public function currentMonthProfit()
    {
        $start = now()->startOfMonth();
        $end = now()->endOfMonth();

        $monthlyPayments = $this->payments()
            ->whereBetween('paid_at', [$start, $end])
            ->sum('amount');

        $playlistPayments = $this->playlistPayments()
            ->whereBetween('paid_at', [$start, $end])
            ->sum('amount');

        return $monthlyPayments + $playlistPayments;
    }

    public function lastMonthProfit()
    {
        $lastMonth = now()->subMonth();
        $start = $lastMonth->copy()->startOfMonth();
        $end = $lastMonth->copy()->endOfMonth();

        $monthlyPayments = $this->payments()
            ->whereBetween('paid_at', [$start, $end])
            ->sum('amount');

        $playlistPayments = $this->playlistPayments()
            ->whereBetween('paid_at', [$start, $end])
            ->sum('amount');

        return $monthlyPayments + $playlistPayments;
    }
}
