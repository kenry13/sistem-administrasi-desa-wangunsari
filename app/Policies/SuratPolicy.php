<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\AksiSurat;
use App\Enums\RoleKode;
use App\Models\KetuaRt;
use App\Models\KetuaRw;
use App\Models\Pegawai;
use App\Models\Surat\Surat;
use App\Models\User;
use App\Services\Surat\PetaTransisiSurat;
use InvalidArgumentException;

final class SuratPolicy
{
    public function __construct(private readonly PetaTransisiSurat $peta) {}

    public function view(User $user, Surat $surat): bool
    {
        if (! $user->is_active || $user->hasRole(RoleKode::Administrator->label())) {
            return false;
        }

        if (
            $user->can('surat.lihat-sendiri')
            && $user->penduduk_id !== null
            && in_array($user->penduduk_id, [$surat->pemohon_id, $surat->untuk_penduduk_id], true)
        ) {
            return true;
        }

        if (
            $user->hasRole(RoleKode::PihakDesa->label())
            && $user->can('surat.proses-desa')
            && $this->isPegawaiAktif($user)
        ) {
            return true;
        }

        return $this->canViewAsKetuaRt($user, $surat)
            || $this->canViewAsKetuaRw($user, $surat);
    }

    public function submit(User $user, Surat $surat): bool
    {
        return $this->canOwnerAct($user, $surat, AksiSurat::Ajukan, 'surat.ajukan');
    }

    public function resubmit(User $user, Surat $surat): bool
    {
        return $this->canOwnerAct($user, $surat, AksiSurat::AjukanUlang, 'surat.ajukan');
    }

    public function approve(User $user, Surat $surat): bool
    {
        return $this->canProcess($user, $surat, AksiSurat::Setujui);
    }

    public function reject(User $user, Surat $surat): bool
    {
        return $this->canProcess($user, $surat, AksiSurat::Tolak);
    }

    public function acceptAtVillage(User $user, Surat $surat): bool
    {
        return $this->canProcess($user, $surat, AksiSurat::Terima);
    }

    public function forwardAtVillage(User $user, Surat $surat): bool
    {
        return $this->canProcess($user, $surat, AksiSurat::Teruskan);
    }

    public function assignNumber(User $user, Surat $surat): bool
    {
        return $this->canProcess(
            $user,
            $surat,
            AksiSurat::BeriNomor,
            ['surat.proses-desa', 'surat.beri-nomor'],
        );
    }

    public function complete(User $user, Surat $surat): bool
    {
        return $this->canProcess($user, $surat, AksiSurat::Selesaikan);
    }

    public function handOver(User $user, Surat $surat): bool
    {
        return $this->canProcess(
            $user,
            $surat,
            AksiSurat::Serahkan,
            ['surat.proses-desa', 'surat.arsip'],
        );
    }

    public function cancel(User $user, Surat $surat): bool
    {
        return $this->canOwnerAct($user, $surat, AksiSurat::Batalkan, 'surat.ajukan');
    }

    private function canOwnerAct(
        User $user,
        Surat $surat,
        AksiSurat $aksi,
        string $permission,
    ): bool {
        return $user->is_active
            && $user->can($permission)
            && $user->penduduk_id !== null
            && $surat->pemohon_id === $user->penduduk_id
            && $this->peta->cari($surat->status, $aksi) !== null
            && $this->isWithinScope($user, $surat);
    }

    private function canViewAsKetuaRt(User $user, Surat $surat): bool
    {
        return $user->hasRole(RoleKode::RukunTetangga->label())
            && $user->can('surat.proses-rt')
            && $this->isWithinScope($user, $surat)
            && ! $this->isOwnerOrRecipient($user, $surat)
            && $this->isKetuaRtAktif($user, $surat);
    }

    private function canViewAsKetuaRw(User $user, Surat $surat): bool
    {
        return $user->hasRole(RoleKode::RukunWarga->label())
            && $user->can('surat.proses-rw')
            && $this->isWithinScope($user, $surat)
            && ! $this->isOwnerOrRecipient($user, $surat)
            && $this->isKetuaRwAktif($user, $surat);
    }

    /**
     * @param  list<string>|null  $permissions
     */
    private function canProcess(
        User $user,
        Surat $surat,
        AksiSurat $aksi,
        ?array $permissions = null,
    ): bool {
        if (! $user->is_active || $user->hasRole(RoleKode::Administrator->label())) {
            return false;
        }

        $transisi = $this->peta->cari($surat->status, $aksi);

        if ($transisi === null || $transisi['tahap'] === 'pemilik') {
            return false;
        }

        foreach ($permissions ?? [$this->permissionFor($transisi['tahap'])] as $permission) {
            if (! $user->can($permission)) {
                return false;
            }
        }

        if (! $this->isWithinScope($user, $surat) || $this->isOwnerOrRecipient($user, $surat)) {
            return false;
        }

        return match ($transisi['tahap']) {
            'rt' => $user->hasRole(RoleKode::RukunTetangga->label())
                && $this->isKetuaRtAktif($user, $surat),
            'rw' => $user->hasRole(RoleKode::RukunWarga->label())
                && $this->isKetuaRwAktif($user, $surat),
            'desa' => $user->hasRole(RoleKode::PihakDesa->label())
                && $this->isPegawaiAktif($user),
            default => false,
        };
    }

    private function isWithinScope(User $user, Surat $surat): bool
    {
        return Surat::query()
            ->untukPengguna($user)
            ->whereKey($surat->getKey())
            ->exists();
    }

    private function isOwnerOrRecipient(User $user, Surat $surat): bool
    {
        return $user->penduduk_id !== null
            && ($surat->pemohon_id === $user->penduduk_id
                || $surat->untuk_penduduk_id === $user->penduduk_id);
    }

    private function isKetuaRtAktif(User $user, Surat $surat): bool
    {
        return KetuaRt::query()
            ->where('penduduk_id', $user->penduduk_id)
            ->where('rt_id', $surat->rt_id)
            ->where('is_aktif', true)
            ->where(function ($query): void {
                $query->whereNull('mulai')->orWhereDate('mulai', '<=', now('Asia/Jakarta')->toDateString());
            })
            ->where(function ($query): void {
                $query->whereNull('selesai')->orWhereDate('selesai', '>=', now('Asia/Jakarta')->toDateString());
            })
            ->exists();
    }

    private function isKetuaRwAktif(User $user, Surat $surat): bool
    {
        return KetuaRw::query()
            ->where('penduduk_id', $user->penduduk_id)
            ->where('rw_id', $surat->rw_id)
            ->where('is_aktif', true)
            ->where(function ($query): void {
                $query->whereNull('mulai')->orWhereDate('mulai', '<=', now('Asia/Jakarta')->toDateString());
            })
            ->where(function ($query): void {
                $query->whereNull('selesai')->orWhereDate('selesai', '>=', now('Asia/Jakarta')->toDateString());
            })
            ->exists();
    }

    private function isPegawaiAktif(User $user): bool
    {
        return Pegawai::query()
            ->where('penduduk_id', $user->penduduk_id)
            ->where('is_aktif', true)
            ->exists();
    }

    private function permissionFor(string $tahap): string
    {
        return match ($tahap) {
            'rt' => 'surat.proses-rt',
            'rw' => 'surat.proses-rw',
            'desa' => 'surat.proses-desa',
            default => throw new InvalidArgumentException('Tahap persuratan tidak dikenal.'),
        };
    }
}
