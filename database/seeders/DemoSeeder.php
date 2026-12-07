<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\RoleKode;
use App\Enums\StatusSurat;
use App\Models\KetuaRt;
use App\Models\KetuaRw;
use App\Models\Penduduk;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\Surat\Surat;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'staging')) {
            return;
        }

        if (User::query()->where('email', 'demo-administrator@example.test')->exists()) {
            $this->command?->warn('Data demo sudah tersedia; tidak ada data baru yang dibuat.');

            return;
        }

        $passwords = DB::transaction(function (): array {
            $rts = Rt::query()->orderBy('rw_id')->orderBy('nomor')->get();

            if ($rts->count() < 30) {
                throw new RuntimeException('Jalankan WilayahSeeder sebelum DemoSeeder; diperlukan minimal 30 RT.');
            }

            $residents = $rts->take(30)->values()->map(
                fn (Rt $rt): Penduduk => Penduduk::factory()->for($rt)->create(),
            );
            $firstRt = $rts->first();
            $secondRt = $rts->get(1);
            $rw = Rw::query()->findOrFail($secondRt->rw_id);

            KetuaRt::factory()
                ->for($firstRt, 'rt')
                ->for($residents[0], 'penduduk')
                ->create();
            KetuaRw::factory()
                ->for($rw, 'rw')
                ->for($residents[1], 'penduduk')
                ->create();

            $accounts = [
                RoleKode::Administrator->value => [
                    'email' => 'demo-administrator@example.test',
                    'name' => 'Demo Administrator',
                    'roles' => [RoleKode::Administrator],
                    'penduduk_id' => null,
                ],
                RoleKode::Penduduk->value => [
                    'email' => 'demo-penduduk@example.test',
                    'name' => 'Demo Penduduk',
                    'roles' => [RoleKode::Penduduk],
                    'penduduk_id' => $residents[2]->id,
                ],
                RoleKode::PihakDesa->value => [
                    'email' => 'demo-pihak-desa@example.test',
                    'name' => 'Demo Pihak Desa',
                    'roles' => [RoleKode::PihakDesa, RoleKode::Penduduk],
                    'penduduk_id' => $residents[3]->id,
                ],
                RoleKode::RukunWarga->value => [
                    'email' => 'demo-rukun-warga@example.test',
                    'name' => 'Demo Rukun Warga',
                    'roles' => [RoleKode::RukunWarga, RoleKode::Penduduk],
                    'penduduk_id' => $residents[1]->id,
                ],
                RoleKode::RukunTetangga->value => [
                    'email' => 'demo-rukun-tetangga@example.test',
                    'name' => 'Demo Rukun Tetangga',
                    'roles' => [RoleKode::RukunTetangga, RoleKode::Penduduk],
                    'penduduk_id' => $residents[0]->id,
                ],
            ];
            $generatedPasswords = [];

            foreach ($accounts as $account) {
                $password = bin2hex(random_bytes(16));
                $user = User::query()->create([
                    'name' => $account['name'],
                    'email' => $account['email'],
                    'password' => $password,
                ]);

                $user->forceFill([
                    'penduduk_id' => $account['penduduk_id'],
                    'must_change_password' => true,
                ])->save();
                $user->syncRoles(array_map(
                    fn (RoleKode $roleKode): string => $roleKode->label(),
                    $account['roles'],
                ));
                $generatedPasswords[$account['email']] = $password;
            }

            foreach (StatusSurat::cases() as $index => $status) {
                Surat::factory()
                    ->untukPemohon($residents[$index])
                    ->status($status)
                    ->create();
            }

            return $generatedPasswords;
        });

        foreach ($passwords as $email => $password) {
            $this->command?->line("Akun demo {$email} - kata sandi: {$password}");
        }
    }
}
