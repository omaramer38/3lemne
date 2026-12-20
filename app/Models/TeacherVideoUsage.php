<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class TeacherVideoUsage extends Model
{
    protected $fillable = [
        'teacher_id',
        'period_month',
        'storage_bytes',
        'estimated_bandwidth_bytes',
        'bonus_bandwidth_gb',
        'playback_sessions_count',
    ];

    protected $casts = [
        'storage_bytes' => 'integer',
        'estimated_bandwidth_bytes' => 'integer',
        'bonus_bandwidth_gb' => 'decimal:2',
        'playback_sessions_count' => 'integer',
    ];

    public function effectiveBandwidthLimitBytes(float $planBandwidthGb): int
    {
        $totalGb = max(0, $planBandwidthGb) + max(0, (float) $this->bonus_bandwidth_gb);

        return (int) round($totalGb * 1024 * 1024 * 1024);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public static function currentPeriod(): string
    {
        return now()->format('Y-m');
    }

    public static function forTeacherCurrentMonth(int $teacherId): self
    {
        return static::firstOrCreate(
            ['teacher_id' => $teacherId, 'period_month' => static::currentPeriod()],
            ['storage_bytes' => 0, 'estimated_bandwidth_bytes' => 0, 'playback_sessions_count' => 0]
        );
    }

    public static function recordPlaybackAtomic(int $teacherId, int $estimatedBytes): void
    {
        $period = static::currentPeriod();
        static::firstOrCreate(
            ['teacher_id' => $teacherId, 'period_month' => $period],
            ['storage_bytes' => 0, 'estimated_bandwidth_bytes' => 0, 'playback_sessions_count' => 0]
        );

        static::where('teacher_id', $teacherId)
            ->where('period_month', $period)
            ->update([
                'estimated_bandwidth_bytes' => DB::raw('estimated_bandwidth_bytes + ' . max(0, $estimatedBytes)),
                'playback_sessions_count' => DB::raw('playback_sessions_count + 1'),
                'updated_at' => now(),
            ]);
    }
}
