<?php

use App\Models\Material;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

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

    expect(count($queries))->toBeLessThanOrEqual(10);
});
