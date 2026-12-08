<?php

declare(strict_types=1);

namespace App\DataTransferObjects\Kepegawaian;

final readonly class PegawaiListFilter
{
    public function __construct(
        public string $search = '',
        public ?int $jabatanId = null,
        public ?bool $isAktif = null,
        public int $perPage = 10,
    ) {}
}
