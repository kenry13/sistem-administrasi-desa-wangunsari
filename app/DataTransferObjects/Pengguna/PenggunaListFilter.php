<?php

declare(strict_types=1);

namespace App\DataTransferObjects\Pengguna;

final readonly class PenggunaListFilter
{
    public function __construct(
        public string $search,
        public ?string $roleName,
        public ?bool $isActive,
        public int $perPage = 15,
    ) {}
}
