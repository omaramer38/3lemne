<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    private const ALLOWED_TYPES = ['info', 'warning', 'success'];

    private const ALLOWED_STATUSES = ['all', 'active', 'paused'];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $typeFilter = (string) $request->query('type', '');
        if (! in_array($typeFilter, self::ALLOWED_TYPES, true)) {
            $typeFilter = '';
        }

        $statusFilter = (string) $request->query('status', 'all');
        if (! in_array($statusFilter, self::ALLOWED_STATUSES, true)) {
            $statusFilter = 'all';
        }

        $query = Announcement::query()
            ->with('plan:id,name')
            ->withCount('users');

        if ($search !== '') {
            $safe = addcslashes($search, '%_\\');
            $query->where('message', 'like', "%{$safe}%");
        }

        if ($typeFilter !== '') {
            $query->where('type', $typeFilter);
        }

        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'paused') {
            $query->where('is_active', false);
        }

        $announcements = $query->latest()->paginate(10)->withQueryString();
        $plans = Plan::query()->select(['id', 'name'])->orderBy('name')->get();

        $agg = Announcement::query()
            ->selectRaw("
                COUNT(*) as total_count,
                SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_count,
                SUM(CASE WHEN target_type = 'all' THEN 1 ELSE 0 END) as global_count,
                SUM(CASE WHEN target_type IN ('plan', 'manual') THEN 1 ELSE 0 END) as targeted_count
            ")
            ->first();

        $stats = [
            'total' => (int) ($agg->total_count ?? 0),
            'active' => (int) ($agg->active_count ?? 0),
            'global' => (int) ($agg->global_count ?? 0),
            'targeted' => (int) ($agg->targeted_count ?? 0),
        ];

        return view('admin.announcements.index', compact(
            'announcements',
            'plans',
            'stats',
            'search',
            'typeFilter',
            'statusFilter'
        ));
    }

    public function searchTeachers(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 1) {
            return response()->json(['data' => []]);
        }

        $safe = addcslashes($q, '%_\\');

        $teachers = User::query()
            ->where('role', 'teacher')
            ->where(function ($query) use ($safe) {
                $query->where('name', 'like', "%{$safe}%")
                    ->orWhere('email', 'like', "%{$safe}%");
            })
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'email']);

        return response()->json(['data' => $teachers]);
    }

    public function targetedUsers(Announcement $announcement): JsonResponse
    {
        $totalCount = $announcement->users()->count();
        $users = $announcement->users()
            ->select(['users.id', 'users.name', 'users.email'])
            ->orderBy('users.name')
            ->limit(500)
            ->get();

        return response()->json([
            'data' => $users,
            'total_count' => $totalCount,
            'truncated' => $totalCount > $users->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateAnnouncement($request);
        $isActive = $request->boolean('is_active');

        DB::transaction(function () use ($validated, $isActive) {
            if ($isActive && $validated['target_type'] === 'all') {
                Announcement::query()
                    ->where('target_type', 'all')
                    ->where('is_active', true)
                    ->update(['is_active' => false]);
            }

            $announcement = Announcement::create([
                'message' => $validated['message'],
                'type' => $validated['type'],
                'is_active' => $isActive,
                'target_type' => $validated['target_type'],
                'target_plan_id' => $validated['target_type'] === 'plan' ? $validated['target_plan_id'] : null,
            ]);

            if ($validated['target_type'] === 'manual' && ! empty($validated['user_ids'])) {
                $announcement->users()->sync(array_values(array_unique($validated['user_ids'])));
            }
        });

        Announcement::forgetActiveCache();

        return redirect()->route('admin.announcements.index')
            ->with('success', __('Announcement launched successfully!'));
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $preserveExistingUsers = $request->boolean('preserve_existing_users')
            && $request->input('target_type') === 'manual'
            && $announcement->target_type === 'manual';

        $validated = $this->validateAnnouncement($request, $preserveExistingUsers);
        $isActive = $request->boolean('is_active');

        DB::transaction(function () use ($announcement, $validated, $isActive, $preserveExistingUsers) {
            if ($isActive && $validated['target_type'] === 'all') {
                Announcement::query()
                    ->where('id', '!=', $announcement->id)
                    ->where('target_type', 'all')
                    ->where('is_active', true)
                    ->update(['is_active' => false]);
            }

            $announcement->update([
                'message' => $validated['message'],
                'type' => $validated['type'],
                'is_active' => $isActive,
                'target_type' => $validated['target_type'],
                'target_plan_id' => $validated['target_type'] === 'plan' ? $validated['target_plan_id'] : null,
            ]);

            if ($validated['target_type'] === 'manual') {
                if (! $preserveExistingUsers) {
                    $announcement->users()->sync(array_values(array_unique($validated['user_ids'] ?? [])));
                }
            } else {
                $announcement->users()->detach();
            }
        });

        Announcement::forgetActiveCache();

        return redirect()->route('admin.announcements.index')
            ->with('success', __('Announcement updated successfully!'));
    }

    public function toggleStatus(Announcement $announcement): RedirectResponse
    {
        $nextActive = ! $announcement->is_active;

        DB::transaction(function () use ($announcement, $nextActive) {
            if ($nextActive && $announcement->target_type === 'all') {
                Announcement::query()
                    ->where('id', '!=', $announcement->id)
                    ->where('target_type', 'all')
                    ->where('is_active', true)
                    ->update(['is_active' => false]);
            }

            $announcement->update(['is_active' => $nextActive]);
        });

        Announcement::forgetActiveCache();

        return redirect()->route('admin.announcements.index')
            ->with('success', $nextActive
                ? __('Announcement activated successfully!')
                : __('Announcement paused successfully!'));
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        DB::transaction(function () use ($announcement) {
            $announcement->users()->detach();
            $announcement->delete();
        });

        Announcement::forgetActiveCache();

        return redirect()->route('admin.announcements.index')
            ->with('success', __('Announcement deleted successfully!'));
    }

    private function validateAnnouncement(Request $request, bool $preserveExistingUsers = false): array
    {
        $userIdsRules = ['nullable', 'array', 'max:500'];
        if (! $preserveExistingUsers) {
            array_unshift($userIdsRules, 'required_if:target_type,manual');
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
            'type' => ['required', Rule::in(self::ALLOWED_TYPES)],
            'is_active' => ['nullable', 'boolean'],
            'target_type' => ['required', Rule::in(['all', 'plan', 'manual'])],
            'target_plan_id' => [
                'nullable',
                'required_if:target_type,plan',
                'integer',
                Rule::exists('plans', 'id'),
            ],
            'user_ids' => $userIdsRules,
            'user_ids.*' => ['integer'],
        ]);

        if (! $preserveExistingUsers && $validated['target_type'] === 'manual') {
            $uniqueIds = array_values(array_unique(array_map('intval', $validated['user_ids'] ?? [])));

            // Single batched query instead of N per-element Rule::exists() queries.
            $validCount = User::query()
                ->where('role', 'teacher')
                ->whereIn('id', $uniqueIds)
                ->count();

            if ($validCount !== count($uniqueIds)) {
                throw ValidationException::withMessages([
                    'user_ids' => __('One or more selected instructors are invalid.'),
                ]);
            }

            $validated['user_ids'] = $uniqueIds;
        }

        return $validated;
    }
}
