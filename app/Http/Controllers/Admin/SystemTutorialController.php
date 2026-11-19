<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemTutorial;
use App\Models\User;
use Illuminate\Http\Request;

class SystemTutorialController extends Controller
{
    public function index()
    {
        $tutorials = SystemTutorial::with('targetUser')->orderBy('order')->orderBy('created_at', 'desc')->get();
        return view('admin.tutorials.index', compact('tutorials'));
    }

    public function create()
    {
        $teachers = User::where('role', 'teacher')->orderBy('name')->get();
        return view('admin.tutorials.create', compact('teachers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'video_url' => 'required|url',
            'order' => 'nullable|integer',
            'is_active' => 'boolean',
            'target_user_id' => 'nullable|exists:users,id',
        ]);

        SystemTutorial::create($validated);

        return redirect()->route('admin.tutorials.index')->with('success', 'Tutorial created successfully.');
    }

    public function edit(SystemTutorial $tutorial)
    {
        $teachers = User::where('role', 'teacher')->orderBy('name')->get();
        return view('admin.tutorials.create', compact('tutorial', 'teachers'));
    }

    public function update(Request $request, SystemTutorial $tutorial)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'video_url' => 'required|url',
            'order' => 'nullable|integer',
            'is_active' => 'boolean',
            'target_user_id' => 'nullable|exists:users,id',
        ]);

        $tutorial->update($validated);

        return redirect()->route('admin.tutorials.index')->with('success', 'Tutorial updated successfully.');
    }

    public function destroy(SystemTutorial $tutorial)
    {
        $tutorial->delete();
        return redirect()->route('admin.tutorials.index')->with('success', 'Tutorial deleted successfully.');
    }
}
