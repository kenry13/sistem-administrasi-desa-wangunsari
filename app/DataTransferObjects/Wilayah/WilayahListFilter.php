<?php

declare(strict_types=1);

namespace App\DataTransferObjects\Wilayah;

final readonly class WilayahListFilter
{
    public function __construct(
        public string $search = '',
        public int $perPage = 10,
    ) {}
}
