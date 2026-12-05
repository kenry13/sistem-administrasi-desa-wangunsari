<?php

declare(strict_types=1);

namespace App\Enums;

enum JenisLampiran: string
{
    case Ktp = 'ktp';
    case Kk = 'kk';
    case Pbb = 'pbb';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Ktp => 'KTP',
            self::Kk => 'Kartu Keluarga',
            self::Pbb => 'PBB',
            self::Lainnya => 'Lainnya',
        };
    }
}
