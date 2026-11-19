<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Playlist;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlaylistManagementController extends Controller
{
    public function index(Request $request)
    {
        $query = Playlist::with(['subject.user', 'groups:id,name'])->withCount([
            'materials',
            'views',
            'students',
            'students as paid_students_count' => function ($query) {
                $query->where('playlist_student.has_paid', true);
            },
        ]);

        if ($request->filled('search')) {
            $safe = addcslashes($request->search, '%_\\');
            $query->where('name', 'like', "%{$safe}%");
        }

        if ($request->filled('teacher_id')) {
            $query->whereHas('subject', function($q) use ($request) {
                $q->where('user_id', $request->teacher_id);
            });
        }

        $playlists = $query->latest()->paginate(20)->withQueryString();
        $teachers = User::where('role', 'teacher')->orderBy('name')->get();

        return view('admin.platform.playlists.index', compact('playlists', 'teachers'));
    }

    public function show(Playlist $playlist)
    {
        $playlist->load(['subject.user', 'groups:id,name', 'students:id,full_name,phone', 'subject.students' => function ($query) {
            $query->select('students.id', 'students.full_name', 'students.phone');
        }, 'materials' => function ($q) {
            $q->withCount(['views as unique_views_count' => function ($query) {
                $query->select(DB::raw('count(distinct(student_id))'));
            }]);
        }]);

        $playlist->loadCount(['materials', 'views', 'students']);

        $watchers = DB::table('video_views')
            ->join('materiales', 'materiales.id', '=', 'video_views.material_id')
            ->leftJoin('student_subjects', function ($join) use ($playlist) {
                $join->on('student_subjects.student_id', '=', 'video_views.student_id')
                    ->where('student_subjects.subject_id', $playlist->subject_id);
            })
            ->leftJoin('groups', 'groups.id', '=', 'student_subjects.group_id')
            ->leftJoin('students', 'students.id', '=', 'video_views.student_id')
            ->where('materiales.playlist_id', $playlist->id)
            ->select([
                'video_views.student_id',
                'students.full_name',
                'students.phone',
                'groups.name as group_name',
                DB::raw('count(*) as views_count'),
                DB::raw('MAX(video_views.created_at) as last_watched_at'),
            ])
            ->groupBy('video_views.student_id', 'students.full_name', 'students.phone', 'groups.name')
            ->orderByDesc('views_count')
            ->get();

        return view('admin.platform.playlists.show', compact('playlist', 'watchers'));
    }

    public function toggle(Playlist $playlist)
    {
        $playlist->update(['is_active' => !$playlist->is_active]);
        return back()->with('success', 'Playlist status updated successfully.');
    }
}
