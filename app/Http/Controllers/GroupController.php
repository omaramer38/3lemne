<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\Subject;
use Illuminate\Http\Request;

class GroupController extends Controller
{
    public function store(Request $request, Subject $subject)
    {
        $this->authorize('update', $subject);

        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $subject->groups()->create($request->only('name'));

        return redirect()
            ->route('subjects.show', $subject)
            ->with('success', 'Group created successfully.');
    }

    public function destroy(Group $group)
    {
        $subject = $group->subject;
        $this->authorize('update', $subject);

        $group->delete();

        return redirect()
            ->route('subjects.show', $subject)
            ->with('success', 'Group deleted successfully.');
    }
}