<?php

use App\Models\Material;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\Subject;
use App\Models\TeacherVideoUsage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    app()->setLocale('ar');
    config([
        'services.bunny_stream.enabled' => true,
        'services.bunny_stream.library_id' => '848821',
        'services.bunny_stream.api_key' => 'test-api-key',
        'services.bunny_stream.token_key' => 'test-token-key',
        'services.bunny_stream.max_bonus_bandwidth_gb_per_month' => 2000.0,
    ]);
});

it('forbids non-admin users from bunny monitor actions', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);

    $this->actingAs($teacher)->get(route('admin.bunny.index'))->assertForbidden();
    $this->actingAs($teacher)->post(route('admin.bunny.bonus', $teacher), ['bonus_gb' => 10])->assertForbidden();
    $this->actingAs($teacher)->post(route('admin.bunny.reset', $teacher))->assertForbidden();
    $this->actingAs($teacher)->post(route('admin.bunny.test'))->assertForbidden();
});

it('validates search and status filters safely and paginates rows', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->from(route('admin.bunny.index'))
        ->get(route('admin.bunny.index', ['search' => ['bad']]))
        ->assertRedirect(route('admin.bunny.index'))
        ->assertSessionHasErrors('search');

    $this->actingAs($admin)
        ->from(route('admin.bunny.index'))
        ->get(route('admin.bunny.index', ['status' => 'unknown']))
        ->assertRedirect(route('admin.bunny.index'))
        ->assertSessionHasErrors('status');

    $this->actingAs($admin)
        ->get(route('admin.bunny.index'))
        ->assertOk()
        ->assertViewHas('rows', fn ($rows) => $rows instanceof LengthAwarePaginator)
        ->assertDontSee('onsubmit=', false);
});

it('marks 100 percent storage as blocked, excludes deleted subjects, and flags unmeasured videos', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $plan = Plan::create([
        'name' => 'باقة برو',
        'max_students' => 100,
        'max_files' => 50,
        'storage_limit_mb' => 500,
        'has_protected_video' => true,
        'video_storage_gb' => 1,
        'video_bandwidth_gb' => 100,
        'price' => 300,
        'duration_days' => 30,
        'status' => 'active',
    ]);
    $teacher = User::factory()->create(['role' => 'teacher', 'name' => 'أستاذ فيديو', 'plan_id' => $plan->id]);

    $activeSubject = Subject::create(['user_id' => $teacher->id, 'name' => 'فيزياء']);
    $deletedSubject = Subject::create(['user_id' => $teacher->id, 'name' => 'مادة محذوفة']);
    DB::table('subjects')->where('id', $deletedSubject->id)->update(['deleted_at' => now()]);

    // Active video consuming 100% (1 GB)
    Material::create([
        'subject_id' => $activeSubject->id,
        'name' => 'حصة كبيرة',
        'file_path' => 'bunny://big',
        'file_type' => 'bunny_video',
        'provider' => 'bunny',
        'external_video_id' => 'big',
        'file_size_bytes' => 1024 * 1024 * 1024,
        'is_active' => true,
    ]);

    // Unmeasured active video
    Material::create([
        'subject_id' => $activeSubject->id,
        'name' => 'حصة قيد المعالجة',
        'file_path' => 'bunny://proc',
        'file_type' => 'bunny_video',
        'provider' => 'bunny',
        'external_video_id' => 'proc',
        'file_size_bytes' => null,
        'is_active' => true,
    ]);

    // Video under soft-deleted subject (MUST be excluded)
    Material::create([
        'subject_id' => $deletedSubject->id,
        'name' => 'حصة محذوفة',
        'file_path' => 'bunny://del',
        'file_type' => 'bunny_video',
        'provider' => 'bunny',
        'external_video_id' => 'del',
        'file_size_bytes' => 5 * 1024 * 1024 * 1024,
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.bunny.index'))
        ->assertOk()
        ->assertSee('موقوف (100%)')
        ->assertSee('value="10"', false)
        ->assertSee('data-confirm=', false)
        ->assertDontSee('value="100"', false)
        ->assertSee('1 غير مقاس')
        ->assertViewHas('blockedCount', 1)
        ->assertViewHas('totalVideos', 2)
        ->assertViewHas('totalUnknownSizeVideos', 1);
});

it('enforces cumulative monthly cap on bonus bandwidth', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacher = User::factory()->create(['role' => 'teacher']);

    $usage = TeacherVideoUsage::forTeacherCurrentMonth($teacher->id);
    $usage->update(['bonus_bandwidth_gb' => 1950]);

    $this->actingAs($admin)
        ->post(route('admin.bunny.bonus', $teacher), ['bonus_gb' => 100])
        ->assertSessionHas('error');

    expect((float) $usage->fresh()->bonus_bandwidth_gb)->toBe(1950.0);

    $this->actingAs($admin)
        ->post(route('admin.bunny.bonus', $teacher), ['bonus_gb' => 50])
        ->assertSessionHas('success');

    expect((float) $usage->fresh()->bonus_bandwidth_gb)->toBe(2000.0);
});

