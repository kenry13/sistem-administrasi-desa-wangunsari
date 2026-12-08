<?php

declare(strict_types=1);

namespace App\Actions\Penduduk;

use App\Models\KetuaRt;
use App\Models\KetuaRw;
use App\Models\Pegawai;
use App\Models\Penduduk;
use App\Models\Surat\Surat;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final readonly class HapusPenduduk
{
    public function handle(User $actor, int $pendudukId): void
    {
        $target = Penduduk::query()->findOrFail($pendudukId);
        Gate::forUser($actor)->authorize('delete', $target);

        DB::transaction(function () use ($actor, $pendudukId): void {
            $penduduk = Penduduk::query()->lockForUpdate()->findOrFail($pendudukId);
            $hasAccount = User::query()->where('penduduk_id', $penduduk->getKey())->exists();
            $hasActiveKetua = KetuaRt::query()
                ->where('penduduk_id', $penduduk->getKey())
                ->where('is_aktif', true)
                ->exists()
                || KetuaRw::query()
                    ->where('penduduk_id', $penduduk->getKey())
                    ->where('is_aktif', true)
                    ->exists();
            $hasActivePegawai = Pegawai::query()
                ->where('penduduk_id', $penduduk->getKey())
                ->where('is_aktif', true)
                ->exists();
            $hasSurat = Surat::withTrashed()
                ->where(function (Builder $query) use ($penduduk): void {
                    $query->where('pemohon_id', $penduduk->getKey())
                        ->orWhere('untuk_penduduk_id', $penduduk->getKey());
                })
                ->exists();

            if ($hasAccount || $hasActiveKetua || $hasActivePegawai || $hasSurat) {
                throw ValidationException::withMessages([
                    'penduduk' => 'Penduduk tidak dapat dihapus karena masih memiliki akun, penugasan aktif, atau riwayat surat. Ubah statusnya sesuai kondisi.',
                ]);
            }

            $penduduk->delete();

            activity('penduduk')
                ->causedBy($actor)
                ->withProperties(['penduduk_id' => $penduduk->getKey()])
                ->log('Data penduduk dihapus lunak');
        }, 3);
    }
}
