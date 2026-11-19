<?php

namespace App\Http\Controllers;

use App\Models\SystemTutorial;
use Illuminate\Http\Request;

class TutorialController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        
        // Fetch tutorials intended for everyone (null) or specifically for this teacher
        $tutorials = SystemTutorial::where('is_active', 1)
            ->where(function($q) use ($user) {
                $q->whereNull('target_user_id')
                  ->orWhere('target_user_id', $user->id);
            })
            ->orderBy('order')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('tutorials.index', compact('tutorials'));
    }

    public function dismiss(Request $request)
    {
        $request->validate([
            'tutorial_id' => 'required|exists:system_tutorials,id'
        ]);

        auth()->user()->update([
            'last_tutorial_dismissed_id' => $request->tutorial_id
        ]);

        return back();
    }
}
