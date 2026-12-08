<?php

use App\Actions\Pengguna\NonaktifkanPengguna;
use App\Actions\Pengguna\SinkronRole;
use App\Enums\RoleKode;
use App\Models\Penduduk;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();

    $this->administrator = User::factory()->create();
    $this->administrator->assignRole(RoleKode::Administrator->label());
    $this->actingAs($this->administrator);
});

it('allows only users with the management permission to open the user page', function (): void {
    $resident = User::factory()->create();
    $resident->assignRole(RoleKode::Penduduk->label());

    $this->actingAs($resident)
        ->get(route('pengguna.index'))
        ->assertForbidden();
});

it('creates accounts with email, NIK, or both and requires a password change', function (): void {
    $identities = [
        ['email' => 'email-only@example.com', 'nik' => null],
        ['email' => null, 'nik' => '3201010101010001'],
        ['email' => 'both@example.com', 'nik' => '3201010101010002'],
    ];

    foreach ($identities as $index => $identity) {
        $component = Livewire::test('pages::pengguna.index')
            ->call('openCreate')
            ->set('form.name', 'Pengguna '.$index)
            ->set('form.email', $identity['email'])
            ->set('form.nik', $identity['nik'])
            ->set('form.roleNames', [RoleKode::Penduduk->label()])
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('showTemporaryPassword', true);

        $user = User::query()->where('name', 'Pengguna '.$index)->firstOrFail();
        $temporaryPassword = $component->get('temporaryPassword');

        expect($temporaryPassword)->toBeString()->not->toBeEmpty()
            ->and($temporaryPassword)->not->toBe('password')
            ->and(Hash::check($temporaryPassword, $user->password))->toBeTrue()
            ->and($component->html())->toContain($temporaryPassword)
            ->and($user->email)->toBe($identity['email'])
            ->and($user->nik)->toBe($identity['nik'])
            ->and($user->must_change_password)->toBeTrue()
            ->and($user->hasRole(RoleKode::Penduduk->label()))->toBeTrue()
            ->and(Hash::check('password', $user->password))->toBeFalse();
    }
});

it('uses the linked resident NIK even if the submitted form value differs', function (): void {
    $penduduk = Penduduk::factory()->create([
        'nik' => '3201010101010003',
        'nama' => 'Warga Tertaut',
    ]);

    Livewire::test('pages::pengguna.index')
        ->call('openCreate')
        ->set('form.name', 'Akun Warga')
        ->call('selectPenduduk', $penduduk->id)
        ->set('form.nik', '3201010101019999')
        ->set('form.roleNames', [RoleKode::Penduduk->label()])
        ->call('save')
        ->assertHasNoErrors();

    $user = User::query()->where('name', 'Akun Warga')->firstOrFail();

    expect($user->penduduk_id)->toBe($penduduk->id)
        ->and($user->nik)->toBe($penduduk->nik);
});

it('validates NIK format and uniqueness', function (): void {
    User::factory()->create(['nik' => '3201010101010004']);

    Livewire::test('pages::pengguna.index')
        ->call('openCreate')
        ->set('form.name', 'NIK Tidak Valid')
        ->set('form.nik', '123')
        ->set('form.roleNames', [RoleKode::Penduduk->label()])
        ->call('save')
        ->assertHasErrors(['form.nik']);

    Livewire::test('pages::pengguna.index')
        ->call('openCreate')
        ->set('form.name', 'NIK Duplikat')
        ->set('form.nik', '3201010101010004')
        ->set('form.roleNames', [RoleKode::Penduduk->label()])
        ->call('save')
        ->assertHasErrors(['form.nik']);
});

it('requires either an email or an NIK when creating an account', function (): void {
    Livewire::test('pages::pengguna.index')
        ->call('openCreate')
        ->set('form.name', 'Tanpa Identitas')
        ->set('form.roleNames', [RoleKode::Penduduk->label()])
        ->call('save')
        ->assertHasErrors(['form.email', 'form.nik']);
});

it('shows an automatically generated password once and stores only its hash', function (): void {
    $component = Livewire::test('pages::pengguna.index')
        ->call('openCreate')
        ->set('form.name', 'Pengguna Sandi')
        ->set('form.email', 'sandi@example.com')
        ->set('form.roleNames', [RoleKode::Penduduk->label()])
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('showTemporaryPassword', true);

    $temporaryPassword = $component->get('temporaryPassword');
    $user = User::query()->where('email', 'sandi@example.com')->firstOrFail();

    expect($temporaryPassword)->toBeString()->not->toBeEmpty()
        ->and(Hash::check($temporaryPassword, $user->password))->toBeTrue();

    $component
        ->call('clearTemporaryPassword')
        ->assertSet('temporaryPassword', null)
        ->assertSet('showTemporaryPassword', false);
});

