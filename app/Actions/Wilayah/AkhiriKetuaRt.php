<?php

declare(strict_types=1);

namespace App\Actions\Wilayah;

use App\Enums\RoleKode;
use App\Models\KetuaRt;
use App\Models\User;
use App\Services\Penugasan\SinkronRolePenugasan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final readonly class AkhiriKetuaRt
{
    public function __construct(private SinkronRolePenugasan $sinkronRole) {}

    public function handle(User $actor, int $targetId, CarbonImmutable $selesai): void
    {
        Gate::forUser($actor)->authorize('manageWilayah', User::class);

        DB::transaction(function () use ($actor, $targetId, $selesai): void {
            $ketua = KetuaRt::query()->lockForUpdate()->findOrFail($targetId);

            if (! $ketua->is_aktif) {
                throw ValidationException::withMessages([
                    'form.selesai' => 'Masa jabatan ketua RT ini sudah berakhir.',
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

            $this->sinkronRole->handle($actor, $ketua->penduduk_id, RoleKode::RukunTetangga);

            activity('wilayah')
                ->causedBy($actor)
                ->performedOn($ketua)
                ->withProperties([
                    'rt_id' => $ketua->rt_id,
                    'penduduk_id' => $ketua->penduduk_id,
                    'selesai' => $selesai->toDateString(),
                ])
                ->log('Masa ketua RT diakhiri');
        }, 3);
    }
}
