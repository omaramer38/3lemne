<?php

use App\Models\SystemTutorial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeTutAdmin(): User
{
    return User::factory()->create([
        'role' => 'admin',
        'status' => 'active',
        'email_verified_at' => now(),
    ]);
}

function makeTutTeacher(array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'role' => 'teacher',
        'status' => 'active',
        'email_verified_at' => now(),
    ], $overrides));
}

test('non-admin users cannot access tutorials admin pages or search endpoint', function () {
    $teacher = makeTutTeacher();

    $this->actingAs($teacher)
        ->get(route('admin.tutorials.index'))
        ->assertForbidden();

    $this->actingAs($teacher)
        ->get(route('admin.tutorials.teachers-search'))
        ->assertForbidden();
});

test('tutorial validation rejects non-youtube URLs, non-teacher targets and out-of-range fields', function () {
    $admin = makeTutAdmin();
    $otherAdmin = makeTutAdmin();

    $this->actingAs($admin)
        ->post(route('admin.tutorials.store'), [
            'title' => 'Bad Video',
            'description' => str_repeat('a', 2001),
            'video_url' => 'https://example.com/not-youtube',
            'order' => -5,
            'target_user_id' => $otherAdmin->id,
            'is_active' => 1,
        ])
        ->assertSessionHasErrors(['description', 'video_url', 'order', 'target_user_id']);
});

test('store defaults null order to zero and creates valid youtube tutorial', function () {
    $admin = makeTutAdmin();
    $teacher = makeTutTeacher();

    $this->actingAs($admin)
        ->post(route('admin.tutorials.store'), [
            'title' => 'Getting Started',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'order' => null,
            'target_user_id' => $teacher->id,
            'is_active' => 1,
        ])
        ->assertRedirect(route('admin.tutorials.index'));

    $this->assertDatabaseHas('system_tutorials', [
        'title' => 'Getting Started',
        'order' => 0,
        'target_user_id' => $teacher->id,
        'is_active' => 1,
    ]);
});

test('index supports pagination, search, status and audience filters and renders teacher name', function () {
    $admin = makeTutAdmin();
    $teacher = makeTutTeacher(['name' => 'Special Teacher']);

    SystemTutorial::create([
        'title' => 'Global Active Guide',
        'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
        'order' => 1,
        'is_active' => true,
        'target_user_id' => null,
    ]);

    SystemTutorial::create([
        'title' => 'Targeted Hidden Guide',
        'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
        'order' => 2,
        'is_active' => false,
        'target_user_id' => $teacher->id,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.tutorials.index', ['audience' => 'targeted']))
        ->assertOk()
        ->assertSee('Targeted Hidden Guide')
        ->assertSee('Special Teacher')
        ->assertDontSee('Global Active Guide');

    $this->actingAs($admin)
        ->get(route('admin.tutorials.index', ['status' => 'active']))
        ->assertOk()
        ->assertSee('Global Active Guide')
        ->assertDontSee('Targeted Hidden Guide');

    $this->actingAs($admin)
        ->get(route('admin.tutorials.index', ['q' => 'Global']))
        ->assertOk()
        ->assertSee('Global Active Guide')
        ->assertDontSee('Targeted Hidden Guide');
});

test('toggle status flips is_active cleanly', function () {
    $admin = makeTutAdmin();
    $tutorial = SystemTutorial::create([
        'title' => 'Toggle Video',
        'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
        'order' => 0,
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.tutorials.toggle', $tutorial))
        ->assertRedirect(route('admin.tutorials.index'));

    expect($tutorial->fresh()->is_active)->toBeFalse();
});

test('cache stores only global tutorials and latestForUser matches allForUser ordering', function () {
    $teacher = makeTutTeacher();

    SystemTutorial::create([
        'title' => 'Order 2 Newer',
        'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
        'order' => 2,
        'is_active' => true,
        'target_user_id' => null,
    ]);

    SystemTutorial::create([
        'title' => 'Order 1 First',
        'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
        'order' => 1,
        'is_active' => true,
        'target_user_id' => null,
    ]);

    SystemTutorial::create([
        'title' => 'Teacher Only',
        'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
        'order' => 0,
        'is_active' => true,
        'target_user_id' => $teacher->id,
    ]);

    SystemTutorial::forgetActiveCache();

    $cached = SystemTutorial::activeCachedList();
    expect($cached->whereNotNull('target_user_id'))->toHaveCount(0);

    $otherTeacher = makeTutTeacher();
    expect(SystemTutorial::latestForUser($otherTeacher->id)?->title)->toBe('Order 1 First');
    expect(SystemTutorial::latestForUser($teacher->id)?->title)->toBe('Teacher Only');
    expect(SystemTutorial::allForUser($teacher->id)->first()?->title)->toBe('Teacher Only');
});

test('teacher search returns only teachers and create/edit pages render cleanly', function () {
    $admin = makeTutAdmin();
    User::factory()->create(['name' => 'Zeta Admin', 'role' => 'admin', 'email' => 'zeta-admin@example.com']);
    $teacher = makeTutTeacher(['name' => 'Zeta Teacher', 'email' => 'zeta-teacher@example.com']);

    $this->actingAs($admin)
        ->getJson(route('admin.tutorials.teachers-search', ['q' => 'Zeta']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $teacher->id);

    $this->actingAs($admin)
        ->get(route('admin.tutorials.create'))
        ->assertOk()
        ->assertSee('youtubePreviewWrap');

    $tutorial = SystemTutorial::create([
        'title' => 'Edit Video',
        'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
        'order' => 1,
        'is_active' => true,
        'target_user_id' => $teacher->id,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.tutorials.edit', $tutorial))
        ->assertOk()
        ->assertSee('Zeta Teacher');
});

test('clearing target teacher on edit stays cleared after validation error', function () {
    $admin = makeTutAdmin();
    $teacher = makeTutTeacher(['name' => 'Cleared Teacher', 'email' => 'cleared@example.com']);

    $tutorial = SystemTutorial::create([
        'title' => 'Has Teacher',
        'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
        'order' => 1,
        'is_active' => true,
        'target_user_id' => $teacher->id,
    ]);

    $this->actingAs($admin)
        ->from(route('admin.tutorials.edit', $tutorial))
        ->patch(route('admin.tutorials.update', $tutorial), [
            'title' => '',
            'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'order' => 1,
            'is_active' => 1,
            'target_user_id' => '',
        ])
        ->assertRedirect(route('admin.tutorials.edit', $tutorial))
        ->assertSessionHasErrors('title');

    $this->actingAs($admin)
        ->get(route('admin.tutorials.edit', $tutorial))
        ->assertOk()
        ->assertDontSee('Cleared Teacher');
});