it('deletes bunny video from Bunny Stream API when admin destroys material', function () {
    Http::fake([
        'https://video.bunnycdn.com/library/848821/videos/vid-to-delete' => Http::response(['success' => true], 200),
    ]);

    $admin = User::factory()->create(['role' => 'admin']);
    $teacher = User::factory()->create(['role' => 'teacher']);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'أحياء']);

    $material = Material::create([
        'subject_id' => $subject->id,
        'name' => 'حصة للحذف',
        'file_path' => 'bunny://vid-to-delete',
        'file_type' => 'bunny_video',
        'provider' => 'bunny',
        'external_video_id' => 'vid-to-delete',
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.platform.materials.destroy', $material))
        ->assertSessionHas('success');

    Http::assertSent(fn ($req) => $req->method() === 'DELETE'
        && str_contains($req->url(), '/library/848821/videos/vid-to-delete'));

    expect(Material::find($material->id))->toBeNull();
});

it('does not leak raw exception details when bunny connection test fails', function () {
    Http::fake(fn () => throw new RuntimeException('INTERNAL_SECRET_HOST_LEAK'));

    $admin = User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)
        ->post(route('admin.bunny.test'));

    $response->assertSessionHas('error');
    expect(session('error'))->not->toContain('INTERNAL_SECRET_HOST_LEAK');
});

it('rejects atomic bandwidth reservation when the session estimate would push usage over the limit', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);
    $limitBytes = 1024 * 1024 * 1024; // 1 GB

    $usage = TeacherVideoUsage::forTeacherCurrentMonth($teacher->id);
    $usage->update(['estimated_bandwidth_bytes' => $limitBytes - (100 * 1024 * 1024)]); // 924 MB used

    // Trying to reserve 200 MB must fail because 924 + 200 > 1024 MB
    $reservedTooBig = TeacherVideoUsage::tryReserveBandwidthAtomic($teacher->id, 1.0, 200 * 1024 * 1024);
    expect($reservedTooBig)->toBeFalse();
    expect((int) $usage->fresh()->estimated_bandwidth_bytes)->toBe($limitBytes - (100 * 1024 * 1024));

    // Trying to reserve 100 MB fits exactly and succeeds
    $reservedExact = TeacherVideoUsage::tryReserveBandwidthAtomic($teacher->id, 1.0, 100 * 1024 * 1024);
    expect($reservedExact)->toBeTrue();
    expect((int) $usage->fresh()->estimated_bandwidth_bytes)->toBe($limitBytes);
});

it('blocks new Bunny video upload initialization when video_system_active is disabled', function () {
    $plan = Plan::create([
        'name' => 'باقة محمية',
        'max_students' => 100,
        'max_files' => 50,
        'storage_limit_mb' => 500,
        'has_protected_video' => true,
        'video_storage_gb' => 10,
        'video_bandwidth_gb' => 100,
        'price' => 300,
        'duration_days' => 30,
        'status' => 'active',
    ]);
    $teacher = User::factory()->create(['role' => 'teacher', 'plan_id' => $plan->id, 'status' => 'active']);
    \App\Models\Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'amount' => 300,
        'method' => 'cash',
        'status' => 'paid',
        'started_at' => now()->subDay(),
        'ended_at' => now()->addDays(29),
    ]);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'كيمياء']);

    Setting::set('video_system_active', '0', 'video');

    $this->actingAs($teacher)
        ->postJson(route('materials.bunny.init', $subject), [
            'name' => 'فيديو أثناء الإيقاف',
            'file_size_bytes' => 1024 * 1024,
        ])
        ->assertStatus(503);
});

