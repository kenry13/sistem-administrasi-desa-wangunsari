<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\AksiSurat;
use App\Enums\StatusSurat;
use DomainException;

final class TransisiSuratTidakValid extends DomainException
{
    public static function untuk(StatusSurat $status, AksiSurat $aksi): self
    {
        return new self(sprintf(
            'Aksi "%s" tidak dapat dilakukan saat status surat "%s".',
            $aksi->value,
            $status->value,
        ));
    }
}
