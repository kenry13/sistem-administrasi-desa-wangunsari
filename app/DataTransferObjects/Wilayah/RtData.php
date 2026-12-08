<?php

declare(strict_types=1);

namespace App\DataTransferObjects\Wilayah;

final readonly class RtData
{
    public function __construct(
        public int $rwId,
        public int $nomor,
        public ?string $namaDaerah,
    ) {}
}
