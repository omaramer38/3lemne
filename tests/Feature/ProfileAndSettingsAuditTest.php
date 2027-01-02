<?php

use App\Models\Setting;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

test('admin cannot delete their own account and delete section is hidden', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get('/profile')
        ->assertOk()
        ->assertDontSee('confirm-delete-account');

    $this->actingAs($admin)
        ->delete('/profile', ['password' => 'password'])
        ->assertRedirect('/profile')
        ->assertSessionHas('error');

    expect($admin->fresh())->not->toBeNull();
});

test('profile phone validation rejects non-phone text and accepts valid phone', function () {
    $user = User::factory()->create(['role' => 'teacher']);

    $this->actingAs($user)
        ->from('/profile')
        ->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => 'invalid-phone!!',
        ])
        ->assertSessionHasErrors('phone');

    $this->actingAs($user)
        ->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => '+20 100-123-4567',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    expect($user->fresh()->phone)->toBe('+20 100-123-4567');
});

test('changing profile email sends verification notification and warns user', function () {
    Notification::fake();

    $user = User::factory()->create(['role' => 'teacher']);

    $this->actingAs($user)
        ->patch('/profile', [
            'name' => $user->name,
            'email' => 'new-address@example.com',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile')
        ->assertSessionHas('success');

    $user->refresh();
    expect($user->email)->toBe('new-address@example.com')
        ->and($user->email_verified_at)->toBeNull();

    Notification::assertSentTo($user, VerifyEmail::class);
});

test('profile page has accessible label-input bindings and balanced section tags', function () {
    $user = User::factory()->create(['role' => 'teacher']);

    $html = $this->actingAs($user)
        ->get('/profile')
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('for="profile_name"')
        ->toContain('id="profile_name"')
        ->toContain('for="profile_email"')
        ->toContain('id="profile_email"')
        ->toContain('for="update_password_current_password"')
        ->toContain('id="update_password_current_password"')
        ->toContain('for="delete_account_password"')
        ->toContain('id="delete_account_password"');

    expect(substr_count($html, '<section'))->toBe(substr_count($html, '</section>'));
});

test('password update rotates remember token', function () {
    $user = User::factory()->create(['remember_token' => 'old-token-value']);

    $this->actingAs($user)
        ->from('/profile')
        ->put('/password', [
            'current_password' => 'password',
            'password' => 'new-strong-password',
            'password_confirmation' => 'new-strong-password',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile')
        ->assertSessionHas('status', 'password-updated');

    expect($user->fresh()->remember_token)->not->toBe('old-token-value');
});

test('password update route is throttled', function () {
    $user = User::factory()->create();

    for ($i = 0; $i < 5; $i++) {
        $this->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-strong-password',
                'password_confirmation' => 'new-strong-password',
            ]);
    }

    $this->actingAs($user)
        ->from('/profile')
        ->put('/password', [
            'current_password' => 'wrong-password',
            'password' => 'new-strong-password',
            'password_confirmation' => 'new-strong-password',
        ])
        ->assertStatus(429);
});

test('admin settings update creates missing keys, clears cache, ignores unknown keys, and preserves untouched keys', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    // Seed cache with stale value
    Setting::set('support_phone', '01000000000', 'support');
    expect(Setting::get('support_phone'))->toBe('01000000000');
    expect(Cache::has('setting:support_phone'))->toBeTrue();

    // Ensure missing key doesn't exist yet
    Setting::where('key', 'instapay_address')->delete();
    Cache::forget('setting:instapay_address');

    $this->actingAs($admin)
        ->patch('/admin/settings/update', [
            'settings' => [
                'instapay_address' => 'admin@instapay',
                'video_system_active' => '0',
                'injected_arbitrary_key' => 'evil-value',
            ],
        ])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    expect(Setting::where('key', 'instapay_address')->value('value'))->toBe('admin@instapay')
        ->and(Setting::get('video_system_active'))->toBe('0')
        ->and(Setting::where('key', 'injected_arbitrary_key')->exists())->toBeFalse()
        // Untouched setting stays intact
        ->and(Setting::get('support_phone'))->toBe('01000000000');

    // Now update support_phone and confirm cache is invalidated immediately
    $this->actingAs($admin)
        ->patch('/admin/settings/update', [
            'settings' => [
                'support_phone' => '01234567890',
            ],
        ])
        ->assertSessionHasNoErrors();

    expect(Setting::get('support_phone'))->toBe('01234567890');
});

test('admin settings update rejects invalid email, urls, and video status', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->from('/admin/settings')
        ->patch('/admin/settings/update', [
            'settings' => [
                'support_email' => 'not-an-email',
                'support_facebook' => 'javascript:alert(1)',
                'support_instagram' => 'not-a-url',
                'video_system_active' => '',
            ],
        ])
        ->assertSessionHasErrors([
            'settings.support_email',
            'settings.support_facebook',
            'settings.support_instagram',
            'settings.video_system_active',
        ]);
});

test('non-admin cannot access or update admin settings', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);

    $this->actingAs($teacher)->get('/admin/settings')->assertForbidden();
    $this->actingAs($teacher)->patch('/admin/settings/update', [
        'settings' => ['video_system_active' => '0'],
    ])->assertForbidden();
});
