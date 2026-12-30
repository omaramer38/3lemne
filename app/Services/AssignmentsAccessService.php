<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Subject;

/**
 * Controls global and per-teacher pilot access for the Assignments feature.
 * Backed by permanently cached Setting::get() — zero DB load per request.
 */
class AssignmentsAccessService
{
    public const MODE_DISABLED = 'disabled';
    public const MODE_PILOT = 'pilot';
    public const MODE_ENABLED = 'enabled';

    public const MODES = [
        self::MODE_DISABLED,
        self::MODE_PILOT,
        self::MODE_ENABLED,
    ];

    public const SETTING_MODE = 'assignments_access_mode';
    public const SETTING_PILOT_IDS = 'assignments_pilot_teacher_ids';

    public static function mode(): string
    {
        // Fail-closed by default so assignments stay off until admin enables globally or selects pilot teachers.
        $mode = (string) Setting::get(self::SETTING_MODE, self::MODE_DISABLED);

        return in_array($mode, self::MODES, true) ? $mode : self::MODE_DISABLED;
    }

    /**
     * @return array<int>
     */
    public static function pilotTeacherIds(): array
    {
        $raw = (string) Setting::get(self::SETTING_PILOT_IDS, '[]');
        $decoded = json_decode($raw, true);

        if (! is_array($decoded)) {
            return [];
        }

        return collect($decoded)
            ->filter(fn ($id) => is_numeric($id) && (int) $id > 0)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    public static function canTeacherUse(?int $teacherId): bool
    {
        if (! $teacherId || $teacherId <= 0) {
            return false;
        }

        return match (self::mode()) {
            self::MODE_ENABLED => true,
            self::MODE_PILOT => in_array((int) $teacherId, self::pilotTeacherIds(), true),
            default => false,
        };
    }

    public static function canSubjectUse(?Subject $subject): bool
    {
        if (! $subject) {
            return false;
        }

        return self::canTeacherUse((int) $subject->user_id);
    }

    /**
     * @param  array<int>  $pilotTeacherIds
     */
    public static function saveSettings(string $mode, array $pilotTeacherIds): void
    {
        $safeMode = in_array($mode, self::MODES, true) ? $mode : self::MODE_DISABLED;
        $safeIds = collect($pilotTeacherIds)
            ->filter(fn ($id) => is_numeric($id) && (int) $id > 0)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        Setting::set(self::SETTING_MODE, $safeMode, 'assignments');
        Setting::set(self::SETTING_PILOT_IDS, json_encode($safeIds), 'assignments');
    }
}
