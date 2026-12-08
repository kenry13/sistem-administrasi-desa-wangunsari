<?php

use App\Models\User;

it('records the last successful login time when authenticating with NIK', function (): void {
    $user = User::factory()->withoutEmail()->create([
        'nik' => '3201010101010008',
    ]);

    $this->post(route('login.store'), [
        'login' => '3201010101010008',
        'password' => 'password',
    ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
    expect($user->refresh()->last_login_at)->not->toBeNull();
});
