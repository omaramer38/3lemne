<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PlanController extends Controller
{
    public function index()
    {
        $plans = Plan::withCount('users')->latest()->paginate(15);

        return view('admin.plans.index', compact('plans'));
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

        return redirect()->route('admin.plans.index')
            ->with('success', 'Plan created successfully.');
    }

    public function edit(Plan $plan)
    {
        return view('admin.plans.form', compact('plan'));
    }

    public function update(Request $request, Plan $plan)
    {
        $plan->update($this->validatePlan($request));

        return redirect()->route('admin.plans.index')
            ->with('success', 'Plan updated successfully.');
    }

    public function destroy(Plan $plan)
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($plan) {
            // Detach teachers from this plan (set plan_id to null)
            $plan->users()->update(['plan_id' => null]);
            // Delete subscriptions referencing this plan
            \Illuminate\Support\Facades\DB::table('subscriptions')
                ->where('plan_id', $plan->id)->delete();
            // Delete the plan
            $plan->delete();
        });

        return redirect()->route('admin.plans.index')
            ->with('success', 'Plan deleted successfully.');
    }

    private function validatePlan(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'max_students' => ['required', 'integer', 'min:0'],
            'storage_limit_gb' => ['required', 'numeric', 'min:0.1', 'max:1000'],
            'price' => ['required', 'integer', 'min:0'],
            'discount_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'duration_days' => ['required', 'integer', 'min:1'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $validated['discount_percentage'] = $validated['discount_percentage'] ?? 0;
        $validated['storage_limit_mb'] = (int) round(((float) $validated['storage_limit_gb']) * 1024);
        $validated['max_files'] = 0;

        unset($validated['storage_limit_gb']);

        return $validated;
    }
}
