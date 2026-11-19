<?php

namespace App\Http\Controllers;

use App\Models\Playlist;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PlaylistController extends Controller
{
    public function store(Request $request, Subject $subject)
    {
        $this->authorize('update', $subject);

        $validated = $this->validatePlaylist($request, $subject);

        DB::transaction(function () use ($subject, $validated) {
            $playlist = $subject->playlists()->create([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'price' => (int) ($validated['price'] ?? 0),
                'access_scope' => $validated['access_scope'],
                'requires_payment' => (bool) ($validated['requires_payment'] ?? false),
            ]);

            $this->syncAccess($playlist, $validated);
        });

        return back()->with('success', 'Playlist created successfully.');
    }

    public function destroy(Playlist $playlist)
    {
        $this->authorize('update', $playlist->subject);

        $playlist->delete();

        return back()->with('success', 'Playlist deleted successfully.');
    }

    public function manageAccess(Request $request, Playlist $playlist)
    {
        $this->authorize('update', $playlist->subject);

        $validated = $request->validate([
            'paid_students' => ['array'],
            'paid_students.*' => [
                'integer',
                Rule::exists('student_subjects', 'student_id')
                    ->where(fn ($query) => $query->where('subject_id', $playlist->subject_id)),
            ],
        ]);

        $paidStudents = $validated['paid_students'] ?? [];

        DB::transaction(function () use ($playlist, $paidStudents) {
            DB::table('playlist_student')
                ->where('playlist_id', $playlist->id)
                ->update(['has_paid' => false, 'updated_at' => now()]);

            foreach ($paidStudents as $studentId) {
                DB::table('playlist_student')->updateOrInsert(
                    ['playlist_id' => $playlist->id, 'student_id' => $studentId],
                    ['has_paid' => true, 'updated_at' => now()]
                );
            }
        });

        return back()->with('success', 'Access & payments updated successfully.');
    }

    public function editData(Playlist $playlist)
    {
        $this->authorize('update', $playlist->subject);

        $playlist->loadMissing(['groups:id', 'students:id']);

        return response()->json([
            'name' => $playlist->name,
            'description' => $playlist->description ?? '',
            'price' => $playlist->price,
            'access_scope' => $playlist->access_scope,
            'requires_payment' => $playlist->requires_payment,
            'groups' => $playlist->groups->pluck('id')->values(),
            'students' => $playlist->students->pluck('id')->values(),
        ]);
    }

    public function update(Request $request, Playlist $playlist)
    {
        $this->authorize('update', $playlist->subject);

        $validated = $this->validatePlaylist($request, $playlist->subject);

        DB::transaction(function () use ($playlist, $validated) {
            $playlist->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'price' => (int) ($validated['price'] ?? 0),
                'access_scope' => $validated['access_scope'],
                'requires_payment' => (bool) ($validated['requires_payment'] ?? false),
            ]);

            $this->syncAccess($playlist, $validated);
        });

        return back()->with('success', 'Playlist updated successfully.');
    }

    private function validatePlaylist(Request $request, Subject $subject): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['nullable', 'integer', 'min:0'],
            'access_scope' => ['required', Rule::in(['all', 'groups', 'students'])],
            'requires_payment' => ['sometimes', 'boolean'],
            'groups' => [Rule::requiredIf($request->input('access_scope') === 'groups'), 'array'],
            'groups.*' => [
                'integer',
                'distinct',
                Rule::exists('groups', 'id')->where(fn ($query) => $query->where('subject_id', $subject->id)),
            ],
            'students' => [Rule::requiredIf($request->input('access_scope') === 'students'), 'array'],
            'students.*' => [
                'integer',
                'distinct',
                Rule::exists('student_subjects', 'student_id')
                    ->where(fn ($query) => $query->where('subject_id', $subject->id)),
            ],
        ]);
    }

    private function syncAccess(Playlist $playlist, array $validated): void
    {
        $scope = $validated['access_scope'];
        $paidStudentIds = $playlist->students()
            ->wherePivot('has_paid', true)
            ->pluck('students.id')
            ->all();

        $playlist->groups()->sync($scope === 'groups' ? ($validated['groups'] ?? []) : []);

        if ($scope !== 'students') {
            $paidStudents = ($validated['requires_payment'] ?? false)
                ? collect($paidStudentIds)
                    ->mapWithKeys(fn ($studentId) => [$studentId => ['has_paid' => true]])
                    ->all()
                : [];

            $playlist->students()->sync($paidStudents);

            return;
        }

        $students = collect($validated['students'] ?? [])
            ->mapWithKeys(fn ($studentId) => [
                $studentId => ['has_paid' => in_array((int) $studentId, $paidStudentIds, true)],
            ])
            ->all();

        $playlist->students()->sync($students);
    }
}
