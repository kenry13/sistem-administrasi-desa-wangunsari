<?php

declare(strict_types=1);

namespace App\Livewire\Forms\Surat;

use Livewire\Form;

final class TindakanSuratForm extends Form
{
    public string $alasan = '';

    public ?int $pegawaiTujuanId = null;

    public ?int $penandatanganId = null;

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rulesFor(string $aksi): array
    {
        return match ($aksi) {
            'tolak', 'batalkan' => [
                'alasan' => ['required', 'string', 'max:2000'],
            ],
            'teruskan' => [
                'pegawaiTujuanId' => ['required', 'integer', 'exists:pegawais,id'],
            ],
            'selesaikan' => [
                'penandatanganId' => ['nullable', 'integer', 'exists:pegawais,id'],
            ],
            default => [],
        };
    }

    public function resetFields(): void
    {
        $this->reset('alasan', 'pegawaiTujuanId', 'penandatanganId');
    }
}
