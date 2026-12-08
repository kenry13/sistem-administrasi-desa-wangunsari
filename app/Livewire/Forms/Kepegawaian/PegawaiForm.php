<?php

declare(strict_types=1);

namespace App\Livewire\Forms\Kepegawaian;

use Illuminate\Validation\Rule;
use Livewire\Form;

final class PegawaiForm extends Form
{
    public string $pendudukId = '';

    public string $jabatanId = '';

    public ?string $nip = null;

    public bool $isAktif = true;

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'pendudukId' => ['required', 'integer', Rule::exists('penduduks', 'id')],
            'jabatanId' => ['required', 'integer', Rule::exists('pegawai_jabatans', 'id')],
            'nip' => ['nullable', 'string', 'max:255'],
            'isAktif' => ['required', 'boolean'],
        ];
    }
}
