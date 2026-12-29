<?php

use App\Models\Group;
use App\Models\Material;
use App\Models\Playlist;
use App\Models\Student;
use App\Models\StudentPayment;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();
    app()->setLocale('ar');
});

it('forbids non-admin users from accessing admin playlists page', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);

    $this->actingAs($teacher)
        ->get(route('admin.platform.playlists.index'))
        ->assertForbidden();
});

it('validates search, teacher_id, and status inputs safely', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->from(route('admin.platform.playlists.index'))
        ->get(route('admin.platform.playlists.index', ['search' => ['bad']]))
        ->assertRedirect(route('admin.platform.playlists.index'))
        ->assertSessionHasErrors('search');

    $this->actingAs($admin)
        ->from(route('admin.platform.playlists.index'))
        ->get(route('admin.platform.playlists.index', ['status' => 'deleted']))
        ->assertRedirect(route('admin.platform.playlists.index'))
        ->assertSessionHasErrors('status');

    $this->actingAs($admin)
        ->from(route('admin.platform.playlists.index'))
        ->get(route('admin.platform.playlists.index', ['teacher_id' => $admin->id]))
        ->assertRedirect(route('admin.platform.playlists.index'))
        ->assertSessionHasErrors('teacher_id');
});

it('separates videos from other files, shows eligible students for ALL scope, filters by status, and avoids N+1', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacher = User::factory()->create(['role' => 'teacher', 'name' => 'أحمد علي', 'email' => 'teacher@example.com']);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'أحياء']);

    $student1 = Student::create(['user_id' => $teacher->id, 'full_name' => 'طالب 1', 'phone' => '01011111111']);
    $student2 = Student::create(['user_id' => $teacher->id, 'full_name' => 'طالب 2', 'phone' => '01022222222']);
    $subject->students()->attach([$student1->id, $student2->id]);

    $activePlaylist = Playlist::create([
        'subject_id' => $subject->id,
        'name' => 'الوحدة الأولى',
        'access_scope' => 'all',
        'requires_payment' => false,
        'is_active' => true,
    ]);

    Material::create([
        'subject_id' => $subject->id,
        'playlist_id' => $activePlaylist->id,
        'name' => 'حصة محمية',
        'file_path' => 'bunny://v1',
        'file_type' => 'bunny_video',
        'provider' => 'bunny',
        'external_video_id' => 'v1',
        'is_active' => true,
    ]);

    Material::create([
        'subject_id' => $subject->id,
        'playlist_id' => $activePlaylist->id,
        'name' => 'ملزمة PDF',
        'file_path' => 'materials/a.pdf',
        'file_type' => 'pdf',
        'file_size_bytes' => 1024,
        'is_active' => true,
    ]);

    Playlist::create([
        'subject_id' => $subject->id,
        'name' => 'الوحدة المتوقفة',
        'access_scope' => 'students',
        'requires_payment' => true,
        'is_active' => false,
    ]);

    DB::flushQueryLog();
    DB::enableQueryLog();

    $response = $this->actingAs($admin)
        ->get(route('admin.platform.playlists.index', ['status' => 'active']));

    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $response->assertOk()
        ->assertSee('الوحدة الأولى')
        ->assertDontSee('الوحدة المتوقفة')
        ->assertSee('كل طلاب المادة')
        ->assertSee('اشتراك شهري')
        ->assertSee('طالب مؤهل')
        ->assertSee('+1 ملفات')
        ->assertSee('نتائج البحث')
        ->assertSee(route('admin.teachers.show', $teacher), false)
        ->assertDontSee('nav role="navigation"', false)
        ->assertViewHas('totalPlaylists', 2);

    expect(count($queries))->toBeLessThanOrEqual(10);
});

it('paginates eligible students and watchers, checks monthly payment status accurately, and renders safe content links', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacher = User::factory()->create(['role' => 'teacher', 'name' => 'أحمد المدرس']);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'فيزياء']);

    $paidStudent = Student::create(['user_id' => $teacher->id, 'full_name' => 'طالب مسدد', 'phone' => '01044444441']);
    $unpaidStudent = Student::create(['user_id' => $teacher->id, 'full_name' => 'طالب غير مسدد', 'phone' => '01044444442']);
    $subject->students()->attach([$paidStudent->id, $unpaidStudent->id]);

    StudentPayment::create([
        'user_id' => $teacher->id,
        'student_id' => $paidStudent->id,
        'subject_id' => $subject->id,
        'type' => 'monthly',
        'amount' => 200,
        'paid_at' => now(),
    ]);

    $playlist = Playlist::create([
        'subject_id' => $subject->id,
        'name' => 'مراجعة',
        'access_scope' => 'all',
        'requires_payment' => false,
        'is_active' => true,
    ]);

    Material::create([
        'subject_id' => $subject->id,
        'playlist_id' => $playlist->id,
        'name' => 'فيديو محمي',
        'file_path' => 'bunny://b1',
        'file_type' => 'bunny_video',
        'provider' => 'bunny',
        'external_video_id' => 'b1',
        'is_active' => true,
    ]);

    $pdf = Material::create([
        'subject_id' => $subject->id,
        'playlist_id' => $playlist->id,
        'name' => 'ملزمة الشرح',
        'file_path' => 'materials/notes.pdf',
        'file_type' => 'pdf',
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.platform.playlists.show', $playlist))
        ->assertOk()
        ->assertSee('مسدد هذا الشهر')
        ->assertSee('غير مسدد هذا الشهر')
        ->assertSee('فيديو محمي (Bunny)')
        ->assertSee(route('admin.bunny.index'), false)
        ->assertSee(route('admin.platform.materials.preview', $pdf), false)
        ->assertDontSee('/v/', false)
        ->assertSee('data-confirm=', false)
        ->assertViewHas('watchers', fn ($watchers) => $watchers instanceof LengthAwarePaginator)
        ->assertViewHas('eligibleStudents', fn ($students) => $students instanceof LengthAwarePaginator && $students->total() === 2)
        ->assertViewHas('paidTotalCount', 1);
});

