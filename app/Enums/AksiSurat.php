<?php

declare(strict_types=1);

namespace App\Enums;

enum AksiSurat: string
{
    case Ajukan = 'ajukan';
    case AjukanUlang = 'ajukan_ulang';
    case Setujui = 'setujui';
    case Tolak = 'tolak';
    case Terima = 'terima';
    case Teruskan = 'teruskan';
    case BeriNomor = 'beri_nomor';
    case Selesaikan = 'selesaikan';
    case Serahkan = 'serahkan';
    case Batalkan = 'batalkan';
}
