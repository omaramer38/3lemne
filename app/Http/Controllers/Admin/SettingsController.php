<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $settings = Setting::whereIn('group', ['support', 'general', 'video', 'payment'])->get()->groupBy('group');
        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $validated = $request->validate([
            'settings' => 'required|array',
            'settings.*' => 'nullable|string',
        ]);

        $paymentKeys = ['instapay_address', 'vodafone_cash_number'];

        foreach ($validated['settings'] as $key => $value) {
            if (in_array($key, $paymentKeys, true)) {
                Setting::updateOrCreate(
                    ['key' => $key],
                    ['value' => $value ?? '', 'group' => 'payment']
                );
            } else {
                Setting::where('key', $key)->update(['value' => $value]);
            }
        }

        return redirect()->back()->with('success', 'Settings updated successfully.');
    }
}
