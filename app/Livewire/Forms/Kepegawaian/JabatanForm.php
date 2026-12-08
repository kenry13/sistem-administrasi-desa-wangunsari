<?php

declare(strict_types=1);

namespace App\Livewire\Forms\Kepegawaian;

use Livewire\Form;

final class JabatanForm extends Form
{
    public string $nama = '';

    public string $urutan = '';

    public bool $isKepalaDesa = false;

    public bool $menerimaSurat = false;

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:255'],
            'urutan' => ['required', 'integer', 'min:1'],
            'isKepalaDesa' => ['required', 'boolean'],
            'menerimaSurat' => ['required', 'boolean'],
        ];
    }
}
