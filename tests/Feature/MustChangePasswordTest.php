<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

it('redirects authenticated users who must change their password', function (): void {
    $user = User::factory()->create();
    $user->forceFill(['must_change_password' => true])->save();

    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('password.change'));
    $this->get(route('profile.edit'))->assertRedirect(route('password.change'));

    $this->get(route('password.change'))->assertOk();
});

it('does not redirect the logout route for users who must change their password', function (): void {
    $user = User::factory()->create();
    $user->forceFill(['must_change_password' => true])->save();

    $this->actingAs($user)->post(route('logout'))->assertRedirect();
    $this->assertGuest();
});

it('updates the password and clears the required-change flag', function (): void {
    $currentPassword = Str::password(24);
    $newPassword = Str::password(32);
    $user = User::factory()->create(['password' => $currentPassword]);
    $user->forceFill(['must_change_password' => true])->save();

    $this->actingAs($user)
        ->post(route('password.change.update'), [
            'current_password' => $currentPassword,
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ])
        ->assertRedirect(route('dashboard'));

    expect($user->fresh()->must_change_password)->toBeFalse()
        ->and(Hash::check($newPassword, $user->fresh()->password))->toBeTrue();
});

it('keeps the required-change flag when the current password is invalid', function (): void {
    $user = User::factory()->create();
    $user->forceFill(['must_change_password' => true])->save();
    $newPassword = Str::password(32);

    $this->actingAs($user)
        ->post(route('password.change.update'), [
            'current_password' => Str::password(24),
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ])
        ->assertSessionHasErrors('current_password');

    expect($user->fresh()->must_change_password)->toBeTrue();
});
