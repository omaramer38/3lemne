<?php

use App\Models\Material;
use App\Models\Plan;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\TeacherVideoUsage;
use App\Models\User;
use App\Services\BunnyStreamService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Cache::flush();
    Storage::fake('public');
});

function makeMaterialTeacherAndSubject(bool $protectedVideo = false): array
{
    $plan = Plan::create([
        'name' => 'Pro ' . uniqid(),
        'description' => 'Pro plan',
        'max_students' => 1000,
        'max_files' => 100,
        'storage_limit_mb' => 1024,
        'has_protected_video' => $protectedVideo,
        'video_storage_gb' => $protectedVideo ? 10 : 0,
        'video_bandwidth_gb' => $protectedVideo ? 50 : 0,
        'price' => 300,
        'discount_percentage' => 0,
        'duration_days' => 30,
        'status' => 'active',
    ]);

    $teacher = User::factory()->create([
        'role' => 'teacher',
        'status' => 'active',
        'plan_id' => $plan->id,
    ]);

    Subscription::create([
        'user_id' => $teacher->id,
        'plan_id' => $plan->id,
        'reference' => 'SUB-' . uniqid(),
        'started_at' => now()->subDays(5),
        'ended_at' => now()->addDays(25),
        'method' => 'cash',
        'status' => 'paid',
        'original_amount' => 300,
        'discount_amount' => 0,
        'amount' => 300,
    ]);

    $subject = Subject::create([
        'user_id' => $teacher->id,
        'name' => 'Science',
        'description' => 'Science subject',
    ]);

    return [$teacher, $subject];
}

it('stores a valid YouTube material and blocks serve() on video materials', function () {
    [$teacher, $subject] = makeMaterialTeacherAndSubject();

    $this->actingAs($teacher)
        ->post(route('materials.store', $subject), [
            'name' => '  Lesson 1  ',
            'upload_type' => 'video',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ])
        ->assertRedirect(route('subjects.show', $subject) . '#materials');

    $material = Material::firstOrFail();
    expect($material->name)->toBe('Lesson 1');
    expect($material->file_path)->toBe('dQw4w9WgXcQ');
    expect($material->file_type)->toBe('youtube_video');

    $this->actingAs($teacher)
        ->get(route('materials.serve', $material))
        ->assertNotFound();
});

it('serves PDF inline with nosniff and forces attachment for non-inline files while sanitizing header filename', function () {
    [$teacher, $subject] = makeMaterialTeacherAndSubject();

    $pdfPath = "subjects/{$subject->id}/sample.pdf";
    Storage::disk('public')->put($pdfPath, '%PDF-1.4 sample');
    $pdf = $subject->materials()->create([
        'name' => "Bad\r\n\"Name/Path",
        'file_path' => $pdfPath,
        'file_size_bytes' => 15,
        'file_type' => 'pdf',
    ]);

    $resPdf = $this->actingAs($teacher)->get(route('materials.serve', $pdf));
    $resPdf->assertOk();
    $resPdf->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($resPdf->headers->get('Content-Disposition'))->toContain('inline; filename="BadNamePath.pdf"');

    $txtPath = "subjects/{$subject->id}/notes.txt";
    Storage::disk('public')->put($txtPath, 'hello world');
    $txt = $subject->materials()->create([
        'name' => 'Notes',
        'file_path' => $txtPath,
        'file_size_bytes' => 11,
        'file_type' => 'txt',
    ]);

    $resTxt = $this->actingAs($teacher)->get(route('materials.serve', $txt));
    $resTxt->assertOk();
    $resTxt->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($resTxt->headers->get('Content-Disposition'))->toStartWith('attachment;');
});

it('blocks cross-teacher access to serve and destroy materials and deletes file from storage', function () {
    [$teacherA, $subjectA] = makeMaterialTeacherAndSubject();
    [$teacherB] = makeMaterialTeacherAndSubject();

    $file = UploadedFile::fake()->create('sheet.pdf', 100, 'application/pdf');
    $this->actingAs($teacherA)
        ->post(route('materials.store', $subjectA), [
            'name' => 'Sheet 1',
            'upload_type' => 'file',
            'file' => $file,
        ])
        ->assertRedirect(route('subjects.show', $subjectA) . '#materials');

    $material = Material::firstOrFail();
    Storage::disk('public')->assertExists($material->file_path);

    $this->actingAs($teacherB)->get(route('materials.serve', $material))->assertForbidden();
    $this->actingAs($teacherB)->delete(route('materials.destroy', $material))->assertForbidden();

    $this->actingAs($teacherA)
        ->delete(route('materials.destroy', $material))
        ->assertRedirect(route('subjects.show', $subjectA) . '#materials');

    Storage::disk('public')->assertMissing($material->file_path);
    expect(Material::find($material->id))->toBeNull();
});

it('only decrements bunny storage usage when remote delete succeeds', function () {
    [$teacher, $subject] = makeMaterialTeacherAndSubject(protectedVideo: true);

    $usage = TeacherVideoUsage::forTeacherCurrentMonth($teacher->id);
    $usage->update(['storage_bytes' => 5000]);

    $mat = $subject->materials()->create([
        'name' => 'Protected Lesson',
        'file_path' => 'vid-123',
        'external_video_id' => 'vid-123',
        'file_type' => 'bunny_video',
        'provider' => 'bunny',
        'file_size_bytes' => 2000,
        'video_status' => 'ready',
    ]);

    $mock = Mockery::mock(BunnyStreamService::class);
    $mock->shouldReceive('deleteVideo')->once()->with('vid-123')->andReturn(false);
    $this->app->instance(BunnyStreamService::class, $mock);

    $this->actingAs($teacher)
        ->delete(route('materials.destroy', $mat))
        ->assertRedirect(route('subjects.show', $subject) . '#materials');

    expect($usage->fresh()->storage_bytes)->toBe(5000);
});
