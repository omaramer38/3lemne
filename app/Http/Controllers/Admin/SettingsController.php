<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SettingsController extends Controller
{
    private const SETTING_DEFINITIONS = [
        'support_phone' => [
            'group' => 'support',
            'rules' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
        ],
        'support_whatsapp' => [
            'group' => 'support',
            'rules' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
        ],
        'support_email' => [
            'group' => 'support',
            'rules' => ['nullable', 'email', 'max:255'],
        ],
        'support_facebook' => [
            'group' => 'support',
            'rules' => ['nullable', 'url:http,https', 'max:2048'],
        ],
        'support_instagram' => [
            'group' => 'support',
            'rules' => ['nullable', 'url:http,https', 'max:2048'],
        ],
        'instapay_address' => [
            'group' => 'payment',
            'rules' => ['nullable', 'string', 'max:255'],
        ],
        'vodafone_cash_number' => [
            'group' => 'payment',
            'rules' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
        ],
        'video_system_active' => [
            'group' => 'video',
            'rules' => ['sometimes', 'required', 'in:0,1'],
        ],
    ];

    public function index(): View
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $allSettings = Setting::whereIn('group', ['support', 'general', 'video', 'payment'])
            ->get(['key', 'value', 'group']);

        $settings = $allSettings->groupBy('group');
        $settingsMap = $allSettings->pluck('value', 'key');

        return view('admin.settings.index', compact('settings', 'settingsMap'));
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $rules = ['settings' => ['required', 'array', 'max:20']];
        foreach (self::SETTING_DEFINITIONS as $key => $definition) {
            $rules["settings.{$key}"] = $definition['rules'];
        }

        $validated = $request->validate($rules);

        $submitted = array_intersect_key($validated['settings'], self::SETTING_DEFINITIONS);
        if (empty($submitted)) {
            return redirect()->back()->with('error', __('No valid settings were provided.'));
        }

        $now = Carbon::now();
        $rows = [];
        $updatedKeys = [];

        foreach ($submitted as $key => $value) {
            $rows[] = [
                'key' => $key,
                'value' => $value ?? '',
                'group' => self::SETTING_DEFINITIONS[$key]['group'],
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $updatedKeys[] = $key;
        }

        DB::transaction(function () use ($rows): void {
            Setting::upsert($rows, ['key'], ['value', 'group', 'updated_at']);
        });

        foreach ($updatedKeys as $key) {
            Cache::forget("setting:{$key}");
        }

        return redirect()->back()->with('success', __('Settings updated successfully.'));
    }
}
