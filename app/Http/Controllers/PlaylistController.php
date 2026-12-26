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
        $maxPlaylists = Playlist::maxPerSubject();

        $created = DB::transaction(function () use ($subject, $validated, $maxPlaylists) {
            if ($subject->playlists()->count() >= $maxPlaylists) {
                return null;
            }

            $requiresPayment = (bool) ($validated['requires_payment'] ?? false);

            $playlist = $subject->playlists()->create([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'price' => $requiresPayment ? (int) ($validated['price'] ?? 0) : 0,
                'access_scope' => $validated['access_scope'],
                'requires_payment' => $requiresPayment,
            ]);

            $this->syncAccess($playlist, $validated, isNew: true);

            return $playlist;
        });

        if (! $created) {
            $msg = app()->getLocale() === 'ar'
                ? "وصلت للحد الأقصى لعدد قوائم التشغيل في هذه المادة ({$maxPlaylists} قائمة)."
                : __('You have reached the maximum number of playlists allowed for this subject (:max).', ['max' => $maxPlaylists]);

            return redirect()
                ->to(route('subjects.show', $subject) . '#playlists')
                ->withErrors(['name' => $msg])
                ->with('error', $msg)
                ->withInput();
        }

        return redirect()
            ->to(route('subjects.show', $subject) . '#playlists')
            ->with('success', app()->getLocale() === 'ar'
                ? 'تم إنشاء قائمة التشغيل بنجاح.'
                : __('Playlist created successfully.'));
    }

    public function destroy(Playlist $playlist)
    {
        $playlist->loadMissing('subject:id,user_id');
        $subject = $playlist->subject;
        abort_unless($subject, 404);

        $this->authorize('update', $subject);

        DB::transaction(function () use ($playlist) {
            $playlist->delete();
        });

        return redirect()
            ->to(route('subjects.show', $subject) . '#playlists')
            ->with('success', app()->getLocale() === 'ar'
                ? 'تم حذف قائمة التشغيل بنجاح.'
                : __('Playlist deleted successfully.'));
    }

    public function manageAccess(Request $request, Playlist $playlist)
    {
        $playlist->loadMissing('subject:id,user_id');
        $subject = $playlist->subject;
        abort_unless($subject, 404);

        $this->authorize('update', $subject);

        $validated = $request->validate([
            'paid_students' => ['sometimes', 'array', 'max:500'],
            'paid_students.*' => [
                'integer',
                'distinct',
                Rule::exists('student_subjects', 'student_id')
                    ->where(fn ($query) => $query->where('subject_id', $playlist->subject_id)),
            ],
        ]);

        $paidStudents = array_values(array_unique(array_map('intval', $validated['paid_students'] ?? [])));
        $now = now();

        DB::transaction(function () use ($playlist, $paidStudents, $now) {
            DB::table('playlist_student')
                ->where('playlist_id', $playlist->id)
                ->update(['has_paid' => false, 'updated_at' => $now]);

            if (! empty($paidStudents)) {
                // Batch update existing pivot rows (works on MySQL & SQLite with zero N+1)
                DB::table('playlist_student')
                    ->where('playlist_id', $playlist->id)
                    ->whereIn('student_id', $paidStudents)
                    ->update(['has_paid' => true, 'updated_at' => $now]);

                $existingIds = DB::table('playlist_student')
                    ->where('playlist_id', $playlist->id)
                    ->whereIn('student_id', $paidStudents)
                    ->pluck('student_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                $missingIds = array_values(array_diff($paidStudents, $existingIds));
                if (! empty($missingIds)) {
                    $rows = array_map(fn (int $studentId) => [
                        'playlist_id' => $playlist->id,
                        'student_id' => $studentId,
                        'has_paid' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ], $missingIds);

                    DB::table('playlist_student')->insert($rows);
                }
            }
        });

        return redirect()
            ->to(route('subjects.show', $subject) . '#playlists')
            ->with('success', app()->getLocale() === 'ar'
                ? 'تم تحديث صلاحيات الوصول وحالات الدفع بنجاح.'
                : __('Access & payments updated successfully.'));
    }

    public function editData(Playlist $playlist)
    {
        $playlist->loadMissing(['subject:id,user_id', 'groups:id', 'students:id']);
        $subject = $playlist->subject;
        abort_unless($subject, 404);

        $this->authorize('update', $subject);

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
        $playlist->loadMissing('subject:id,user_id');
        $subject = $playlist->subject;
        abort_unless($subject, 404);

        $this->authorize('update', $subject);

        $validated = $this->validatePlaylist($request, $subject);

        DB::transaction(function () use ($playlist, $validated) {
            $requiresPayment = (bool) ($validated['requires_payment'] ?? false);

            $playlist->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'price' => $requiresPayment ? (int) ($validated['price'] ?? 0) : 0,
                'access_scope' => $validated['access_scope'],
                'requires_payment' => $requiresPayment,
            ]);

            $this->syncAccess($playlist, $validated, isNew: false);
        });

        return redirect()
            ->to(route('subjects.show', $subject) . '#playlists')
            ->with('success', app()->getLocale() === 'ar'
                ? 'تم تحديث قائمة التشغيل بنجاح.'
                : __('Playlist updated successfully.'));
    }

    private function validatePlaylist(Request $request, Subject $subject): array
    {
        $rawName = $request->input('name');
        if (is_string($rawName)) {
            $request->merge(['name' => trim($rawName)]);
        }

        $rawDescription = $request->input('description');
        if (is_string($rawDescription)) {
            $trimmedDesc = trim($rawDescription);
            $request->merge(['description' => $trimmedDesc === '' ? null : $trimmedDesc]);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'access_scope' => ['required', Rule::in(['all', 'groups', 'students'])],
            'requires_payment' => ['sometimes', 'boolean'],
            'groups' => [Rule::requiredIf($request->input('access_scope') === 'groups'), 'array', 'max:100'],
            'groups.*' => [
                'integer',
                'distinct',
                Rule::exists('groups', 'id')->where(fn ($query) => $query->where('subject_id', $subject->id)),
            ],
            'students' => [Rule::requiredIf($request->input('access_scope') === 'students'), 'array', 'max:500'],
            'students.*' => [
                'integer',
                'distinct',
                Rule::exists('student_subjects', 'student_id')
                    ->where(fn ($query) => $query->where('subject_id', $subject->id)),
            ],
        ]);
    }

    private function syncAccess(Playlist $playlist, array $validated, bool $isNew = false): void
    {
        $scope = $validated['access_scope'];
        $paidStudentIds = $isNew
            ? []
            : $playlist->students()
                ->wherePivot('has_paid', true)
                ->pluck('students.id')
                ->map(fn ($id) => (int) $id)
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
                (int) $studentId => ['has_paid' => in_array((int) $studentId, $paidStudentIds, true)],
            ])
            ->all();

        $playlist->students()->sync($students);
    }
}
