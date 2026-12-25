<?php

namespace App\Http\Controllers;

use App\Models\Session;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    private const RECURRENCE_VALIDATION_HORIZON_WEEKS = 12;
    private const MAX_RECURRENCE_DAYS = 366;
    private const MAX_SCHEDULE_ITEMS = 50;

    private function validateSession(Request $request, ?Session $currentSession = null): array
    {
        $subjectId = $request->integer('subject_id');
        $isRecurring = $request->boolean('is_recurring');

        $scheduleRules = ['nullable', 'array', 'max:' . self::MAX_SCHEDULE_ITEMS];
        if (! $isRecurring) {
            $scheduleRules[] = 'required';
            $scheduleRules[] = 'min:1';
        }

        $data = $request->validate([
            'subject_id' => [
                'required',
                Rule::exists('subjects', 'id')->where(fn ($query) => $query->where('user_id', Auth::id())),
            ],
            'group_id' => [
                'nullable',
                Rule::exists('groups', 'id')->where(fn ($query) => $query->where('subject_id', $subjectId)),
            ],
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'mode' => 'required|in:online,in_person',
            'location' => 'nullable|string|max:255',
            'duration' => 'nullable|numeric|min:0.5|max:24',
            'session_link' => 'nullable|url:http,https|max:2048',
            'is_recurring' => 'boolean',
            'recurrence_days' => ['nullable', 'array', 'max:7', Rule::requiredIf(fn () => $request->boolean('is_recurring'))],
            'recurrence_days.*' => ['integer', 'between:0,6'],
            'recurrence_time' => ['nullable', 'date_format:H:i', Rule::requiredIf(fn () => $request->boolean('is_recurring'))],
            'recurrence_start_date' => ['nullable', 'date', Rule::requiredIf(fn () => $request->boolean('is_recurring'))],
            'recurrence_end_date' => [
                'nullable',
                'date',
                'after_or_equal:recurrence_start_date',
                function ($attribute, $value, $fail) use ($request) {
                    if ($value && $request->filled('recurrence_start_date')) {
                        $start = Carbon::parse($request->input('recurrence_start_date'));
                        $end = Carbon::parse($value);
                        if ($start->diffInDays($end) > self::MAX_RECURRENCE_DAYS) {
                            $fail(__('Recurring schedule cannot exceed 1 year.'));
                        }
                    }
                },
            ],
            'schedule' => $scheduleRules,
            'schedule.*.date' => ['required_with:schedule', 'date'],
            'schedule.*.time' => ['required_with:schedule', 'date_format:H:i'],
        ]);

        $this->ensureNoSessionOverlap($data, $currentSession);

        return $data;
    }

    private function ensureNoSessionOverlap(array $data, ?Session $currentSession = null): void
    {
        $newRanges = $this->buildRangesFromPayload($data);

        $this->ensureRangesDoNotOverlapEachOther($newRanges);

        $earliestNewDate = collect($newRanges)
            ->map(fn ($r) => $r['start_at'])
            ->sort()
            ->first();

        $existingRanges = Session::query()
            ->where('user_id', Auth::id())
            ->where('status', 'active')
            ->when($currentSession, fn ($query) => $query->whereKeyNot($currentSession->id))
            ->when($earliestNewDate, function ($query) use ($earliestNewDate) {
                $cutoffDate = $earliestNewDate->copy()->subDays(2)->toDateString();
                $query->where(function ($q) use ($cutoffDate) {
                    $q->where('is_recurring', true)
                        ->orWhereNull('date')
                        ->orWhere('date', '>=', $cutoffDate)
                        ->orWhereNotNull('schedule');
                });
            })
            ->with(['subject:id,name', 'group:id,name'])
            ->get()
            ->flatMap(fn (Session $session) => $this->buildRangesFromSession($session));

        foreach ($newRanges as $newRange) {
            foreach ($existingRanges as $existingRange) {
                if ($this->rangesOverlap($newRange['start_at'], $newRange['end_at'], $existingRange['start_at'], $existingRange['end_at'])) {
                    $groupName = $existingRange['session']->group?->name ?? 'All Groups';
                    $subjectName = $existingRange['session']->subject?->name ?? $existingRange['session']->title;

                    throw ValidationException::withMessages([
                        'schedule' => sprintf(
                            'This session overlaps with "%s" for %s on %s from %s to %s.',
                            $subjectName,
                            $groupName,
                            $existingRange['start_at']->format('d M Y'),
                            $existingRange['start_at']->format('H:i'),
                            $existingRange['end_at']->format('H:i')
                        ),
                    ]);
                }
            }
        }
    }

    private function ensureRangesDoNotOverlapEachOther(array $ranges): void
    {
        $count = count($ranges);

        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                if ($this->rangesOverlap($ranges[$i]['start_at'], $ranges[$i]['end_at'], $ranges[$j]['start_at'], $ranges[$j]['end_at'])) {
                    throw ValidationException::withMessages([
                        'schedule' => 'One of the selected session times overlaps another time in the same session.',
                    ]);
                }
            }
        }
    }

    private function buildRangesFromPayload(array $data): array
    {
        if (! empty($data['is_recurring'])) {
            return $this->buildRangesFromRecurringPayload($data);
        }

        $durationMinutes = $this->resolveDurationMinutes($data['duration'] ?? null);

        return collect($data['schedule'] ?? [])
            ->map(function (array $item) use ($durationMinutes) {
                $startAt = Carbon::parse($item['date'] . ' ' . $item['time']);

                return [
                    'start_at' => $startAt,
                    'end_at' => $startAt->copy()->addMinutes($durationMinutes),
                ];
            })
            ->all();
    }

    private function buildRangesFromSession(Session $session): array
    {
        $durationMinutes = $this->resolveDurationMinutes($session->duration);
        $schedule = collect($session->schedule ?: [])
            ->whenEmpty(fn ($collection) => $collection->push([
                'date' => optional($session->date)->toDateString(),
                'time' => optional($session->time)->format('H:i'),
            ]));

        $ranges = $schedule
            ->filter(fn ($item) => ! empty($item['date']) && ! empty($item['time']))
            ->map(function (array $item) use ($durationMinutes, $session) {
                $startAt = Carbon::parse($item['date'] . ' ' . $item['time']);

                return [
                    'session' => $session,
                    'start_at' => $startAt,
                    'end_at' => $startAt->copy()->addMinutes($durationMinutes),
                ];
            })
            ->all();

        if (! empty($session->is_recurring)) {
            $ranges = array_merge($ranges, $this->buildRangesFromRecurringSession($session));
        }

        return $ranges;
    }

    private function buildRangesFromRecurringPayload(array $data): array
    {
        $durationMinutes = $this->resolveDurationMinutes($data['duration'] ?? null);
        $startDate = Carbon::parse($data['recurrence_start_date']);
        $endDate = $data['recurrence_end_date'] ? Carbon::parse($data['recurrence_end_date']) : $startDate->copy()->addWeeks(self::RECURRENCE_VALIDATION_HORIZON_WEEKS);
        $time = Carbon::parse($data['recurrence_time']);

        return $this->generateRecurringRanges($data['recurrence_days'] ?? [], $time, $startDate, $endDate, $durationMinutes);
    }

    private function buildRangesFromRecurringSession(Session $session): array
    {
        if (empty($session->recurrence_days) || empty($session->recurrence_time) || empty($session->recurrence_start_date)) {
            return [];
        }

        $durationMinutes = $this->resolveDurationMinutes($session->duration);
        $startDate = Carbon::parse($session->recurrence_start_date);
        $endDate = $session->recurrence_end_date ? Carbon::parse($session->recurrence_end_date) : $startDate->copy()->addWeeks(self::RECURRENCE_VALIDATION_HORIZON_WEEKS);
        $time = Carbon::parse($session->recurrence_time->format('H:i'));

        return $this->generateRecurringRanges($session->recurrence_days, $time, $startDate, $endDate, $durationMinutes, $session);
    }

    private function generateRecurringRanges(array $daysOfWeek, Carbon $time, Carbon $startDate, Carbon $endDate, int $durationMinutes, ?Session $session = null): array
    {
        $ranges = [];
        $currentDate = $startDate->copy()->startOfDay();
        $maxEndDate = $startDate->copy()->addDays(self::MAX_RECURRENCE_DAYS)->endOfDay();
        $lastDate = $endDate->copy()->endOfDay();
        if ($lastDate->gt($maxEndDate)) {
            $lastDate = $maxEndDate;
        }

        $iterations = 0;
        while ($currentDate->lte($lastDate) && $iterations <= self::MAX_RECURRENCE_DAYS) {
            if (in_array($currentDate->dayOfWeek, $daysOfWeek)) {
                $startAt = Carbon::parse($currentDate->toDateString() . ' ' . $time->format('H:i'));

                $ranges[] = [
                    'session' => $session,
                    'start_at' => $startAt,
                    'end_at' => $startAt->copy()->addMinutes($durationMinutes),
                ];
            }

            $currentDate->addDay();
            $iterations++;
        }

        return $ranges;
    }

    private function resolveDurationMinutes($duration): int
    {
        return (int) round(max((float) ($duration ?: 1), 0.5) * 60);
    }

    private function rangesOverlap(Carbon $firstStart, Carbon $firstEnd, Carbon $secondStart, Carbon $secondEnd): bool
    {
        return $firstStart->lt($secondEnd) && $firstEnd->gt($secondStart);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $search = trim((string) $request->query('q', ''));
        $teacherSubjects = $user->subjects()->with('groups:id,subject_id,name')->get(['id', 'user_id', 'name']);

        $sessionsQuery = $user->sessions()
            ->with(['subject:id,name', 'group:id,name'])
            ->latest('date');

        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $sessionsQuery->where(function ($query) use ($like) {
                $query->where('title', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('location', 'like', $like)
                    ->orWhereHas('subject', fn ($sq) => $sq->where('name', 'like', $like))
                    ->orWhereHas('group', fn ($gq) => $gq->where('name', 'like', $like));
            });
        }

        $sessions = $sessionsQuery->paginate(12)->withQueryString();

        return view('sessions.index', compact('sessions', 'teacherSubjects', 'search'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $subjects = Auth::user()->subjects()->with('groups')->get();

        return view('sessions.create', compact('subjects'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $this->validateSession($request);

        if (! empty($data['is_recurring'])) {
            $data['schedule'] = null;
            $data['date'] = $data['recurrence_start_date'];
            $data['time'] = $data['recurrence_time'];
        } else {
            $firstSchedule = $data['schedule'][0];
            $data['date'] = $firstSchedule['date'];
            $data['time'] = $firstSchedule['time'];
        }

        if ($data['mode'] === 'online') {
            $data['location'] = $data['location'] ?: 'Online';
        } else {
            $data['session_link'] = null;
        }

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $session = $user->sessions()->create($data);
        $session->load(['subject', 'group']);

        if ($request->wantsJson()) {
            return response()->json([
                'session' => $session,
                'message' => 'Session created successfully.',
            ], 201);
        }

        return redirect()->route('sessions.index')->with('success', 'Session created successfully.');
    }

    /**
     * Toggle a session between active and canceled.
     */
    public function cancel(Session $session)
    {
        $this->authorize('update', $session);

        $isRestored = $session->status === 'inactive';

        $session->update([
            'status' => $isRestored ? 'active' : 'inactive',
        ]);

        return back()->with('success', $isRestored
            ? 'Session restored successfully.'
            : 'Session cancelled successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Session $session)
    {
        $this->authorize('view', $session);

        return view('sessions.show', compact('session'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Session $session)
    {
        $this->authorize('update', $session);

        $subjects = Auth::user()->subjects()->with('groups')->get();

        return view('sessions.edit', compact('session', 'subjects'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Session $session)
    {
        $this->authorize('update', $session);

        $data = $this->validateSession($request, $session);

        if (! empty($data['is_recurring'])) {
            $data['schedule'] = null;
            $data['date'] = $data['recurrence_start_date'];
            $data['time'] = $data['recurrence_time'];
        } else {
            $firstSchedule = $data['schedule'][0];
            $data['date'] = $firstSchedule['date'];
            $data['time'] = $firstSchedule['time'];
        }

        if ($data['mode'] === 'online') {
            $data['location'] = $data['location'] ?: 'Online';
        } else {
            $data['session_link'] = null;
        }

        $session->update($data);
        $session->load(['subject', 'group']);

        if ($request->wantsJson()) {
            return response()->json([
                'session' => $session,
                'message' => 'Session updated successfully.',
            ]);
        }

        return redirect()->route('sessions.index')->with('success', 'Session updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Session $session)
    {
        $this->authorize('delete', $session);

        $session->delete();

        return redirect()->route('sessions.index')->with('success', 'Session deleted successfully.');
    }
}
