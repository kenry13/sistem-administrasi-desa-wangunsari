<?php

declare(strict_types=1);

namespace App\DataTransferObjects\Kepegawaian;

final readonly class JabatanData
{
    public function __construct(
        public string $nama,
        public int $urutan,
        public bool $isKepalaDesa,
        public bool $menerimaSurat,
    ) {}
}