it('masks NIK in the user table and filters the list on the server', function (): void {
    $matchingUser = User::factory()->create([
        'name' => 'Siti Aminah',
        'email' => 'siti@example.test',
        'nik' => '3201010101010005',
    ]);
    $matchingUser->assignRole(RoleKode::Penduduk->label());

    $otherUser = User::factory()->create(['name' => 'Budi Santoso']);
    $otherUser->assignRole(RoleKode::RukunTetangga->label());

    $response = $this->get(route('pengguna.index'));

    $response->assertOk()
        ->assertSee('3201••••••••0005', false)
        ->assertDontSee('3201010101010005', false)
        ->assertSee('Menampilkan 1 sampai 3 dari 3 hasil');

    Livewire::test('pages::pengguna.index')
        ->set('search', 'Siti Aminah')
        ->assertSee('Siti Aminah')
        ->assertDontSee('Budi Santoso')
        ->set('search', '')
        ->set('roleFilter', RoleKode::RukunTetangga->label())
        ->assertSee('Budi Santoso')
        ->assertDontSee('Siti Aminah');
});

it('does not allow an administrator to remove their own administrator role', function (): void {
    expect(fn () => app(SinkronRole::class)->handle(
        $this->administrator,
        $this->administrator,
        [RoleKode::Penduduk->label()],
    ))->toThrow(AuthorizationException::class);

    expect($this->administrator->refresh()->hasRole(RoleKode::Administrator->label()))->toBeTrue();
});

it('does not deactivate the last active administrator', function (): void {
    $inactiveAdministrator = User::factory()->create(['is_active' => false]);
    $inactiveAdministrator->assignRole(RoleKode::Administrator->label());

    expect(fn () => app(NonaktifkanPengguna::class)->handle(
        $inactiveAdministrator,
        $this->administrator,
    ))->toThrow(AuthorizationException::class);

    expect($this->administrator->refresh()->is_active)->toBeTrue();

    expect(fn () => app(NonaktifkanPengguna::class)->handle(
        $this->administrator,
        $this->administrator,
    ))->toThrow(AuthorizationException::class);
});

it('waits for confirmation before deactivating an account', function (): void {
    $target = User::factory()->create(['name' => 'Akun yang Dinonaktifkan']);
    $target->assignRole(RoleKode::Penduduk->label());

    $component = Livewire::test('pages::pengguna.index')
        ->call('requestDeactivation', $target->id)
        ->assertSet('showDeactivationConfirmation', true)
        ->assertSee('Nonaktifkan akun?')
        ->assertSee('Akun yang Dinonaktifkan');

    $this->assertDatabaseHas('users', ['id' => $target->id, 'is_active' => true]);

    $component
        ->call('confirmDeactivation')
        ->assertSet('showDeactivationConfirmation', false);

    $this->assertDatabaseHas('users', ['id' => $target->id, 'is_active' => false]);
});

it('does not allow removing the last active administrator role', function (): void {
    $inactiveAdministrator = User::factory()->create(['is_active' => false]);
    $inactiveAdministrator->assignRole(RoleKode::Administrator->label());

    expect(fn () => app(SinkronRole::class)->handle(
        $inactiveAdministrator,
        $this->administrator,
        [RoleKode::Penduduk->label()],
    ))->toThrow(AuthorizationException::class);

    expect($this->administrator->refresh()->hasRole(RoleKode::Administrator->label()))->toBeTrue();
});

it('resets the password and requires a password change without auditing the secret', function (): void {
    $target = User::factory()->create();

    $component = Livewire::test('pages::pengguna.index')
        ->call('resetPassword', $target->id)
        ->assertSet('showTemporaryPassword', true);

    $temporaryPassword = $component->get('temporaryPassword');
    $target->refresh();

    expect($temporaryPassword)->toBeString()->not->toBeEmpty()
        ->and($target->must_change_password)->toBeTrue()
        ->and(Hash::check($temporaryPassword, $target->password))->toBeTrue();

    $activity = DB::table('activity_log')->where('description', 'Kata sandi pengguna direset')->first();
    $properties = json_decode((string) $activity->properties, true, flags: JSON_THROW_ON_ERROR);

    expect($properties)
        ->not->toHaveKey('password')
        ->and((string) $activity->properties)
        ->not->toContain($temporaryPassword)
        ->and((string) $activity->attribute_changes)
        ->not->toContain($temporaryPassword);
});

it('does not show or permit administrator self-deletion from profile settings', function (): void {
    $this->get(route('profile.edit'))
        ->assertOk()
        ->assertDontSee('data-test="delete-user-button"', false);

    Livewire::test('pages::settings.delete-user-modal')
        ->set('password', 'password')
        ->call('deleteUser')
        ->assertForbidden();

    expect($this->administrator->fresh())->not->toBeNull();
});

it('records role changes without writing passwords or full NIK values to the audit log', function (): void {
    $target = User::factory()->create([
        'name' => 'Warga Audit',
        'nik' => '3201010101010006',
    ]);
    $target->assignRole(RoleKode::Penduduk->label());

    Livewire::test('pages::pengguna.index')
        ->call('editUser', $target->id)
        ->set('form.roleNames', [RoleKode::PihakDesa->label()])
        ->call('save')
        ->assertHasNoErrors();

    $activities = DB::table('activity_log')->get();

    expect($activities->pluck('description')->all())->toContain('Role pengguna diperbarui');

    $serializedActivities = $activities->map(
        fn (object $activity): string => (string) $activity->properties.' '.(string) $activity->attribute_changes,
    )->implode(' ');

    expect($serializedActivities)
        ->not->toContain('3201010101010006')
        ->not->toContain('password');
});
