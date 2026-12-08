<?php

declare(strict_types=1);

namespace App\DataTransferObjects\Wilayah;

use Carbon\CarbonImmutable;

final readonly class KetuaData
{
    public function __construct(
        public int $unitId,
        public int $pendudukId,
        public CarbonImmutable $mulai,
    ) {}
}