it('filters blocked teachers in SQL and computes global alert counts across pages', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $plan = Plan::create([
        'name' => 'باقة حجم',
        'max_students' => 100,
        'max_files' => 50,
        'storage_limit_mb' => 500,
        'has_protected_video' => true,
        'video_storage_gb' => 1,
        'video_bandwidth_gb' => 100,
        'price' => 300,
        'duration_days' => 30,
        'status' => 'active',
    ]);

    // 22 OK teachers (more than 1 page of 20)
    for ($i = 1; $i <= 22; $i++) {
        User::factory()->create([
            'role' => 'teacher',
            'name' => sprintf('أستاذ سليم %02d', $i),
            'plan_id' => $plan->id,
        ]);
    }

    // 1 blocked teacher whose name would sort last alphabetically
    $blockedTeacher = User::factory()->create([
        'role' => 'teacher',
        'name' => 'ياسر موقوف',
        'plan_id' => $plan->id,
    ]);
    $subject = Subject::create(['user_id' => $blockedTeacher->id, 'name' => 'رياضيات']);
    Material::create([
        'subject_id' => $subject->id,
        'name' => 'حصة ممتلئة',
        'file_path' => 'bunny://full',
        'file_type' => 'bunny_video',
        'provider' => 'bunny',
        'external_video_id' => 'full',
        'file_size_bytes' => 1024 * 1024 * 1024,
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.bunny.index', ['status' => 'blocked']))
        ->assertOk()
        ->assertSee('ياسر موقوف')
        ->assertViewHas('blockedCount', 1)
        ->assertViewHas('rows', fn ($rows) => $rows->total() === 1 && $rows->count() === 1);
});

it('rejects and deletes Bunny video in completeUpload when real storage size exceeds plan quota', function () {
    Http::fake([
        'https://video.bunnycdn.com/library/848821/videos/oversized-vid' => Http::sequence()
            ->push(['length' => 600, 'storageSize' => 2 * 1024 * 1024 * 1024, 'status' => 4], 200) // GET real size = 2 GB
            ->push(['success' => true], 200), // DELETE from Bunny
    ]);

    $plan = Plan::create([
        'name' => 'باقة صغيرة',
        'max_students' => 100,
        'max_files' => 50,
        'storage_limit_mb' => 500,
        'has_protected_video' => true,
        'video_storage_gb' => 1, // 1 GB max
        'video_bandwidth_gb' => 100,
        'price' => 300,
        'duration_days' => 30,
        'status' => 'active',
    ]);
    $teacher = User::factory()->create(['role' => 'teacher', 'plan_id' => $plan->id, 'status' => 'active']);
    \App\Models\Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'amount' => 300,
        'method' => 'cash',
        'status' => 'paid',
        'started_at' => now()->subDay(),
        'ended_at' => now()->addDays(29),
    ]);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'علوم']);

    $material = Material::create([
        'subject_id' => $subject->id,
        'name' => 'فيديو مضلل الحجم',
        'file_path' => 'oversized-vid',
        'file_type' => 'bunny_video',
        'provider' => 'bunny',
        'external_video_id' => 'oversized-vid',
        'file_size_bytes' => 100 * 1024 * 1024, // lied: claimed 100 MB
        'video_status' => 'pending',
        'is_active' => true,
    ]);

    $this->actingAs($teacher)
        ->postJson(route('materials.bunny.complete', $material))
        ->assertStatus(422);

    Http::assertSent(fn ($req) => $req->method() === 'DELETE'
        && str_contains($req->url(), '/library/848821/videos/oversized-vid'));

    expect($material->fresh()->is_active)->toBeFalse();
    expect($material->fresh()->video_status)->toBe('rejected_quota');
});

