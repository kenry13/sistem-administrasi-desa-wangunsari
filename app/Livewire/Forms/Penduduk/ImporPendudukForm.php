<?php

declare(strict_types=1);

namespace App\Livewire\Forms\Penduduk;

use Livewire\Attributes\Validate;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Form;

final class ImporPendudukForm extends Form
{
    #[Validate('nullable|file|max:2048|extensions:xlsx,csv')]
    public ?TemporaryUploadedFile $file = null;

    public string $mode = 'skip';

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:2048', 'extensions:xlsx,csv'],
            'mode' => ['required', 'in:skip,update'],
        ];
    }
}
