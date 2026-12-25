<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Models\Session;
use App\Models\TeacherScheduleSeenItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class TeacherScheduleController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:teacher');
    }

    public function index(Request $request)
    {
        $weekOffset = max(-52, min(52, (int) $request->integer('week', 0)));
        $weekStart = now()->startOfWeek(Carbon::SATURDAY)->addWeeks($weekOffset)->startOfDay();
        $weekEnd = $weekStart->copy()->addDays(6)->endOfDay();
        $teacher = Auth::user();

        $events = $this->buildSessionEvents($teacher->id, $weekStart, $weekEnd)
            ->merge($this->buildQuizEvents($teacher->id, $weekStart, $weekEnd))
            ->sortBy(['start_at', 'title'])
            ->values();

        $days = collect(range(0, 6))->map(function ($offset) use ($weekStart, $events) {
            $day = $weekStart->copy()->addDays($offset);

            return [
                'date' => $day,
                'events' => $events
                    ->filter(fn ($event) => $event['start_at']->isSameDay($day))
                    ->values(),
            ];
        });

        return view('schedule.weekly', [
            'days' => $days,
            'weekOffset' => $weekOffset,
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
        ]);
    }

    private function buildSessionEvents(int $teacherId, Carbon $weekStart, Carbon $weekEnd): Collection
    {
        $rangeStartDate = $weekStart->toDateString();
        $rangeEndDate = $weekEnd->toDateString();

        return Session::query()
            ->where('user_id', $teacherId)
            ->where('status', 'active')
            ->where(function ($query) use ($rangeStartDate, $rangeEndDate) {
                $query->where('is_recurring', true)
                    ->orWhereNotNull('schedule')
                    ->orWhereBetween('date', [$rangeStartDate, $rangeEndDate]);
            })
            ->with(['subject:id,name', 'group:id,name'])
            ->get()
            ->flatMap(function (Session $session) use ($weekStart, $weekEnd) {
                $events = collect($session->schedule ?: [])
                    ->whenEmpty(fn ($collection) => $collection->push([
                        'date' => optional($session->date)->toDateString(),
                        'time' => optional($session->time)->format('H:i'),
                    ]))
                    ->map(function ($item) use ($session, $weekStart, $weekEnd) {
                        if (empty($item['date']) || empty($item['time'])) {
                            return null;
                        }

                        $startAt = Carbon::parse($item['date'] . ' ' . $item['time']);
                        if (!$startAt->betweenIncluded($weekStart, $weekEnd)) {
                            return null;
                        }

                        $durationHours = max((float) ($session->duration ?: 1), 0.5);

                        return [
                            'type' => 'session',
                            'title' => $session->subject?->name ?: $session->title,
                            'subtitle' => $session->title,
                            'subject' => $session->subject?->name,
                            'group' => $session->group?->name ?? 'All Groups',
                            'start_at' => $startAt,
                            'end_at' => $startAt->copy()->addMinutes((int) round($durationHours * 60)),
                            'meta' => $session->location ?: ($session->display_mode === 'online' ? 'Online' : 'Center'),
                            'badge' => $session->display_mode === 'online' ? 'Online Session' : 'Offline Session',
                            'color' => $session->display_mode === 'online'
                                ? 'border-sky-200 bg-sky-50 text-sky-800'
                                : 'border-amber-200 bg-amber-50 text-amber-800',
                        ];
                    })->filter();

                if ($session->is_recurring && !empty($session->recurrence_days) && $session->recurrence_time && $session->recurrence_start_date) {
                    $events = $events->merge($this->buildRecurringSessionEvents($session, $weekStart, $weekEnd));
                }

                return $events;
            });
    }

    private function buildRecurringSessionEvents(Session $session, Carbon $weekStart, Carbon $weekEnd): Collection
    {
        $time = Carbon::parse($session->recurrence_time->format('H:i'));
        $durationHours = max((float) ($session->duration ?: 1), 0.5);

        return collect(range(0, 6))
            ->map(function ($dayOffset) use ($weekStart, $weekEnd, $session, $time, $durationHours) {
                $date = $weekStart->copy()->addDays($dayOffset);

                if (!in_array($date->dayOfWeek, $session->recurrence_days)) {
                    return null;
                }

                if ($date->lt($session->recurrence_start_date)) {
                    return null;
                }

                if ($session->recurrence_end_date && $date->gt($session->recurrence_end_date)) {
                    return null;
                }

                $startAt = Carbon::parse($date->toDateString() . ' ' . $time->format('H:i'));

                return [
                    'type' => 'session',
                    'title' => $session->subject?->name ?: $session->title,
                    'subtitle' => $session->title,
                    'subject' => $session->subject?->name,
                    'group' => $session->group?->name ?? 'All Groups',
                    'start_at' => $startAt,
                    'end_at' => $startAt->copy()->addMinutes((int) round($durationHours * 60)),
                    'meta' => $session->location ?: ($session->display_mode === 'online' ? 'Online' : 'Center'),
                    'badge' => $session->display_mode === 'online' ? 'Online Session' : 'Offline Session',
                    'color' => $session->display_mode === 'online'
                        ? 'border-sky-200 bg-sky-50 text-sky-800'
                        : 'border-amber-200 bg-amber-50 text-amber-800',
                ];
            })
            ->filter();
    }

    private function buildQuizEvents(int $teacherId, Carbon $weekStart, Carbon $weekEnd): Collection
    {
        $seenKeys = TeacherScheduleSeenItem::query()
            ->where('user_id', $teacherId)
            ->pluck('item_key')
            ->all();

        $endedEventsToMark = [];

        $rangeStart = $weekStart->toDateTimeString();
        $rangeEnd = $weekEnd->toDateTimeString();

        $events = Quiz::query()
            ->where('user_id', $teacherId)
            ->where('is_active', true)
            ->where(function ($query) use ($rangeStart, $rangeEnd) {
                $query->where(function ($q) use ($rangeStart, $rangeEnd) {
                    $q->where('start_time', '<=', $rangeEnd)
                        ->where('end_time', '>=', $rangeStart);
                })->orWhereHas('groups', function ($gq) use ($rangeStart, $rangeEnd) {
                    $gq->where('group_quiz.start_time', '<=', $rangeEnd)
                        ->where('group_quiz.end_time', '>=', $rangeStart);
                });
            })
            ->with(['subject:id,name', 'groups:id,name'])
            ->get()
            ->flatMap(function (Quiz $quiz) use ($weekStart, $weekEnd, $seenKeys, &$endedEventsToMark) {
                if (! $quiz->start_time || ! $quiz->end_time) {
                    return collect();
                }

                $groupSchedules = $quiz->groups->isNotEmpty()
                    ? $quiz->groups->map(function ($group) use ($quiz) {
                        return [
                            'group_name' => $group->name,
                            'group_id' => $group->id,
                            'start_at' => Carbon::parse($group->pivot->start_time ?: $quiz->start_time),
                            'end_at' => Carbon::parse($group->pivot->end_time ?: $quiz->end_time),
                        ];
                    })
                    : collect([[
                        'group_name' => 'All Groups',
                        'group_id' => 0,
                        'start_at' => $quiz->start_time->copy(),
                        'end_at' => $quiz->end_time->copy(),
                    ]]);

                return $groupSchedules->map(function ($schedule) use ($quiz, $weekStart, $weekEnd, $seenKeys, &$endedEventsToMark) {
                    $startAt = $schedule['start_at'];
                    $endAt = $schedule['end_at'];

                    if (!$startAt->betweenIncluded($weekStart, $weekEnd) && !$endAt->betweenIncluded($weekStart, $weekEnd)) {
                        return null;
                    }

                    $itemKey = 'quiz:' . $quiz->id . ':group:' . $schedule['group_id'];
                    $hasEnded = now()->greaterThan($endAt);

                    if ($hasEnded && in_array($itemKey, $seenKeys, true)) {
                        return null;
                    }

                    if ($hasEnded) {
                        $endedEventsToMark[$itemKey] = [
                            'item_key' => $itemKey,
                            'item_type' => 'quiz',
                        ];
                    }

                    return [
                        'type' => 'quiz',
                        'title' => $quiz->title,
                        'subtitle' => $quiz->subject?->name,
                        'subject' => $quiz->subject?->name,
                        'group' => $schedule['group_name'],
                        'start_at' => $startAt,
                        'end_at' => $endAt,
                        'meta' => $hasEnded ? 'Finished quiz' : 'Quiz still active',
                        'badge' => $hasEnded ? 'Finished Quiz' : 'Active Quiz',
                        'color' => $hasEnded
                            ? 'border-slate-300 bg-slate-100 text-slate-700'
                            : 'border-fuchsia-200 bg-fuchsia-50 text-fuchsia-800',
                    ];
                })->filter();
            })
            ->values();

        if (! empty($endedEventsToMark)) {
            $now = now();
            $rows = collect($endedEventsToMark)->map(fn (array $seenItem) => [
                'user_id' => $teacherId,
                'item_key' => $seenItem['item_key'],
                'item_type' => $seenItem['item_type'],
                'seen_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ])->values()->all();

            TeacherScheduleSeenItem::upsert(
                $rows,
                ['user_id', 'item_key'],
                ['item_type', 'seen_at', 'updated_at']
            );
        }

        return $events;
    }
}
