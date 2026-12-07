<?php

use App\Enums\RoleKode;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    app(RolePermissionSeeder::class)->run();

    $user = User::factory()->create();
    $user->assignRole(RoleKode::Administrator->label());
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});
