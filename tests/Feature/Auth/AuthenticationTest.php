<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Fortify\Features;

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'login' => $user->email,
        'password' => 'password',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'login' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response
        ->assertSessionHasErrorsIn('login')
        ->assertSessionHasErrors(['login' => 'Email/NIK atau kata sandi salah']);

    $this->assertGuest();
});

test('NIK login safely fails before the nik column exists', function () {
    $response = $this->post(route('login.store'), [
        'login' => '3201234567890123',
        'password' => 'password',
    ]);

    $response
        ->assertSessionHasErrorsIn('login')
        ->assertSessionHasErrors(['login' => 'Email/NIK atau kata sandi salah']);

    $this->assertGuest();
});

test('users can authenticate using their NIK when the column exists', function () {
    Schema::table('users', function (Blueprint $table): void {
        $table->string('nik', 16)->nullable();
    });

    $user = User::factory()->create();
    DB::table('users')->where('id', $user->id)->update(['nik' => '3201234567890123']);

    $response = $this->post(route('login.store'), [
        'login' => '3201234567890123',
        'password' => 'password',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('inactive users cannot authenticate when the active column exists', function () {
    Schema::table('users', function (Blueprint $table): void {
        $table->boolean('is_active')->default(true);
    });

    $user = User::factory()->create();
    DB::table('users')->where('id', $user->id)->update(['is_active' => false]);

    $response = $this->post(route('login.store'), [
        'login' => $user->email,
        'password' => 'password',
    ]);

    $response
        ->assertSessionHasErrorsIn('login')
        ->assertSessionHasErrors(['login' => 'Email/NIK atau kata sandi salah']);

    $this->assertGuest();
});

test('registration route is unavailable', function () {
    $this->get('/register')->assertNotFound();
});

test('authenticated visits to the home page are redirected to dashboard', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertRedirect(route('dashboard'));
});

test('users with two factor enabled are redirected to two factor challenge', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->withTwoFactor()->create();

    $response = $this->post(route('login.store'), [
        'login' => $user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('two-factor.login'));
    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));

    $this->assertGuest();
});
