<?php

declare(strict_types=1);

namespace App\Policies;

use App\Actions\Surat\ValidasiAksesLampiranSurat;
use App\Models\Surat\SuratLampiran;
use App\Models\User;

final readonly class SuratLampiranPolicy
{
    public function __construct(private ValidasiAksesLampiranSurat $validasiAkses) {}

    public function view(User $user, SuratLampiran $lampiran): bool
    {
        return $this->validasiAkses->handle($user, $lampiran);
    }
}
