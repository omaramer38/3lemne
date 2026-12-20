<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PublicVideoController extends Controller
{
    public function entry(string $token): View|RedirectResponse
    {
        $material = Material::where('public_token', $token)
            ->where('file_type', 'youtube_video')
            ->with('playlist')
            ->firstOrFail();

        if ($redirect = $this->redirectPlaylistVideosToStudentArea($material)) {
            return $redirect;
        }

        if (!$material->is_active) {
            abort(403, 'This video is currently unavailable.');
        }

        if (session()->has('verified_video_' . $material->id)) {
            return redirect()->route('public.videos.watch', $token);
        }

        return view('public.videos.entry', compact('material'));
    }

    public function verify(Request $request, string $token): RedirectResponse
    {
        $material = Material::where('public_token', $token)
            ->where('file_type', 'youtube_video')
            ->with('playlist')
            ->firstOrFail();

        if ($redirect = $this->redirectPlaylistVideosToStudentArea($material)) {
            return $redirect;
        }

        $validated = $request->validate([
            'phone' => 'required|string|max:50',
        ]);

        // Normalize phone number: trim and convert Arabic/Persian digits
        $phone = strtr(trim($validated['phone']), [
            '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
            '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
        ]);

        $student = Student::where('phone', $phone)->first();

        if (!$student || !$student->subjects()->whereKey($material->subject_id)->exists()) {
            return back()->withErrors([
                'phone' => 'رقم الموبايل غير مسجل في هذه المادة.',
            ])->withInput();
        }

        $playlist = $material->playlist;
        if ($playlist) {
            // Check Access Scope
            if ($playlist->access_scope === 'groups') {
                $studentGroup = $student->subjects()->whereKey($material->subject_id)->first()->pivot->group_id;
                if (!$playlist->groups()->where('group_id', $studentGroup)->exists()) {
                    return back()->withErrors(['phone' => 'ليس لديك صلاحية لمشاهدة فيديوهات هذه الوحدة (غير مخصصة لمجموعتك).'])->withInput();
                }
            } elseif ($playlist->access_scope === 'students') {
                if (!$playlist->students()->where('student_id', $student->id)->exists()) {
                    return back()->withErrors(['phone' => 'ليس لديك صلاحية لمشاهدة فيديوهات هذه الوحدة.'])->withInput();
                }
            }

            // Check Specific Payment
            if ($playlist->requires_payment) {
                $hasPaidPlaylist = $playlist->students()->where('student_id', $student->id)->wherePivot('has_paid', true)->exists();
                if (!$hasPaidPlaylist) {
                    return back()->withErrors(['phone' => 'يجب سداد اشتراك هذه الوحدة لمشاهدة الفيديو.'])->withInput();
                }
            }
        }

        // If no specific payment required for playlist, fallback to monthly
        if (!$playlist || !$playlist->requires_payment) {
            $paidThisMonth = $student->payments()
                ->where('subject_id', $material->subject_id)
                ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->exists();

            if (!$paidThisMonth) {
                return back()->withErrors([
                    'phone' => 'لم يتم سداد اشتراك هذا الشهر لهذه المادة.',
                ])->withInput();
            }
        }

        session()->put('verified_video_' . $material->id, $student->id);

        return redirect()->route('public.videos.watch', $token);
    }

    public function watch(string $token): View|RedirectResponse
    {
        // Global system check
        if (!\App\Models\Setting::get('video_system_active', '1')) {
            abort(503, 'نظام الفيديوهات متوقف مؤقتاً لإجراء صيانة أو لتقليل الضغط على السيرفر. برجاء المحاولة لاحقاً.');
        }

        $material = Material::where('public_token', $token)
            ->where('file_type', 'youtube_video')
            ->with('playlist')
            ->firstOrFail();

        if ($redirect = $this->redirectPlaylistVideosToStudentArea($material)) {
            return $redirect;
        }

        if (!$material->is_active) {
            abort(403, 'هذا الفيديو غير متاح حالياً.');
        }

        if ($material->playlist && !$material->playlist->is_active) {
            abort(403, 'الوصول لهذه القائمة متوقف حالياً من قبل الإدارة.');
        }

        if (!session()->has('verified_video_' . $material->id)) {
            return redirect()->route('public.videos.entry', $token);
        }

        $studentId = session()->get('verified_video_' . $material->id);
        $student = Student::findOrFail($studentId);

        // Record View
        \App\Models\VideoView::create([
            'student_id' => $student->id,
            'material_id' => $material->id,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return view('public.videos.watch', compact('material', 'student'));
    }

    private function redirectPlaylistVideosToStudentArea(Material $material): ?RedirectResponse
    {
        if (!$material->playlist_id) {
            return null;
        }

        $user = auth()->user();
        $student = $user?->student;

        if ($user && $user->role === 'student' && $student && $student->canWatchMaterial($material)) {
            return redirect()->route('student.materials.watch', $material);
        }

        return redirect()
            ->route('login')
            ->with('status', 'This playlist video is available only inside the student account.');
    }
}
