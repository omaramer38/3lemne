<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PlanController extends Controller
{
    public function index()
    {
        $plans = Plan::query()
            ->withCount(['users', 'subscriptions'])
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(18);

        $stats = Cache::remember('admin:plans_overview_stats', 30, function () {
            $planAgg = Plan::query()
                ->selectRaw("COUNT(*) as total_plans, SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_plans, SUM(CASE WHEN has_protected_video = 1 THEN 1 ELSE 0 END) as video_plans")
                ->first();

            return [
                'total_plans' => (int) ($planAgg->total_plans ?? 0),
                'active_plans' => (int) ($planAgg->active_plans ?? 0),
                'video_plans' => (int) ($planAgg->video_plans ?? 0),
                'assigned_teachers' => (int) \App\Models\User::where('role', 'teacher')->whereNotNull('plan_id')->count(),
            ];
        });

        return view('admin.plans.index', compact('plans', 'stats'));
    }

    public function create()
    {
        return view('admin.plans.form', [
            'plan' => new Plan(['status' => 'active']),
        ]);
    }

    public function store(Request $request)
    {
        Plan::create($this->validatePlan($request));
        Cache::forget('admin:plans_filter_list');
        Cache::forget('admin:plans_overview_stats');

        return redirect()->route('admin.plans.index')
            ->with('success', __('Plan created successfully.'));
    }

    public function edit(Plan $plan)
    {
        return view('admin.plans.form', compact('plan'));
    }

    public function update(Request $request, Plan $plan)
    {
        $plan->update($this->validatePlan($request));
        $this->invalidatePlanCaches($plan);

        return redirect()->route('admin.plans.index')
            ->with('success', __('Plan updated successfully.'));
    }

    public function toggleStatus(Plan $plan)
    {
        $newStatus = $plan->status === 'active' ? 'inactive' : 'active';
        $plan->update(['status' => $newStatus]);
        $this->invalidatePlanCaches($plan);

        return back()->with('success', $newStatus === 'active'
            ? __('Plan activated successfully.')
            : __('Plan deactivated successfully.'));
    }

    public function duplicate(Plan $plan)
    {
        $copy = $plan->replicate(['id', 'created_at', 'updated_at']);
        $copy->name = mb_substr($plan->name . ' (' . __('Copy') . ')', 0, 255);
        $copy->status = 'inactive';
        $copy->save();

        Cache::forget('admin:plans_filter_list');
        Cache::forget('admin:plans_overview_stats');

        return redirect()->route('admin.plans.edit', $copy)
            ->with('success', __('Plan duplicated as inactive draft.'));
    }

    private function invalidatePlanCaches(Plan $plan): void
    {
        Cache::forget('admin:plans_filter_list');
        Cache::forget('admin:plans_overview_stats');
        // O(1) cache invalidation — works for 10 or 1,000,000 teachers on database or Redis cache.
        Cache::forever("plan_cache_version:{$plan->id}", now()->timestamp . '.' . uniqid('', true));
    }

    public function destroy(Plan $plan)
    {
        $result = DB::transaction(function () use ($plan) {
            $locked = Plan::query()->whereKey($plan->id)->lockForUpdate()->firstOrFail();

            $hasUsers = $locked->users()->exists();
            $hasSubscriptions = DB::table('subscriptions')
                ->where('plan_id', $locked->id)
                ->exists();

            if ($hasUsers || $hasSubscriptions) {
                return false;
            }

            $locked->delete();

            return true;
        });

        if (! $result) {
            return redirect()->route('admin.plans.index')
                ->with('error', __('Cannot delete a plan that has linked teachers or subscriptions. Deactivate it instead to preserve billing history.'));
        }

        Cache::forget('admin:plans_filter_list');
        Cache::forget('admin:plans_overview_stats');

        return redirect()->route('admin.plans.index')
            ->with('success', __('Plan deleted successfully.'));
    }

    private function validatePlan(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'max_students' => ['required', 'integer', 'min:0', 'max:1000000'],
            'storage_limit_gb' => ['required', 'numeric', 'min:0.1', 'max:1000'],
            'has_protected_video' => ['nullable', 'boolean'],
            'video_storage_gb' => ['nullable', 'numeric', 'min:0', 'max:5000'],
            'video_bandwidth_gb' => ['nullable', 'numeric', 'min:0', 'max:50000'],
            'max_video_views_per_student' => ['nullable', 'integer', 'min:0', 'max:100'],
            'price' => ['required', 'integer', 'min:0', 'max:1000000'],
            'discount_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $validated['discount_percentage'] = $validated['discount_percentage'] ?? 0;
        $validated['storage_limit_mb'] = (int) round(((float) $validated['storage_limit_gb']) * 1024);
        $validated['has_protected_video'] = $request->boolean('has_protected_video');
        $validated['video_storage_gb'] = $validated['has_protected_video'] ? ($validated['video_storage_gb'] ?? 0) : 0;
        $validated['video_bandwidth_gb'] = $validated['has_protected_video'] ? ($validated['video_bandwidth_gb'] ?? 0) : 0;
        $validated['max_video_views_per_student'] = (int) ($validated['max_video_views_per_student'] ?? 0);
        $validated['max_files'] = 0;

        unset($validated['storage_limit_gb']);

        return $validated;
    }
}
