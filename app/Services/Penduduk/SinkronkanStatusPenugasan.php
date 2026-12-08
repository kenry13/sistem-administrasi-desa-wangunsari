<?php

declare(strict_types=1);

namespace App\Services\Penduduk;

use App\Enums\RoleKode;
use App\Models\KetuaRt;
use App\Models\KetuaRw;
use App\Models\Pegawai;
use App\Models\Penduduk;
use App\Models\User;
use App\Services\Penugasan\SinkronRolePenugasan;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

final readonly class SinkronkanStatusPenugasan
{
    public function __construct(private SinkronRolePenugasan $sinkronRole) {}

    public function handle(User $actor, Penduduk $penduduk, CarbonImmutable $tanggalEfektif): void
    {
        $user = User::query()
            ->where('penduduk_id', $penduduk->getKey())
            ->lockForUpdate()
            ->first();

        if ($user !== null && $user->is_active) {
            if ($user->hasRole(RoleKode::Administrator->label())) {
                $administrators = User::role(RoleKode::Administrator->label())
                    ->where('is_active', true)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get(['id']);

                if ($administrators->count() <= 1) {
                    throw ValidationException::withMessages([
                        'penduduk' => 'Status tidak dapat diubah karena akun ini adalah Administrator aktif terakhir.',
                    ]);
                }
            }

            $user->forceFill(['is_active' => false])->save();

            activity('penduduk')
                ->causedBy($actor)
                ->performedOn($user)
                ->withProperties([
                    'penduduk_id' => $penduduk->getKey(),
                    'is_active' => false,
                ])
                ->log('Akun dinonaktifkan karena status penduduk');
        }

        $ketuaRts = KetuaRt::query()
            ->where('penduduk_id', $penduduk->getKey())
            ->where('is_aktif', true)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($ketuaRts as $ketua) {
            if ($ketua->mulai !== null && $tanggalEfektif->lt($ketua->mulai)) {
                throw ValidationException::withMessages([
                    'penduduk' => 'Tanggal status tidak boleh sebelum awal masa jabatan ketua RT.',
                ]);
            }

            $ketua->forceFill([
                'is_aktif' => false,
                'selesai' => $tanggalEfektif,
            ])->save();
        }

        $ketuaRws = KetuaRw::query()
            ->where('penduduk_id', $penduduk->getKey())
            ->where('is_aktif', true)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($ketuaRws as $ketua) {
            if ($ketua->mulai !== null && $tanggalEfektif->lt($ketua->mulai)) {
                throw ValidationException::withMessages([
                    'penduduk' => 'Tanggal status tidak boleh sebelum awal masa jabatan ketua RW.',
                ]);
            }

            $ketua->forceFill([
                'is_aktif' => false,
                'selesai' => $tanggalEfektif,
            ])->save();
        }

        $pegawais = Pegawai::query()
            ->where('penduduk_id', $penduduk->getKey())
            ->where('is_aktif', true)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($pegawais as $pegawai) {
            $pegawai->forceFill(['is_aktif' => false])->save();
        }

        if ($ketuaRts->isNotEmpty() || $ketuaRws->isNotEmpty() || $pegawais->isNotEmpty()) {
            activity('penduduk')
                ->causedBy($actor)
                ->performedOn($penduduk)
                ->withProperties([
                    'penduduk_id' => $penduduk->getKey(),
                    'tanggal_efektif' => $tanggalEfektif->toDateString(),
                    'ketua_rt_diakhiri' => $ketuaRts->count(),
                    'ketua_rw_diakhiri' => $ketuaRws->count(),
                    'pegawai_dinonaktifkan' => $pegawais->count(),
                ])
                ->log('Penugasan aktif diakhiri karena status penduduk');
        }

        $this->sinkronRole->handle($actor, $penduduk->getKey(), RoleKode::RukunTetangga);
        $this->sinkronRole->handle($actor, $penduduk->getKey(), RoleKode::RukunWarga);
        $this->sinkronRole->handle($actor, $penduduk->getKey(), RoleKode::PihakDesa);
    }
}
