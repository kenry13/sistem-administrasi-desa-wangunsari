<?php

declare(strict_types=1);

namespace App\Enums;

enum JenisSurat: string
{
    case Keterangan = 'keterangan';
    case Domisili = 'domisili';
    case Kelahiran = 'kelahiran';
    case Pindah = 'pindah';
    case Nikah = 'nikah';
    case KartuKeluarga = 'kartu_keluarga';
    case Kematian = 'kematian';

    public function label(): string
    {
        return match ($this) {
            self::Keterangan => 'Surat Keterangan',
            self::Domisili => 'Pengantar Keterangan Domisili',
            self::Kelahiran => 'Pengantar Keterangan Kelahiran',
            self::Pindah => 'Pengantar Keterangan Pindah',
            self::Nikah => 'Pengantar Keterangan Nikah',
            self::KartuKeluarga => 'Surat Kartu Keluarga',
            self::Kematian => 'Surat Kematian',
        };
    }
}
