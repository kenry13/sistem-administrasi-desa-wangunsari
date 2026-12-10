<?php

declare(strict_types=1);

namespace App\Actions\Surat;

use App\Enums\RoleKode;
use App\Enums\StatusSurat;
use App\Models\Surat\SuratLampiran;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

final class ValidasiAksesLampiranSurat
{
    public function handle(User $user, SuratLampiran $lampiran): bool
    {
        if (
            ! $user->is_active
            || $user->hasRole(RoleKode::Administrator->label())
            || $lampiran->disk !== config('surat.private_disk')
        ) {
            return false;
        }

        $surat = $lampiran->surat;

        if (
            $user->can('surat.ajukan')
            && $user->penduduk_id !== null
            && $surat->pemohon_id === $user->penduduk_id
        ) {
            return true;
        }

        return match ($surat->status) {
            StatusSurat::MenungguRt, StatusSurat::MenungguRw => Gate::forUser($user)->allows('approve', $surat)
                || Gate::forUser($user)->allows('reject', $surat),
            StatusSurat::MenungguDesa => Gate::forUser($user)->allows('acceptAtVillage', $surat)
                || Gate::forUser($user)->allows('reject', $surat),
            StatusSurat::DiprosesDesa => Gate::forUser($user)->allows('forwardAtVillage', $surat)
                || Gate::forUser($user)->allows('complete', $surat)
                || Gate::forUser($user)->allows('reject', $surat)
                || Gate::forUser($user)->allows('assignNumber', $surat),
            StatusSurat::Selesai => Gate::forUser($user)->allows('handOver', $surat),
            default => false,
        };
    }
}
