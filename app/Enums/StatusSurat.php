<?php

declare(strict_types=1);

namespace App\Enums;

enum StatusSurat: string
{
    case Draft = 'draft';
    case MenungguRt = 'menunggu_rt';
    case MenungguRw = 'menunggu_rw';
    case MenungguDesa = 'menunggu_desa';
    case DiprosesDesa = 'diproses_desa';
    case PerluPerbaikan = 'perlu_perbaikan';
    case Selesai = 'selesai';
    case Diserahkan = 'diserahkan';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::MenungguRt => 'Menunggu persetujuan RT',
            self::MenungguRw => 'Menunggu persetujuan RW',
            self::MenungguDesa => 'Menunggu persetujuan Desa',
            self::DiprosesDesa => 'Diproses Desa',
            self::PerluPerbaikan => 'Perlu perbaikan',
            self::Selesai => 'Selesai',
            self::Diserahkan => 'Diserahkan',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function warna(): string
    {
        return match ($this) {
            self::Draft => 'zinc',
            self::MenungguRt => 'blue',
            self::MenungguRw => 'indigo',
            self::MenungguDesa => 'violet',
            self::DiprosesDesa => 'purple',
            self::PerluPerbaikan => 'amber',
            self::Selesai => 'green',
            self::Diserahkan => 'emerald',
            self::Dibatalkan => 'red',
        };
    }

    public function isFinal(): bool
    {
        return match ($this) {
            self::Diserahkan, self::Dibatalkan => true,
            default => false,
        };
    }

    public function tahap(): string
    {
        return match ($this) {
            self::Draft, self::PerluPerbaikan => 'penduduk',
            self::MenungguRt => 'rt',
            self::MenungguRw => 'rw',
            self::MenungguDesa, self::DiprosesDesa => 'desa',
            self::Selesai, self::Diserahkan, self::Dibatalkan => 'selesai',
        };
    }
}