it('fails closed in completeUpload when Bunny metadata API fails and marks delete pending when remote delete fails', function () {
    $plan = Plan::create([
        'name' => 'باقة صغيرة 2',
        'max_students' => 100,
        'max_files' => 50,
        'storage_limit_mb' => 500,
        'has_protected_video' => true,
        'video_storage_gb' => 1,
        'video_bandwidth_gb' => 100,
        'price' => 300,
        'duration_days' => 30,
        'status' => 'active',
    ]);
    $teacher = User::factory()->create(['role' => 'teacher', 'plan_id' => $plan->id, 'status' => 'active']);
    \App\Models\Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'amount' => 300,
        'method' => 'cash',
        'status' => 'paid',
        'started_at' => now()->subDay(),
        'ended_at' => now()->addDays(29),
    ]);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'جبر']);

    $material = Material::create([
        'subject_id' => $subject->id,
        'name' => 'فيديو اختبار',
        'file_path' => 'vid-fail-closed',
        'file_type' => 'bunny_video',
        'provider' => 'bunny',
        'external_video_id' => 'vid-fail-closed',
        'file_size_bytes' => 100 * 1024 * 1024,
        'video_status' => 'pending',
        'is_active' => true,
    ]);

    // Case 1: Bunny metadata lookup fails -> returns 503 and stays pending
    Http::fake([
        'https://video.bunnycdn.com/library/848821/videos/vid-fail-closed' => Http::response([], 500),
    ]);

    $this->actingAs($teacher)
        ->postJson(route('materials.bunny.complete', $material))
        ->assertStatus(503);

    expect($material->fresh()->video_status)->toBe('pending');

    // Case 2: Bunny returns oversized video AND DELETE fails -> marked rejected_quota_delete_pending
    Http::fake([
        'https://video.bunnycdn.com/library/848821/videos/vid-del-fail' => Http::sequence()
            ->push(['length' => 600, 'storageSize' => 2 * 1024 * 1024 * 1024, 'status' => 4], 200)
            ->push(['error' => 'failed'], 500),
    ]);

    $oversized = Material::create([
        'subject_id' => $subject->id,
        'name' => 'فيديو رفض حذف',
        'file_path' => 'vid-del-fail',
        'file_type' => 'bunny_video',
        'provider' => 'bunny',
        'external_video_id' => 'vid-del-fail',
        'file_size_bytes' => 100 * 1024 * 1024,
        'video_status' => 'pending',
        'is_active' => true,
    ]);

    $this->actingAs($teacher)
        ->postJson(route('materials.bunny.complete', $oversized))
        ->assertStatus(422);

    expect($oversized->fresh()->is_active)->toBeFalse();
    expect($oversized->fresh()->video_status)->toBe('rejected_quota_delete_pending');
});

it('keeps Bunny videos inactive when storageSize is zero and blocks student playback until ready', function () {
    $plan = Plan::create([
        'name' => 'باقة محمية 3',
        'max_students' => 100,
        'max_files' => 50,
        'storage_limit_mb' => 500,
        'has_protected_video' => true,
        'video_storage_gb' => 5,
        'video_bandwidth_gb' => 100,
        'price' => 300,
        'duration_days' => 30,
        'status' => 'active',
    ]);
    $teacher = User::factory()->create(['role' => 'teacher', 'plan_id' => $plan->id, 'status' => 'active']);
    \App\Models\Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'amount' => 300,
        'method' => 'cash',
        'status' => 'paid',
        'started_at' => now()->subDay(),
        'ended_at' => now()->addDays(29),
    ]);
    $subject = Subject::create(['user_id' => $teacher->id, 'name' => 'أحياء']);
    $student = \App\Models\Student::create([
        'user_id' => $teacher->id,
        'full_name' => 'طالب اختبار',
        'phone' => '01099990001',
    ]);
    $subject->students()->attach($student->id);
    \App\Models\StudentPayment::create([
        'user_id' => $teacher->id,
        'student_id' => $student->id,
        'subject_id' => $subject->id,
        'type' => 'monthly',
        'amount' => 200,
        'paid_at' => now(),
    ]);

    $pendingVideo = Material::create([
        'subject_id' => $subject->id,
        'name' => 'فيديو صفر حجم',
        'file_path' => 'vid-zero-size',
        'file_type' => 'bunny_video',
        'provider' => 'bunny',
        'external_video_id' => 'vid-zero-size',
        'file_size_bytes' => 50 * 1024 * 1024,
        'video_status' => 'pending',
        'is_active' => true, // even if forced true, pending must NOT be watchable
    ]);

    expect($student->canWatchMaterial($pendingVideo))->toBeFalse();

    Http::fake([
        'https://video.bunnycdn.com/library/848821/videos/vid-zero-size' => Http::response([
            'length' => 120,
            'storageSize' => 0,
            'status' => 2,
        ], 200),
    ]);

    $this->actingAs($teacher)
        ->postJson(route('materials.bunny.complete', $pendingVideo))
        ->assertStatus(503);

    expect($pendingVideo->fresh()->video_status)->toBe('pending');
});
