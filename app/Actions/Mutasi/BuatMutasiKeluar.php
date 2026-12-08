<?php

declare(strict_types=1);

namespace App\Actions\Mutasi;

use App\Enums\JenisMutasi;
use App\Enums\StatusPenduduk;
use App\Enums\StatusSurat;
use App\Models\KetuaRt;
use App\Models\KetuaRw;
use App\Models\Pegawai;
use App\Models\Penduduk;
use App\Models\PendudukMutasi;
use App\Models\Surat\Surat;
use App\Models\User;
use App\Services\Penduduk\SinkronkanStatusPenugasan;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final readonly class BuatMutasiKeluar
{
    public function __construct(private SinkronkanStatusPenugasan $sinkronkanStatus) {}

    /**
     * @return array{has_account: bool, has_active_assignment: bool, has_open_surats: bool}
     */
    public function dampak(User $actor, int $pendudukId): array
    {
        Gate::forUser($actor)->authorize('createMutasi', Penduduk::class);

        $penduduk = Penduduk::query()->findOrFail($pendudukId);

        return $this->dampakUntuk($penduduk);
    }

    /**
     * @param  array{tanggal: string, tujuan: string, keterangan?: string|null}  $data
     */
    public function handle(User $actor, int $pendudukId, array $data, bool $confirmed): PendudukMutasi
    {
        Gate::forUser($actor)->authorize('createMutasi', Penduduk::class);

        return DB::transaction(function () use ($actor, $pendudukId, $data, $confirmed): PendudukMutasi {
            $penduduk = Penduduk::query()->lockForUpdate()->findOrFail($pendudukId);

            if ($penduduk->status !== StatusPenduduk::Aktif) {
                throw ValidationException::withMessages([
                    'form.pendudukId' => 'Mutasi keluar hanya dapat dicatat untuk penduduk berstatus aktif.',
                ]);
            }

            $dampak = $this->dampakUntuk($penduduk);

            if (! $confirmed && in_array(true, $dampak, true)) {
                throw ValidationException::withMessages([
                    'form.pendudukId' => 'Tinjau peringatan dan konfirmasikan mutasi keluar sebelum melanjutkan.',
                ]);
            }

            $penduduk->forceFill(['status' => StatusPenduduk::Pindah])->save();
            $tanggal = CarbonImmutable::parse($data['tanggal']);
            $this->sinkronkanStatus->handle($actor, $penduduk, $tanggal);

            $mutasi = PendudukMutasi::query()->create([
                'penduduk_id' => $penduduk->getKey(),
                'jenis' => JenisMutasi::Keluar,
                'tanggal' => $tanggal,
                'nama' => $penduduk->nama,
                'alamat' => trim($data['tujuan']),
                'keterangan' => isset($data['keterangan']) ? trim($data['keterangan']) : null,
            ]);

            activity('mutasi')
                ->causedBy($actor)
                ->performedOn($mutasi)
                ->withProperties([
                    'penduduk_id' => $penduduk->getKey(),
                    'mutasi_id' => $mutasi->getKey(),
                    'jenis' => JenisMutasi::Keluar->value,
                    'tanggal' => $tanggal->toDateString(),
                ])
                ->log('Mutasi penduduk keluar dicatat');

            return $mutasi;
        }, 3);
    }

    /**
     * @return array{has_account: bool, has_active_assignment: bool, has_open_surats: bool}
     */
    private function dampakUntuk(Penduduk $penduduk): array
    {
        $openStatuses = [
            StatusSurat::Draft,
            StatusSurat::MenungguRt,
            StatusSurat::MenungguRw,
            StatusSurat::MenungguDesa,
            StatusSurat::DiprosesDesa,
            StatusSurat::PerluPerbaikan,
        ];

        return [
            'has_account' => User::query()->where('penduduk_id', $penduduk->getKey())->exists(),
            'has_active_assignment' => KetuaRt::query()
                ->where('penduduk_id', $penduduk->getKey())
                ->where('is_aktif', true)
                ->exists()
                || KetuaRw::query()
                    ->where('penduduk_id', $penduduk->getKey())
                    ->where('is_aktif', true)
                    ->exists()
                || Pegawai::query()
                    ->where('penduduk_id', $penduduk->getKey())
                    ->where('is_aktif', true)
                    ->exists(),
            'has_open_surats' => Surat::query()
                ->where(function (Builder $query) use ($penduduk): void {
                    $query->where('pemohon_id', $penduduk->getKey())
                        ->orWhere('untuk_penduduk_id', $penduduk->getKey());
                })
                ->whereIn('status', array_map(
                    static fn (StatusSurat $status): string => $status->value,
                    $openStatuses,
                ))
                ->exists(),
        ];
    }
}
