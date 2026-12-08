<?php

declare(strict_types=1);

namespace App\Livewire\Forms\Wilayah;

use Illuminate\Validation\Rule;
use Livewire\Form;

final class RtForm extends Form
{
    public string $rwId = '';

    public string $nomor = '';

    public ?string $namaDaerah = null;

    /** @return array<string, array<int, mixed>> */
    public function rules(?int $ignoreId = null): array
    {
        return [
            'rwId' => ['required', 'integer', Rule::exists('rws', 'id')],
            'nomor' => [
                'required',
                'integer',
                'min:1',
                'max:32767',
                Rule::unique('rts', 'nomor')
                    ->where('rw_id', (int) $this->rwId)
                    ->ignore($ignoreId),
            ],
            'namaDaerah' => ['nullable', 'string', 'max:255'],
        ];
    }
}
