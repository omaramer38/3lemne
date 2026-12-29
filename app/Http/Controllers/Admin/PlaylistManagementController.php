<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Playlist;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PlaylistManagementController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'teacher_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('role', 'teacher'),
            ],
            'status' => ['nullable', Rule::in(['active', 'stopped'])],
        ]);

        $search = isset($validated['search']) ? trim($validated['search']) : '';
        $teacherId = $validated['teacher_id'] ?? null;
        $status = $validated['status'] ?? null;

        $query = Playlist::query()
            ->select(['id', 'subject_id', 'name', 'access_scope', 'requires_payment', 'price', 'is_active', 'created_at'])
            ->with([
                'subject' => fn ($q) => $q->select(['id', 'name', 'user_id'])
                    ->withCount('students')
                    ->with('user:id,name,email'),
            ])
            ->withCount([
                'materials',
                'materials as videos_count' => fn ($q) => $q->whereIn('file_type', ['youtube_video', 'bunny_video']),
                'views',
                'students',
                'students as paid_students_count' => fn ($q) => $q->where('playlist_student.has_paid', true),
            ]);

        if ($search !== '') {
            $safe = addcslashes($search, '%_\\');
            $isEmailQuery = str_contains($search, '@');

            $query->where(function ($q) use ($safe, $isEmailQuery) {
                if ($isEmailQuery) {
                    $q->whereHas('subject.user', fn ($uq) => $uq->where('email', 'like', "{$safe}%"));
                } else {
                    $q->where('name', 'like', "%{$safe}%")
                        ->orWhereHas('subject.user', function ($uq) use ($safe) {
                            $uq->where('name', 'like', "%{$safe}%")
                                ->orWhere('email', 'like', "{$safe}%");
                        });
                }
            });
        }

        if ($teacherId !== null) {
            $query->whereHas('subject', fn ($q) => $q->where('user_id', $teacherId));
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'stopped') {
            $query->where('is_active', false);
        }

        $playlists = $query->latest('created_at')->paginate(20)->withQueryString();

        // Compute eligible students for group-scoped free playlists in ONE batched query (zero N+1).
        $groupPlaylistIds = $playlists->getCollection()
            ->filter(fn (Playlist $p) => $p->access_scope === 'groups' && ! $p->requires_payment)
            ->pluck('id')
            ->all();

        $groupCounts = [];
        if ($groupPlaylistIds !== []) {
            $groupCounts = DB::table('playlists')
                ->join('group_playlist', 'group_playlist.playlist_id', '=', 'playlists.id')
                ->join('student_subjects', function ($join) {
                    $join->on('student_subjects.subject_id', '=', 'playlists.subject_id')
                        ->on('student_subjects.group_id', '=', 'group_playlist.group_id')
                        ->whereNull('student_subjects.deleted_at');
                })
                ->join('students', function ($join) {
                    $join->on('students.id', '=', 'student_subjects.student_id')
                        ->whereNull('students.deleted_at');
                })
                ->whereIn('playlists.id', $groupPlaylistIds)
                ->groupBy('playlists.id')
                ->selectRaw('playlists.id, COUNT(DISTINCT student_subjects.student_id) as eligible_count')
                ->pluck('eligible_count', 'id')
                ->map(fn ($v) => (int) $v)
                ->all();
        }

        $playlists->getCollection()->transform(function (Playlist $playlist) use ($groupCounts) {
            $playlist->eligible_group_students_count = $groupCounts[$playlist->id] ?? 0;

            return $playlist;
        });

        $hasFilters = $search !== '' || $teacherId !== null || $status !== null;

        $totalPlaylists = Cache::remember(
            'admin:playlists_total_count',
            60,
            fn () => Playlist::count()
        );

        $teachers = Cache::remember(
            'admin:teachers_filter_list',
            300,
            fn () => User::where('role', 'teacher')
                ->select(['id', 'name'])
                ->orderBy('name')
                ->get()
        );

        return view('admin.platform.playlists.index', compact('playlists', 'teachers', 'totalPlaylists', 'hasFilters'));
    }

    public function show(Playlist $playlist)
    {
        $playlist->load([
            'subject.user:id,name,email',
            'groups:id,name',
            'students:id,full_name,phone',
            'subject.students' => fn ($query) => $query->select('students.id', 'students.full_name', 'students.phone'),
            'materials' => fn ($q) => $q->withCount([
                'views as unique_views_count' => fn ($query) => $query->select(DB::raw('count(distinct(student_id))')),
            ]),
        ]);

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
            ->paginate(30)
            ->withQueryString();

        return view('admin.platform.playlists.show', compact('playlist', 'watchers'));
    }

    public function toggle(Playlist $playlist)
    {
        $playlist->update(['is_active' => !$playlist->is_active]);
        Cache::forget('admin:playlists_total_count');

        return back()->with('success', __('Playlist status updated successfully.'));
    }
}
