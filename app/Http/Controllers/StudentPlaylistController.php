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

    public function watch(Request $request, Material $material): View|RedirectResponse
    {
        abort_unless($material->file_type === 'youtube_video', 404);

        $material->loadMissing(['subject', 'playlist']);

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

        $material->views()->create([
            'student_id' => $student->id,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        $isPublicAccess = !$this->resolveAuthenticatedStudent($request);

        return view('student.videos.watch', compact('material', 'student', 'isPublicAccess'));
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
