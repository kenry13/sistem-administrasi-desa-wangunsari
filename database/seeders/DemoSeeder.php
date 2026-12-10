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
    private const DEMO_ACCOUNT_EMAILS = [
        'administrator' => 'demo-administrator@example.test',
        'penduduk' => 'demo-penduduk@example.test',
        'pihak_desa' => 'demo-pihak-desa@example.test',
        'rukun_warga' => 'demo-rukun-warga@example.test',
        'rukun_tetangga' => 'demo-rukun-tetangga@example.test',
    ];

    public function run(): void
    {
        if (! app()->environment('local', 'staging')) {
            return;
        }

        $isLocal = app()->environment('local');
        $localPassword = (string) config('seeders.demo.password', '');

        if ($isLocal && blank($localPassword)) {
            $localPassword = 'password';
        }

        if (User::query()->where('email', self::DEMO_ACCOUNT_EMAILS['administrator'])->exists()) {
            $this->ensureDemoPendudukFamily();

            if ($isLocal) {
                $this->updateLocalDemoPasswords($localPassword);

                return;
            }

            $this->command?->warn('Data demo sudah tersedia; tidak ada data baru yang dibuat.');

            return;
        }

        $passwords = DB::transaction(function () use ($isLocal, $localPassword): array {
            $rts = Rt::query()->orderBy('rw_id')->orderBy('nomor')->get();

            if ($rts->count() < 30) {
                throw new RuntimeException('Jalankan WilayahSeeder sebelum DemoSeeder; diperlukan minimal 30 RT.');
            }

            $residents = $rts->take(30)->values()->map(
                fn (Rt $rt): Penduduk => Penduduk::factory()->for($rt)->create(),
            );
            Penduduk::factory()
                ->for($rts->get(2))
                ->create([
                    'no_kk' => $residents[2]->no_kk,
                    'hub_dgn_kk' => 'Anggota Keluarga',
                    'hub_dgn_kk_urutan' => 2,
                ]);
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
                    'email' => self::DEMO_ACCOUNT_EMAILS['administrator'],
                    'name' => 'Demo Administrator',
                    'roles' => [RoleKode::Administrator],
                    'penduduk_id' => null,
                ],
                RoleKode::Penduduk->value => [
                    'email' => self::DEMO_ACCOUNT_EMAILS['penduduk'],
                    'name' => 'Demo Penduduk',
                    'roles' => [RoleKode::Penduduk],
                    'penduduk_id' => $residents[2]->id,
                ],
                RoleKode::PihakDesa->value => [
                    'email' => self::DEMO_ACCOUNT_EMAILS['pihak_desa'],
                    'name' => 'Demo Pihak Desa',
                    'roles' => [RoleKode::PihakDesa, RoleKode::Penduduk],
                    'penduduk_id' => $residents[3]->id,
                ],
                RoleKode::RukunWarga->value => [
                    'email' => self::DEMO_ACCOUNT_EMAILS['rukun_warga'],
                    'name' => 'Demo Rukun Warga',
                    'roles' => [RoleKode::RukunWarga, RoleKode::Penduduk],
                    'penduduk_id' => $residents[1]->id,
                ],
                RoleKode::RukunTetangga->value => [
                    'email' => self::DEMO_ACCOUNT_EMAILS['rukun_tetangga'],
                    'name' => 'Demo Rukun Tetangga',
                    'roles' => [RoleKode::RukunTetangga, RoleKode::Penduduk],
                    'penduduk_id' => $residents[0]->id,
                ],
            ];
            $generatedPasswords = [];

            foreach ($accounts as $account) {
                $password = $isLocal ? $localPassword : bin2hex(random_bytes(16));
                $user = User::query()->create([
                    'name' => $account['name'],
                    'email' => $account['email'],
                    'password' => $password,
                ]);

                $user->forceFill([
                    'penduduk_id' => $account['penduduk_id'],
                    'must_change_password' => ! $isLocal,
                ])->save();
                $user->syncRoles(array_map(
                    fn (RoleKode $roleKode): string => $roleKode->label(),
                    $account['roles'],
                ));

                if (! $isLocal) {
                    $generatedPasswords[$account['email']] = $password;
                }
            }

            foreach (StatusSurat::cases() as $index => $status) {
                Surat::factory()
                    ->untukPemohon($residents[$index])
                    ->status($status)
                    ->denganRiwayat()
                    ->create();
            }

            return $generatedPasswords;
        });

        foreach ($passwords as $email => $password) {
            $this->command?->line("Akun demo {$email} - kata sandi: {$password}");
        }
    }

    private function updateLocalDemoPasswords(string $password): void
    {
        DB::transaction(function () use ($password): void {
            User::query()
                ->whereIn('email', array_values(self::DEMO_ACCOUNT_EMAILS))
                ->get()
                ->each(function (User $user) use ($password): void {
                    $user->forceFill([
                        'password' => $password,
                        'must_change_password' => false,
                    ])->save();
                });
        });
    }

    private function ensureDemoPendudukFamily(): void
    {
        $user = User::query()
            ->where('email', self::DEMO_ACCOUNT_EMAILS['penduduk'])
            ->first();

        if ($user === null) {
            return;
        }

        $penduduk = $user->penduduk;
        $rt = $penduduk?->rt ?? Rt::query()->first();

        if ($rt === null) {
            throw new RuntimeException('Jalankan WilayahSeeder sebelum menyiapkan keluarga akun demo Penduduk.');
        }

        if ($penduduk === null) {
            $penduduk = Penduduk::factory()->for($rt)->create();
            $user->forceFill(['penduduk_id' => $penduduk->getKey()])->save();
        }

        $noKk = $penduduk->no_kk ?? fake('id_ID')->unique()->numerify('################');
        $penduduk->forceFill([
            'rt_id' => $rt->getKey(),
            'no_kk' => $noKk,
            'status' => 'aktif',
        ])->save();

        $adaKeluargaAktif = Penduduk::query()
            ->where('no_kk', $noKk)
            ->where('status', 'aktif')
            ->whereKeyNot($penduduk->getKey())
            ->exists();

        if (! $adaKeluargaAktif) {
            Penduduk::factory()
                ->for($rt)
                ->create([
                    'no_kk' => $noKk,
                    'hub_dgn_kk' => 'Anggota Keluarga',
                    'hub_dgn_kk_urutan' => 2,
                ]);
        }
    }
}
