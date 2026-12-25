<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function index(Request $request)
    {
        $query = Announcement::with(['plan', 'users']);

        if ($request->filled('search')) {
            $safe = addcslashes($request->search, '%_\\');
            $query->where('message', 'like', "%{$safe}%");
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $announcements = $query->latest()->paginate(10)->withQueryString();
        $plans = Plan::orderBy('name')->get();
        $teachers = User::where('role', 'teacher')->orderBy('name')->get();

        return view('admin.announcements.index', compact('announcements', 'plans', 'teachers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'message' => 'required|string',
            'type' => 'required|in:info,warning,success',
            'is_active' => 'boolean',
            'target_type' => 'required|in:all,plan,manual',
            'target_plan_id' => 'nullable|exists:plans,id',
            'user_ids' => 'nullable|array',
            'user_ids.*' => 'exists:users,id',
        ]);

        // If this is a global active announcement, deactivate others
        if ($request->boolean('is_active') && $validated['target_type'] === 'all') {
            Announcement::where('target_type', 'all')
                ->where('is_active', true)
                ->update(['is_active' => false]);
        }

        $announcement = Announcement::create([
            'message' => $validated['message'],
            'type' => $validated['type'],
            'is_active' => $request->boolean('is_active'),
            'target_type' => $validated['target_type'],
            'target_plan_id' => $validated['target_type'] === 'plan' ? $validated['target_plan_id'] : null,
        ]);

        if ($validated['target_type'] === 'manual' && !empty($validated['user_ids'])) {
            $announcement->users()->attach($validated['user_ids']);
        }

        Announcement::forgetActiveCache();

        return redirect()->route('admin.announcements.index')
            ->with('success', 'Announcement launched successfully!');
    }

    public function update(Request $request, Announcement $announcement)
    {
        $validated = $request->validate([
            'message' => 'required|string',
            'type' => 'required|in:info,warning,success',
            'is_active' => 'boolean',
        ]);

        if ($request->boolean('is_active') && $announcement->target_type === 'all') {
            Announcement::where('id', '!=', $announcement->id)
                ->where('target_type', 'all')
                ->where('is_active', true)
                ->update(['is_active' => false]);
        }

        $announcement->update([
            'message' => $validated['message'],
            'type' => $validated['type'],
            'is_active' => $request->boolean('is_active'),
        ]);

        Announcement::forgetActiveCache();

        return redirect()->route('admin.announcements.index')
            ->with('success', 'Announcement status updated!');
    }

    public function destroy(Announcement $announcement)
    {
        $announcement->delete();
        return redirect()->route('admin.announcements.index')
            ->with('success', 'Announcement deleted successfully!');
    }
}
