<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->validated());

        $emailChanged = $user->isDirty('email');

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged) {
            try {
                $user->sendEmailVerificationNotification();
            } catch (\Throwable $e) {
                Log::warning('Failed to send email verification notification after profile email update.', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);
            }

            return Redirect::route('profile.edit')
                ->with('status', 'profile-updated')
                ->with('success', __('Profile updated. Please verify your new email address using the link sent to your inbox.'));
        }

        return Redirect::route('profile.edit')
            ->with('status', 'profile-updated')
            ->with('success', __('Saved successfully'));
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return Redirect::route('profile.edit')
                ->with('error', __('Administrator accounts cannot be deleted.'));
        }

        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $userId = $user->id;

        Auth::logout();

        $user->delete();

        Cache::forget("user_subscription:{$userId}");
        Cache::forget("teacher_live_quizzes:{$userId}");

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    public function dismissAnnouncement(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'announcement_id' => 'required|integer',
        ]);

        $user = $request->user();
        $announcement = \App\Models\Announcement::where('id', $validated['announcement_id'])
            ->where('is_active', true)
            ->where(function ($q) use ($user) {
                $q->where('target_type', 'all')
                    ->orWhere(function ($sq) use ($user) {
                        $sq->where('target_type', 'plan')->where('target_plan_id', $user->plan_id);
                    })
                    ->orWhere(function ($sq) use ($user) {
                        $sq->where('target_type', 'manual')->whereHas('users', fn ($uq) => $uq->where('users.id', $user->id));
                    })
                    ->orWhere('target_user_id', $user->id);
            })
            ->first();

        if (! $announcement) {
            return back()->with('error', __('Invalid announcement.'));
        }

        $user->update([
            'dismissed_announcement_id' => $announcement->id,
        ]);

        return back()->with('info', 'Announcement dismissed.');
    }
}
