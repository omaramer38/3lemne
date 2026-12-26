<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\Subject;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class GroupController extends Controller
{
    public function store(Request $request, Subject $subject)
    {
        $this->authorize('update', $subject);

        $rawName = $request->input('name');
        if (is_string($rawName)) {
            $request->merge(['name' => trim($rawName)]);
        }

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('groups', 'name')->where(fn ($q) => $q->where('subject_id', $subject->id)),
            ],
        ], [
            'name.required' => __('Please enter a group name.'),
            'name.max' => __('Group name must not exceed 255 characters.'),
            'name.unique' => __('A group with this name already exists in this subject.'),
        ]);

        $maxGroups = Group::maxGroupsPerSubject();

        try {
            $created = DB::transaction(function () use ($subject, $validated, $maxGroups) {
                $currentCount = $subject->groups()->count();
                if ($currentCount >= $maxGroups) {
                    return null;
                }

                return $subject->groups()->create([
                    'name' => $validated['name'],
                ]);
            });
        } catch (UniqueConstraintViolationException $e) {
            return redirect()
                ->to(route('subjects.show', $subject) . '#groups')
                ->withErrors(['name' => __('A group with this name already exists in this subject.')])
                ->withInput();
        }

        if (! $created) {
            return redirect()
                ->to(route('subjects.show', $subject) . '#groups')
                ->withErrors([
                    'name' => app()->getLocale() === 'ar'
                        ? "وصلت للحد الأقصى لعدد المجموعات في هذه المادة ({$maxGroups} مجموعة)."
                        : __('You have reached the maximum number of groups allowed for this subject (:max).', ['max' => $maxGroups]),
                ])
                ->withInput();
        }

        return redirect()
            ->to(route('subjects.show', $subject) . '#groups')
            ->with('success', app()->getLocale() === 'ar'
                ? 'تم إنشاء المجموعة بنجاح.'
                : __('Group created successfully.'));
    }

    public function update(Request $request, Group $group)
    {
        $group->loadMissing('subject:id,user_id');
        $subject = $group->subject;
        abort_unless($subject, 404);

        $this->authorize('update', $subject);

        $rawName = $request->input('name');
        if (is_string($rawName)) {
            $request->merge(['name' => trim($rawName)]);
        }

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('groups', 'name')
                    ->where(fn ($q) => $q->where('subject_id', $subject->id))
                    ->ignore($group->id),
            ],
        ], [
            'name.required' => __('Please enter a group name.'),
            'name.max' => __('Group name must not exceed 255 characters.'),
            'name.unique' => __('A group with this name already exists in this subject.'),
        ]);

        try {
            $group->update(['name' => $validated['name']]);
        } catch (UniqueConstraintViolationException $e) {
            return redirect()
                ->to(route('subjects.show', $subject) . '#groups')
                ->withErrors(['name' => __('A group with this name already exists in this subject.')])
                ->withInput();
        }

        return redirect()
            ->to(route('subjects.show', $subject) . '#groups')
            ->with('success', app()->getLocale() === 'ar'
                ? 'تم تعديل اسم المجموعة بنجاح.'
                : __('Group updated successfully.'));
    }

    public function destroy(Group $group)
    {
        $group->loadMissing('subject:id,user_id');
        $subject = $group->subject;
        abort_unless($subject, 404);

        $this->authorize('update', $subject);

        $groupId = $group->id;
        $teacherId = $subject->user_id;

        $affectedQuizIds = DB::table('group_quiz')
            ->where('group_id', $groupId)
            ->pluck('quiz_id')
            ->all();

        DB::transaction(function () use ($group) {
            $group->delete();
        });

        // Clear stale cached quiz analytics, live counters, & student hub shared cache
        foreach ($affectedQuizIds as $quizId) {
            Cache::forget("quiz_analysis:{$quizId}:group:{$groupId}");
            Cache::forget("quiz_analysis:{$quizId}:group:all");
        }
        Cache::forget("teacher_live_quizzes:{$teacherId}");
        \App\Services\StudentPortalCache::forgetSubjectQuizzes((int) $subject->id);
        \App\Services\StudentPortalCache::forgetSubjectAssignments((int) $subject->id);

        return redirect()
            ->to(route('subjects.show', $subject) . '#groups')
            ->with('success', app()->getLocale() === 'ar'
                ? 'تم حذف المجموعة بنجاح.'
                : __('Group deleted successfully.'));
    }
}
