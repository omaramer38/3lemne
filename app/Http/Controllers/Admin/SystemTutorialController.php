<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemTutorial;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SystemTutorialController extends Controller
{
    public function index(Request $request): View
    {
        $rawQ = $request->query('q', '');
        $search = is_string($rawQ) ? mb_substr(trim($rawQ), 0, 100) : '';
        $rawStatus = $request->query('status', 'all');
        $statusFilter = is_string($rawStatus) ? $rawStatus : 'all';
        if (! in_array($statusFilter, ['all', 'active', 'hidden'], true)) {
            $statusFilter = 'all';
        }

        $rawAudience = $request->query('audience', 'all');
        $audienceFilter = is_string($rawAudience) ? $rawAudience : 'all';
        if (! in_array($audienceFilter, ['all', 'global', 'targeted'], true)) {
            $audienceFilter = 'all';
        }

        $query = SystemTutorial::query()->with('targetUser:id,name');

        if ($search !== '') {
            $safe = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($safe) {
                $q->where('title', 'like', "%{$safe}%")
                    ->orWhere('description', 'like', "%{$safe}%");
            });
        }

        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'hidden') {
            $query->where('is_active', false);
        }

        if ($audienceFilter === 'global') {
            $query->whereNull('target_user_id');
        } elseif ($audienceFilter === 'targeted') {
            $query->whereNotNull('target_user_id');
        }

        $tutorials = $query
            ->orderBy('order', 'asc')
            ->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        $agg = SystemTutorial::query()
            ->selectRaw('
                COUNT(*) as total_count,
                SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_count,
                SUM(CASE WHEN target_user_id IS NULL THEN 1 ELSE 0 END) as global_count,
                SUM(CASE WHEN target_user_id IS NOT NULL THEN 1 ELSE 0 END) as targeted_count
            ')
            ->first();

        $stats = [
            'total' => (int) ($agg->total_count ?? 0),
            'active' => (int) ($agg->active_count ?? 0),
            'global' => (int) ($agg->global_count ?? 0),
            'targeted' => (int) ($agg->targeted_count ?? 0),
        ];

        return view('admin.tutorials.index', compact('tutorials', 'stats', 'search', 'statusFilter', 'audienceFilter'));
    }

    public function searchTeachers(Request $request): JsonResponse
    {
        $rawQ = $request->query('q', '');
        $q = is_string($rawQ) ? mb_substr(trim($rawQ), 0, 100) : '';
        $query = User::query()->where('role', 'teacher');

        if ($q !== '') {
            $safe = addcslashes($q, '%_\\');
            $query->where(function ($sub) use ($safe) {
                $sub->where('name', 'like', "%{$safe}%")
                    ->orWhere('email', 'like', "%{$safe}%");
            });
        }

        $teachers = $query
            ->orderBy('name')
            ->limit(50)
            ->get(['id', 'name', 'email']);

        return response()->json(['data' => $teachers]);
    }

    public function create(): View
    {
        $oldTeacher = $this->resolveOldTeacher();

        return view('admin.tutorials.create', compact('oldTeacher'));
    }

    public function store(Request $request): RedirectResponse
    {
        SystemTutorial::create($this->validateTutorial($request));

        return redirect()->route('admin.tutorials.index')
            ->with('success', __('Tutorial created successfully.'));
    }

    public function edit(SystemTutorial $tutorial): View
    {
        $tutorial->load('targetUser:id,name,email');
        $oldTeacher = $this->resolveOldTeacher();

        return view('admin.tutorials.create', compact('tutorial', 'oldTeacher'));
    }

    private function resolveOldTeacher(): ?User
    {
        $oldId = old('target_user_id');
        if (! $oldId || ! is_numeric($oldId)) {
            return null;
        }

        return User::query()
            ->where('role', 'teacher')
            ->select(['id', 'name', 'email'])
            ->find((int) $oldId);
    }

    public function update(Request $request, SystemTutorial $tutorial): RedirectResponse
    {
        $tutorial->update($this->validateTutorial($request));

        return redirect()->route('admin.tutorials.index')
            ->with('success', __('Tutorial updated successfully.'));
    }

    public function toggleStatus(SystemTutorial $tutorial): RedirectResponse
    {
        $nextActive = ! $tutorial->is_active;
        $tutorial->update(['is_active' => $nextActive]);

        return redirect()->route('admin.tutorials.index')
            ->with('success', $nextActive
                ? __('Tutorial activated successfully.')
                : __('Tutorial hidden successfully.'));
    }

    public function destroy(SystemTutorial $tutorial): RedirectResponse
    {
        $tutorial->delete();

        return redirect()->route('admin.tutorials.index')
            ->with('success', __('Tutorial deleted successfully.'));
    }

    private function validateTutorial(Request $request): array
    {
        if ($request->filled('video_url') && is_string($request->input('video_url'))) {
            $rawUrl = trim($request->input('video_url'));
            if ($rawUrl !== '' && ! preg_match('/^https?:\/\//i', $rawUrl) && preg_match(SystemTutorial::YOUTUBE_URL_REGEX, $rawUrl)) {
                $request->merge(['video_url' => 'https://' . $rawUrl]);
            }
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'video_url' => [
                'required',
                'string',
                'url:http,https',
                'max:2048',
                'regex:' . SystemTutorial::YOUTUBE_URL_REGEX,
            ],
            'order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
            'target_user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', 'teacher')),
            ],
        ], [
            'video_url.regex' => __('Please enter a valid YouTube video URL.'),
        ]);

        $validated['order'] = (int) ($validated['order'] ?? 0);
        $validated['is_active'] = $request->boolean('is_active');
        $validated['target_user_id'] = ($validated['target_user_id'] ?? null) ?: null;

        return $validated;
    }
}