it('creates and drops listing indexes on playlists table cleanly', function () {
    $migration = require database_path('migrations/2026_12_29_163500_add_listing_indexes_to_playlists_table.php');

    $migration->down();
    expect(Schema::hasIndex('playlists', 'playlists_name_index'))->toBeFalse();
    expect(Schema::hasIndex('playlists', 'playlists_active_created_index'))->toBeFalse();

    $migration->up();
    expect(Schema::hasIndex('playlists', 'playlists_name_index'))->toBeTrue();
    expect(Schema::hasIndex('playlists', 'playlists_active_created_index'))->toBeTrue();
});

it('scopes paidTotalCount to eligible group students and excludes future-dated payments in the same month', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacher = User::factory()->create(['role' => 'teacher']);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'تاريخ']);

    $groupA = Group::create(['subject_id' => $subject->id, 'name' => 'مجموعة أ']);
    $groupB = Group::create(['subject_id' => $subject->id, 'name' => 'مجموعة ب']);

    $inGroupPaidNow = Student::create(['user_id' => $teacher->id, 'full_name' => 'طالب أ مسدد', 'phone' => '01055555551']);
    $inGroupFuture = Student::create(['user_id' => $teacher->id, 'full_name' => 'طالب أ مستقبلي', 'phone' => '01055555552']);
    $outGroupPaid = Student::create(['user_id' => $teacher->id, 'full_name' => 'طالب ب مسدد', 'phone' => '01055555553']);

    $subject->students()->attach([
        $inGroupPaidNow->id => ['group_id' => $groupA->id],
        $inGroupFuture->id => ['group_id' => $groupA->id],
        $outGroupPaid->id => ['group_id' => $groupB->id],
    ]);

    StudentPayment::create([
        'user_id' => $teacher->id,
        'student_id' => $inGroupPaidNow->id,
        'subject_id' => $subject->id,
        'type' => 'monthly',
        'amount' => 200,
        'paid_at' => now()->subMinute(),
    ]);

    // Future-dated payment inside the same month (must NOT count yet)
    StudentPayment::create([
        'user_id' => $teacher->id,
        'student_id' => $inGroupFuture->id,
        'subject_id' => $subject->id,
        'type' => 'monthly',
        'amount' => 200,
        'paid_at' => now()->addHour(),
    ]);

    // Paid student in Group B (outside playlist scope — must NOT count)
    StudentPayment::create([
        'user_id' => $teacher->id,
        'student_id' => $outGroupPaid->id,
        'subject_id' => $subject->id,
        'type' => 'monthly',
        'amount' => 200,
        'paid_at' => now()->subMinute(),
    ]);

    $playlist = Playlist::create([
        'subject_id' => $subject->id,
        'name' => 'قائمة أ فقط',
        'access_scope' => 'groups',
        'requires_payment' => false,
        'is_active' => true,
    ]);
    $playlist->groups()->attach($groupA->id);

    $this->actingAs($admin)
        ->get(route('admin.platform.playlists.show', $playlist))
        ->assertOk()
        ->assertViewHas('eligibleStudents', fn ($students) => $students->total() === 2)
        ->assertViewHas('paidTotalCount', 1);
});

it('computes eligible students for free group-scoped playlists in batch and invalidates total cache on model changes', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacher = User::factory()->create(['role' => 'teacher']);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'جغرافيا']);

    $groupA = Group::create(['subject_id' => $subject->id, 'name' => 'مجموعة أ']);
    $groupB = Group::create(['subject_id' => $subject->id, 'name' => 'مجموعة ب']);

    $student1 = Student::create(['user_id' => $teacher->id, 'full_name' => 'طالب أ', 'phone' => '01033333331']);
    $student2 = Student::create(['user_id' => $teacher->id, 'full_name' => 'طالب أ2', 'phone' => '01033333332']);
    $student3 = Student::create(['user_id' => $teacher->id, 'full_name' => 'طالب ب', 'phone' => '01033333333']);

    $subject->students()->attach([
        $student1->id => ['group_id' => $groupA->id],
        $student2->id => ['group_id' => $groupA->id],
        $student3->id => ['group_id' => $groupB->id],
    ]);

    // Warm cache with 0
    $this->actingAs($admin)
        ->get(route('admin.platform.playlists.index'))
        ->assertOk()
        ->assertViewHas('totalPlaylists', 0);

    $playlist = Playlist::create([
        'subject_id' => $subject->id,
        'name' => 'قائمة مجموعة أ',
        'access_scope' => 'groups',
        'requires_payment' => false,
        'is_active' => true,
    ]);
    $playlist->groups()->attach($groupA->id);

    // Cache must be invalidated immediately (totalPlaylists === 1) and eligible_group_students_count === 2 (not 0 or 3)
    $this->actingAs($admin)
        ->get(route('admin.platform.playlists.index'))
        ->assertOk()
        ->assertSee('قائمة مجموعة أ')
        ->assertSee('طالب مؤهل')
        ->assertViewHas('totalPlaylists', 1)
        ->assertViewHas('playlists', fn ($playlists) => (int) $playlists->first()->eligible_group_students_count === 2);

    $playlist->delete();

    $this->actingAs($admin)
        ->get(route('admin.platform.playlists.index'))
        ->assertOk()
        ->assertViewHas('totalPlaylists', 0);
});
