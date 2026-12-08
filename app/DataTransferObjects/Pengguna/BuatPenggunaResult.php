<?php

declare(strict_types=1);

namespace App\DataTransferObjects\Pengguna;

use App\Models\User;

final readonly class BuatPenggunaResult
{
    public function __construct(
        public User $user,
        public ?string $temporaryPassword,
    ) {}
}
