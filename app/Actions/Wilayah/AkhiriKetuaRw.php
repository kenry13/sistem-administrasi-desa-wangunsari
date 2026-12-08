<?php

declare(strict_types=1);

namespace App\Actions\Wilayah;

use App\Enums\RoleKode;
use App\Models\KetuaRw;
use App\Models\User;
use App\Services\Penugasan\SinkronRolePenugasan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final readonly class AkhiriKetuaRw
{
    public function __construct(private SinkronRolePenugasan $sinkronRole) {}

    public function handle(User $actor, int $targetId, CarbonImmutable $selesai): void
    {
        Gate::forUser($actor)->authorize('manageWilayah', User::class);

        DB::transaction(function () use ($actor, $targetId, $selesai): void {
            $ketua = KetuaRw::query()->lockForUpdate()->findOrFail($targetId);

            if (! $ketua->is_aktif) {
                throw ValidationException::withMessages([
                    'form.selesai' => 'Masa jabatan ketua RW ini sudah berakhir.',
                ]);
            }

            if ($ketua->mulai !== null && $selesai->lt($ketua->mulai)) {
                throw ValidationException::withMessages([
                    'form.selesai' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
                ]);
            }

            $ketua->forceFill([
                'is_aktif' => false,
                'selesai' => $selesai,
            ])->save();

            $this->sinkronRole->handle($actor, $ketua->penduduk_id, RoleKode::RukunWarga);

            activity('wilayah')
                ->causedBy($actor)
                ->performedOn($ketua)
                ->withProperties([
                    'rw_id' => $ketua->rw_id,
                    'penduduk_id' => $ketua->penduduk_id,
                    'selesai' => $selesai->toDateString(),
                ])
                ->log('Masa ketua RW diakhiri');
        }, 3);
    }
}
