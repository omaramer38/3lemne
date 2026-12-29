<?php

use App\Models\Material;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();
    app()->setLocale('ar');
});

it('forbids non-admin users from accessing admin materials page', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);

    $this->actingAs($teacher)
        ->get(route('admin.platform.materials'))
        ->assertForbidden();
});

it('validates search, teacher_id, type, and sort parameters safely', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->from(route('admin.platform.materials'))
        ->get(route('admin.platform.materials', ['search' => ['bad']]))
        ->assertRedirect(route('admin.platform.materials'))
        ->assertSessionHasErrors('search');

    $this->actingAs($admin)
        ->from(route('admin.platform.materials'))
        ->get(route('admin.platform.materials', ['type' => 'exe']))
        ->assertRedirect(route('admin.platform.materials'))
        ->assertSessionHasErrors('type');

    $this->actingAs($admin)
        ->from(route('admin.platform.materials'))
        ->get(route('admin.platform.materials', ['sort' => 'random']))
        ->assertRedirect(route('admin.platform.materials'))
        ->assertSessionHasErrors('sort');

    $this->actingAs($admin)
        ->from(route('admin.platform.materials'))
        ->get(route('admin.platform.materials', ['teacher_id' => $admin->id]))
        ->assertRedirect(route('admin.platform.materials'))
        ->assertSessionHasErrors('teacher_id');
});

it('searches by file name and teacher name/email, sorts by largest size, and avoids N+1', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacherA = User::factory()->create(['role' => 'teacher', 'name' => 'أحمد علي', 'email' => 'alpha@example.com']);
    $teacherB = User::factory()->create(['role' => 'teacher', 'name' => 'سارة حسن', 'email' => 'beta@example.com']);

    $subjectA = Subject::create(['user_id' => $teacherA->id, 'name' => 'أحياء']);
    $subjectB = Subject::create(['user_id' => $teacherB->id, 'name' => 'كيمياء']);

    Material::create([
        'subject_id' => $subjectA->id,
        'name' => 'ملزمة صغيرة',
        'file_path' => 'materials/small.pdf',
        'file_type' => 'pdf',
        'file_size_bytes' => 500 * 1024, // 500 KB
        'is_active' => true,
    ]);

    Material::create([
        'subject_id' => $subjectB->id,
        'name' => 'ملزمة ضخمة',
        'file_path' => 'materials/large.pdf',
        'file_type' => 'pdf',
        'file_size_bytes' => 3 * 1024 * 1024, // 3.00 MB
        'is_active' => true,
    ]);

    // Search by teacher email
    $this->actingAs($admin)
        ->get(route('admin.platform.materials', ['search' => 'beta@example.com']))
        ->assertOk()
        ->assertSee('ملزمة ضخمة')
        ->assertDontSee('ملزمة صغيرة');

    // Search by teacher name
    $this->actingAs($admin)
        ->get(route('admin.platform.materials', ['search' => 'أحمد علي']))
        ->assertOk()
        ->assertSee('ملزمة صغيرة')
        ->assertDontSee('ملزمة ضخمة');

    // Sort by largest + verify no N+1, no inline onsubmit, links to teacher show, hides empty pagination
    DB::flushQueryLog();
    DB::enableQueryLog();

    $response = $this->actingAs($admin)
        ->get(route('admin.platform.materials', ['sort' => 'largest']));

    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $response->assertOk()
        ->assertSeeInOrder(['ملزمة ضخمة', 'ملزمة صغيرة'])
        ->assertSee('3.00 MB')
        ->assertSee('500.0 KB')
        ->assertSee(route('admin.teachers.show', $teacherB), false)
        ->assertSee('data-confirm=', false)
        ->assertDontSee('onsubmit=', false)
        ->assertDontSee('nav role="navigation"', false);

    expect(count($queries))->toBeLessThanOrEqual(12);
});

it('distinguishes bunny protected video from youtube video, filters by status, shows KPIs and top storage teachers, and serves preview safely', function () {
    Storage::fake('public');
    Storage::disk('public')->put('materials/doc.pdf', '%PDF-1.4 sample');

    $admin = User::factory()->create(['role' => 'admin']);
    $teacher = User::factory()->create(['role' => 'teacher', 'name' => 'دكتور طارق']);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'فيزياء']);

    $pdf = Material::create([
        'subject_id' => $subject->id,
        'name' => 'مذكرة الفيزياء',
        'file_path' => 'materials/doc.pdf',
        'file_type' => 'pdf',
        'file_size_bytes' => 2 * 1024 * 1024,
        'is_active' => true,
    ]);

    Material::create([
        'subject_id' => $subject->id,
        'name' => 'حصة محمية',
        'file_path' => 'bunny://vid-1',
        'file_type' => 'bunny_video',
        'provider' => 'bunny',
        'external_video_id' => 'vid-1',
        'video_status' => 'ready',
        'is_active' => true,
    ]);

    Material::create([
        'subject_id' => $subject->id,
        'name' => 'حصة يوتيوب',
        'file_path' => 'https://youtube.com/watch?v=abc',
        'file_type' => 'youtube_video',
        'is_active' => false,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.platform.materials'))
        ->assertOk()
        ->assertSee('فيديو محمي (Bunny)')
        ->assertSee('فيديو عادي (YouTube)')
        ->assertSee('2.00 MB')
        ->assertSee('دكتور طارق')
        ->assertSee(route('admin.platform.materials.preview', $pdf), false)
        ->assertViewHas('overview', fn (array $o) => $o['total_count'] === 3
            && $o['bunny_videos_count'] === 1
            && $o['youtube_videos_count'] === 1
            && $o['docs_count'] === 1
            && $o['disabled_count'] === 1);

    $this->actingAs($admin)
        ->get(route('admin.platform.materials', ['type' => 'bunny_video']))
        ->assertOk()
        ->assertSee('حصة محمية')
        ->assertSee(route('admin.bunny.index'), false)
        ->assertDontSee('/v/', false)
        ->assertDontSee('حصة يوتيوب')
        ->assertDontSee('مذكرة الفيزياء');

    $this->actingAs($admin)
        ->get(route('admin.platform.materials', ['status' => 'disabled']))
        ->assertOk()
        ->assertSee('حصة يوتيوب')
        ->assertDontSee('حصة محمية');

    $this->actingAs($teacher)
        ->get(route('admin.platform.materials.preview', $pdf))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('admin.platform.materials.preview', $pdf))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('backfills a missing legacy file size for materials on the current page', function () {
    Storage::fake('public');
    Storage::disk('public')->put('materials/legacy.pdf', str_repeat('a', 1024 * 1024));

    $admin = User::factory()->create(['role' => 'admin']);
    $teacher = User::factory()->create(['role' => 'teacher']);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'أحياء']);
    $material = Material::create([
        'subject_id' => $subject->id,
        'name' => 'ملزمة قديمة',
        'file_path' => 'materials/legacy.pdf',
        'file_type' => 'pdf',
        'file_size_bytes' => null,
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.platform.materials'))
        ->assertOk()
        ->assertSee('1.00 MB');

    expect($material->fresh()->file_size_bytes)->toBe(1024 * 1024);
});
