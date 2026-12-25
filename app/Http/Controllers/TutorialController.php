<?php

namespace App\Http\Controllers;

use App\Models\SystemTutorial;
use Illuminate\Http\Request;

class TutorialController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $tutorials = SystemTutorial::allForUser((int) $user->id);

        return view('tutorials.index', compact('tutorials'));
    }

    public function dismiss(Request $request)
    {
        $request->validate([
            'tutorial_id' => 'required|integer',
        ]);

        $user = $request->user();
        $tutorial = SystemTutorial::where('id', $request->tutorial_id)
            ->where('is_active', 1)
            ->where(function ($q) use ($user) {
                $q->whereNull('target_user_id')
                    ->orWhere('target_user_id', $user->id);
            })
            ->first();

        if (! $tutorial) {
            return back()->with('error', __('Invalid tutorial.'));
        }

        $user->update([
            'last_tutorial_dismissed_id' => $tutorial->id,
        ]);

        return back();
    }
}
