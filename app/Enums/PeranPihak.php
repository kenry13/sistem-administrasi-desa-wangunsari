<?php

declare(strict_types=1);

namespace App\Enums;

enum PeranPihak: string
{
    case Subjek = 'subjek';
    case Ayah = 'ayah';
    case Ibu = 'ibu';
    case Anak = 'anak';
    case Calon = 'calon';
    case Pengikut = 'pengikut';

    public function label(): string
    {
        return match ($this) {
            self::Subjek => 'Subjek',
            self::Ayah => 'Ayah',
            self::Ibu => 'Ibu',
            self::Anak => 'Anak',
            self::Calon => 'Calon',
            self::Pengikut => 'Pengikut',
        };
    }
}
