<?php

declare(strict_types=1);

namespace App\Livewire\Forms\Penduduk;

use Illuminate\Validation\Rule;
use Livewire\Form;

final class MutasiKeluarForm extends Form
{
    public ?int $pendudukId = null;

    public ?string $tanggal = null;

    public string $tujuan = '';

    public ?string $keterangan = null;

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'pendudukId' => ['required', 'integer', Rule::exists('penduduks', 'id')],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'tujuan' => ['required', 'string', 'max:5000'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
