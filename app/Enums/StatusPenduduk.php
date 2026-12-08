<?php

declare(strict_types=1);

namespace App\Enums;

enum StatusPenduduk: string
{
    case Aktif = 'aktif';
    case Pindah = 'pindah';
    case Meninggal = 'meninggal';
    case TidakDiketahui = 'tidak_diketahui';

    public function label(): string
    {
        return match ($this) {
            self::Aktif => 'Aktif',
            self::Pindah => 'Pindah',
            self::Meninggal => 'Meninggal',
            self::TidakDiketahui => 'Tidak diketahui',
        };
    }
}
