<?php

declare(strict_types=1);

namespace App\Livewire\Forms\Wilayah;

use Illuminate\Validation\Rule;
use Livewire\Form;

final class KetuaForm extends Form
{
    public string $pendudukId = '';

    public string $mulai = '';

    public string $selesai = '';

    /** @return array<string, array<int, mixed>> */
    public function assignmentRules(): array
    {
        return [
            'pendudukId' => ['required', 'integer', Rule::exists('penduduks', 'id')],
            'mulai' => ['required', 'date'],
        ];
    }

    /** @return array<string, array<int, mixed>> */
    public function endingRules(): array
    {
        return [
            'selesai' => ['required', 'date'],
        ];
    }
}
