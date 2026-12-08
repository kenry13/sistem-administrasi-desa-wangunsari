<?php

declare(strict_types=1);

namespace App\DataTransferObjects\Kepegawaian;

final readonly class PegawaiData
{
    public function __construct(
        public int $pendudukId,
        public int $jabatanId,
        public ?string $nip,
        public bool $isAktif,
    ) {}
}
