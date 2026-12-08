<?php

declare(strict_types=1);

namespace App\Livewire\Forms\Wilayah;

use Illuminate\Validation\Rule;
use Livewire\Form;

final class RwForm extends Form
{
    public string $nomor = '';

    /** @return array<string, array<int, mixed>> */
    public function rules(?int $ignoreId = null): array
    {
        return [
            'nomor' => ['required', 'integer', 'min:1', 'max:32767', Rule::unique('rws', 'nomor')->ignore($ignoreId)],
        ];
    }
}
