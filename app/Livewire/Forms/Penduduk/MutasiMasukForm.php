<?php

declare(strict_types=1);

namespace App\Livewire\Forms\Penduduk;

use Illuminate\Validation\Rule;
use Livewire\Form;

final class MutasiMasukForm extends Form
{
    public string $mode = 'baru';

    public ?int $pendudukId = null;

    public ?int $rwId = null;

    public ?int $rtId = null;

    public string $alamat = '';

    public string $alamatAsal = '';

    public ?string $tanggal = null;

    public ?string $keterangan = null;

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'mode' => ['required', Rule::in(['baru', 'tautkan'])],
            'pendudukId' => $this->mode === 'tautkan'
                ? ['required', 'integer', Rule::exists('penduduks', 'id')]
                : ['nullable', 'prohibited'],
            'rwId' => ['nullable', 'integer', Rule::exists('rws', 'id')],
            'rtId' => $this->rwId === null
                ? ['nullable', 'prohibited']
                : ['nullable', 'integer', Rule::exists('rts', 'id')->where('rw_id', $this->rwId)],
            'alamat' => ['required', 'string', 'max:5000'],
            'alamatAsal' => ['required', 'string', 'max:5000'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
