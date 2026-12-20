<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\Playlist;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StudentPlaylistController extends Controller
{
    public function show(Request $request, Playlist $playlist): View
    {
        $playlist->load([
            'subject:id,name',
            'materials' => function ($query) {
                $query->where('is_active', true)->orderBy('created_at');
            },
        ]);

        $student = $this->resolveStudent($request, $playlist);

        if (!$student || !$student->canAccessPlaylist($playlist)) {
            $this->forgetPlaylistSession($request, $playlist);

            return view('student.playlists.entry', compact('playlist'));
        }

        $isPublicAccess = !$this->resolveAuthenticatedStudent($request);

        $watchedMaterialIds = $student->videoViews()
            ->whereIn('material_id', $playlist->materials->pluck('id'))
            ->pluck('material_id')
            ->unique()
            ->toArray();

        return view('student.playlists.show', compact('playlist', 'student', 'isPublicAccess', 'watchedMaterialIds'));
    }

    public function verify(Request $request, Playlist $playlist): RedirectResponse
    {
        $validated = $request->validate([
            'phone' => 'required|string|max:50',
        ]);

        // Normalize phone number: trim and convert Arabic/Persian digits
        $phone = strtr(trim($validated['phone']), [
            '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
            '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
        ]);

        $student = Student::where('phone', $phone)->first();

        if (!$student || !$student->isEnrolledInSubject($playlist->subject)) {
            return back()->withErrors([
                'phone' => 'رقم الهاتف غير مسجل ضمن طلاب هذه المادة.',
            ])->withInput();
        }

        if (!$student->canAccessPlaylist($playlist)) {
            return back()->withErrors([
                'phone' => 'هذا الطالب لا يملك صلاحية الوصول لهذه البلاي ليست أو لم يتم تسجيل الدفع المطلوب.',
            ])->withInput();
        }

        $request->session()->put($this->playlistSessionKey($playlist), $student->id);

        return redirect()->route('student.playlists.show', $playlist);
    }

    public function watch(Request $request, Material $material, \App\Services\BunnyStreamService $bunnyStream): View|RedirectResponse
    {
        abort_unless($material->isVideo(), 404);

        $material->loadMissing(['subject.teacher.plan', 'playlist']);

        $student = $this->resolveStudent($request, $material->playlist);

        if (!$student) {
            if ($material->playlist) {
                return redirect()
                    ->route('student.playlists.show', $material->playlist)
                    ->with('status', 'سجل برقم الهاتف أولاً للدخول إلى البلاي ليست ومشاهدة الفيديوهات.');
            }

            abort(403, 'Unauthorized video access.');
        }

        abort_unless($student->canWatchMaterial($material), 403, 'Unauthorized video access.');

        $teacher = $material->subject?->teacher;
        $plan = $teacher?->plan;

        // Smart viewing session window: refreshing / losing internet / finishing the video
        // within the same window will NOT consume another view or double-count bandwidth.
        $durationMinutes = (int) ceil(((int) ($material->video_duration_seconds ?? 0)) / 60);
        $sessionWindowHours = $durationMinutes > 0
            ? min(6, max(2, (int) ceil(($durationMinutes * 2) / 60)))
            : 4;
        $windowCutoff = now()->subHours($sessionWindowHours);

        $latestViewAt = $material->views()
            ->where('student_id', $student->id)
            ->latest('created_at')
            ->value('created_at');

        $isActiveSession = $latestViewAt && \Carbon\Carbon::parse($latestViewAt)->greaterThanOrEqualTo($windowCutoff);

        // Enforce per-student view limit (material override -> plan default -> 0 unlimited)
        $maxViews = (int) ($material->max_views_per_student ?? $plan?->max_video_views_per_student ?? 0);
        $usedViews = (int) $material->views()->where('student_id', $student->id)->count();

        if ($maxViews > 0 && !$isActiveSession && $usedViews >= $maxViews) {
            abort(403, app()->getLocale() === 'ar'
                ? "لقد استنفدت عدد المشاهدات المسموح بها لهذا الفيديو ({$maxViews} مرات)."
                : "You have reached the maximum allowed views ({$maxViews}) for this video.");
        }

        $signedEmbedUrl = null;
        if ($material->isBunnyVideo()) {
            abort_unless($bunnyStream->isConfigured(), 503, 'Protected video service is currently unavailable.');

            $usage = \App\Models\TeacherVideoUsage::forTeacherCurrentMonth($teacher->id);
            $planBandwidthGb = (float) ($plan?->video_bandwidth_gb ?? 0);
            $bandwidthLimitBytes = $planBandwidthGb > 0
                ? $usage->effectiveBandwidthLimitBytes($planBandwidthGb)
                : 0;

            // Hard teacher quota gate (plan quota + any admin bonus GB) — allows finishing an already-active session
            if (!$isActiveSession && $bandwidthLimitBytes > 0 && (int) $usage->estimated_bandwidth_bytes >= $bandwidthLimitBytes) {
                abort(403, app()->getLocale() === 'ar'
                    ? 'تم الوصول للحد الأقصى لمشاهدات الفيديو هذا الشهر لهذه المادة. يرجى التواصل مع المدرس.'
                    : 'Monthly video bandwidth quota reached for this teacher.');
            }

            $signedEmbedUrl = $bunnyStream->buildSignedEmbedUrl($material->external_video_id);

            // Only count estimated bandwidth once per viewing session (not on every F5 refresh)
            if (!$isActiveSession) {
                $estimatedBytes = max(50 * 1024 * 1024, min((int) $material->file_size_bytes, 350 * 1024 * 1024));
                \App\Models\TeacherVideoUsage::recordPlaybackAtomic($teacher->id, $estimatedBytes);
            }
        }

        if (!$isActiveSession) {
            $material->views()->create([
                'student_id' => $student->id,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
            $usedViews++;
        }

        $isPublicAccess = !$this->resolveAuthenticatedStudent($request);

        return view('student.videos.watch', compact(
            'material',
            'student',
            'isPublicAccess',
            'signedEmbedUrl',
            'usedViews',
            'maxViews',
            'sessionWindowHours'
        ));
    }

    private function resolveStudent(Request $request, ?Playlist $playlist): ?Student
    {
        if ($student = $this->resolveAuthenticatedStudent($request)) {
            return $student;
        }

        if (!$playlist) {
            return null;
        }

        $studentId = $request->session()->get($this->playlistSessionKey($playlist));

        return $studentId ? Student::find($studentId) : null;
    }

    private function resolveAuthenticatedStudent(Request $request): ?Student
    {
        return \Illuminate\Support\Facades\Auth::guard('student')->user();
    }

    private function playlistSessionKey(Playlist $playlist): string
    {
        return 'student_playlist_access_' . $playlist->id;
    }

    private function forgetPlaylistSession(Request $request, Playlist $playlist): void
    {
        $request->session()->forget($this->playlistSessionKey($playlist));
    }
}
