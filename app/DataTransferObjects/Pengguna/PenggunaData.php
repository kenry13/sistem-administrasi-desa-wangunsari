<?php

declare(strict_types=1);

namespace App\DataTransferObjects\Pengguna;

final readonly class PenggunaData
{
    /**
     * @param  list<string>  $roleNames
     */
    public function __construct(
        public string $name,
        public ?string $email,
        public ?string $nik,
        public ?int $pendudukId,
        public array $roleNames,
        public ?string $temporaryPassword,
    ) {}
}
