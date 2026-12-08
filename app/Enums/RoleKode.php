<?php

declare(strict_types=1);

namespace App\Enums;

enum RoleKode: string
{
    case Administrator = 'administrator';
    case Penduduk = 'penduduk';
    case PihakDesa = 'pihak_desa';
    case RukunWarga = 'rukun_warga';
    case RukunTetangga = 'rukun_tetangga';

    public function label(): string
    {
        return match ($this) {
            self::Administrator => 'Administrator',
            self::Penduduk => 'Penduduk',
            self::PihakDesa => 'Pihak Desa',
            self::RukunWarga => 'Rukun Warga',
            self::RukunTetangga => 'Rukun Tetangga',
        };
    }
}
