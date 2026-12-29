<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\Playlist;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StudentPlaylistController extends Controller
{
    public function show(Request $request, Playlist $playlist): View
    {
        $playlist->load([
            'subject:id,name',
            'groups:id',
        ])->loadCount([
            'materials as active_materials_count' => fn ($query) => $query->where('is_active', true),
        ]);

        $student = $this->resolveStudent($request, $playlist);

        if ($student) {
            // Strictly load ONLY this student's pivot row (prevents RAM bomb on large playlists)
            $playlist->load([
                'students' => fn ($sq) => $sq->where('students.id', $student->id)->select('students.id'),
            ]);
            $playlist->setRelation('subject', $playlist->subject);
        }

        if (!$student || !$student->canAccessPlaylist($playlist)) {
            $this->forgetPlaylistSession($request, $playlist);

            return view('student.playlists.entry', compact('playlist'));
        }

        // Only load active material rows AFTER access is verified
        $playlist->load([
            'materials' => function ($query) {
                $query->where('is_active', true)
                    ->select(['id', 'subject_id', 'playlist_id', 'name', 'file_type', 'created_at'])
                    ->orderBy('created_at');
            },
        ]);

        $isPublicAccess = !$this->resolveAuthenticatedStudent($request);

        $videoIds = $playlist->materials
            ->filter(fn (Material $m) => $m->isVideo())
            ->pluck('id')
            ->all();

        $watchedMaterialIds = empty($videoIds)
            ? []
            : $student->videoViews()
                ->whereIn('material_id', $videoIds)
                ->distinct()
                ->pluck('material_id')
                ->map(fn ($id) => (int) $id)
                ->all();
        $watchedMaterialSet = array_flip($watchedMaterialIds);

        return view('student.playlists.show', compact(
            'playlist',
            'student',
            'isPublicAccess',
            'watchedMaterialIds',
            'watchedMaterialSet'
        ));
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

        if ($student) {
            $playlist->loadMissing(['subject:id,user_id', 'groups:id']);
            $playlist->load([
                'students' => fn ($sq) => $sq->where('students.id', $student->id)->select('students.id'),
            ]);
        }

        if (!$student || !$student->isEnrolledInSubject($playlist->subject) || !$student->canAccessPlaylist($playlist)) {
            return back()->withErrors([
                'phone' => __('لا يمكن فتح القائمة بهذا الرقم. تأكد من تسجيلك في المادة وإتمام الدفع المطلوب.'),
            ])->withInput();
        }

        $request->session()->put($this->playlistSessionKey($playlist), $student->id);

        return redirect()->route('student.playlists.show', $playlist);
    }

    public function watch(Request $request, Material $material, \App\Services\BunnyStreamService $bunnyStream): View|RedirectResponse
    {
        abort_unless($material->isVideo(), 404);

        $material->loadMissing(['subject.teacher.plan', 'playlist:id,subject_id,name,access_scope,requires_payment,is_active']);

        $student = $this->resolveStudent($request, $material->playlist);

        if (!$student) {
            if ($material->playlist) {
                return redirect()
                    ->route('student.playlists.show', $material->playlist)
                    ->with('status', 'سجل برقم الهاتف أولاً للدخول إلى البلاي ليست ومشاهدة الفيديوهات.');
            }

            abort(403, 'Unauthorized video access.');
        }

        // Strictly scope playlist pivot relations to THIS student only (closes RAM bomb & privacy leak)
        if ($material->playlist) {
            $material->playlist->load([
                'groups:id',
                'students' => fn ($sq) => $sq->where('students.id', $student->id)->select('students.id'),
            ]);
            $material->playlist->setRelation('subject', $material->subject);
        }

        abort_unless($student->canWatchMaterial($material), 403, 'Unauthorized video access.');

        $teacher = $material->subject?->teacher;
        $plan = $teacher?->plan;

        if ($material->isBunnyVideo()) {
            abort_unless($teacher, 404, 'Video is currently unavailable.');
            abort_unless($bunnyStream->isConfigured(), 503, 'Protected video service is currently unavailable.');
        }

        // Smart viewing session window: refreshing / losing internet / finishing the video
        // within the same window will NOT consume another view or double-count bandwidth.
        $durationMinutes = (int) ceil(((int) ($material->video_duration_seconds ?? 0)) / 60);
        $sessionWindowHours = $durationMinutes > 0
            ? min(6, max(2, (int) ceil(($durationMinutes * 2) / 60)))
            : 4;
        $windowCutoff = now()->subHours($sessionWindowHours);

        $maxViews = (int) ($material->max_views_per_student ?? $plan?->max_video_views_per_student ?? 0);
        $signedEmbedUrl = null;
        $usedViews = 0;

        // Atomic lock prevents race conditions (e.g. opening 5 tabs at once to bypass view/bandwidth limits)
        $lock = Cache::lock("video_watch:{$material->id}:{$student->id}", 5);

        $result = $lock->block(5, function () use (
            $material,
            $student,
            $teacher,
            $plan,
            $bunnyStream,
            $windowCutoff,
            $maxViews,
            $request
        ) {
            // Single aggregate query instead of separate latest() + count() queries
            $viewStats = $material->views()
                ->where('student_id', $student->id)
                ->selectRaw('COUNT(*) as total, MAX(created_at) as latest_at')
                ->first();

            $usedViews = (int) ($viewStats?->total ?? 0);
            $latestViewAt = $viewStats?->latest_at;
            $isActiveSession = $latestViewAt && \Carbon\Carbon::parse($latestViewAt)->greaterThanOrEqualTo($windowCutoff);

            if ($maxViews > 0 && !$isActiveSession && $usedViews >= $maxViews) {
                return ['error' => app()->getLocale() === 'ar'
                    ? "لقد استنفدت عدد المشاهدات المسموح بها لهذا الفيديو ({$maxViews} مرات)."
                    : "You have reached the maximum allowed views ({$maxViews}) for this video."];
            }

            $signedEmbedUrl = null;
            if ($material->isBunnyVideo() && $teacher) {
                $videoSystemActive = (string) \App\Models\Setting::get('video_system_active', '1') === '1';
                if (!$videoSystemActive) {
                    return ['error' => app()->getLocale() === 'ar'
                        ? 'نظام تشغيل الفيديو متوقف مؤقتاً للصيانة. يرجى المحاولة لاحقاً.'
                        : 'Video playback is temporarily paused by administration.'];
                }

                $usage = \App\Models\TeacherVideoUsage::forTeacherCurrentMonth($teacher->id);
                $planBandwidthGb = (float) ($plan?->video_bandwidth_gb ?? 0);
                $bandwidthLimitBytes = $planBandwidthGb > 0
                    ? $usage->effectiveBandwidthLimitBytes($planBandwidthGb)
                    : 0;

                if (!$isActiveSession && $bandwidthLimitBytes > 0 && (int) $usage->estimated_bandwidth_bytes >= $bandwidthLimitBytes) {
                    return ['error' => app()->getLocale() === 'ar'
                        ? 'تم الوصول للحد الأقصى لمشاهدات الفيديو هذا الشهر لهذه المادة. يرجى التواصل مع المدرس.'
                        : 'Monthly video bandwidth quota reached for this teacher.'];
                }

                $signedEmbedUrl = $bunnyStream->buildSignedEmbedUrl($material->external_video_id);

                if (!$isActiveSession) {
                    $estimatedBytes = max(50 * 1024 * 1024, min((int) $material->file_size_bytes, 350 * 1024 * 1024));
                    \App\Models\TeacherVideoUsage::recordPlaybackAtomic($teacher->id, $estimatedBytes);
                }
            }

            if (!$isActiveSession) {
                $material->views()->create([
                    'student_id' => $student->id,
                    'ip_address' => $request->ip(),
                    'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
                ]);
                $usedViews++;
            }

            return [
                'usedViews' => $usedViews,
                'signedEmbedUrl' => $signedEmbedUrl,
            ];
        });

        if (isset($result['error'])) {
            abort(403, $result['error']);
        }

        $usedViews = $result['usedViews'];
        $signedEmbedUrl = $result['signedEmbedUrl'];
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
