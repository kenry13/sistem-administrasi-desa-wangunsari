<?php

declare(strict_types=1);

namespace App\Livewire\Forms;

use Closure;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Form;

final class PengaturanDesaForm extends Form
{
    public string $nama = '';

    public string $kecamatan = '';

    public string $kabupaten = '';

    public string $provinsi = '';

    public string $kodePos = '';

    public string $alamat = '';

    public string $telepon = '';

    public string $email = '';

    public ?TemporaryUploadedFile $logo = null;

    public string $formatNomor = '{urut}/{kode}/{bulan-romawi}/{tahun}';

    public string $kodeKeterangan = 'SKT';

    public string $kodeDomisili = 'DOM';

    public string $kodeKelahiran = 'KEL';

    public string $kodePindah = 'PIN';

    public string $kodeNikah = 'NKH';

    public string $kodeKartuKeluarga = 'KK';

    public string $kodeKematian = 'KMT';

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'nama' => ['nullable', 'string', 'max:255'],
            'kecamatan' => ['nullable', 'string', 'max:255'],
            'kabupaten' => ['nullable', 'string', 'max:255'],
            'provinsi' => ['nullable', 'string', 'max:255'],
            'kodePos' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:2000'],
            'telepon' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'logo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png',
                'mimetypes:image/jpeg,image/png',
                'max:2048',
            ],
            'formatNomor' => [
                'required',
                'string',
                'max:255',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || ! str_contains($value, '{urut}')) {
                        $fail('Format nomor surat wajib memuat {urut}.');

                        return;
                    }

                    $formatTanpaPlaceholderValid = str_replace(
                        ['{urut}', '{kode}', '{bulan-romawi}', '{tahun}'],
                        '',
                        $value,
                    );

                    if (str_contains($formatTanpaPlaceholderValid, '{') || str_contains($formatTanpaPlaceholderValid, '}')) {
                        $fail('Format nomor surat memuat placeholder yang tidak dikenal.');
                    }
                },
            ],
            'kodeKeterangan' => $this->kodeRules('kodeKeterangan'),
            'kodeDomisili' => $this->kodeRules('kodeDomisili'),
            'kodeKelahiran' => $this->kodeRules('kodeKelahiran'),
            'kodePindah' => $this->kodeRules('kodePindah'),
            'kodeNikah' => $this->kodeRules('kodeNikah'),
            'kodeKartuKeluarga' => $this->kodeRules('kodeKartuKeluarga'),
            'kodeKematian' => $this->kodeRules('kodeKematian'),
        ];
    }

    /**
     * @return array<int, mixed>
     */
    private function kodeRules(string $field): array
    {
        return [
            'required',
            'string',
            'max:10',
            'regex:/\A[A-Z0-9]+\z/',
            function (string $attribute, mixed $value, Closure $fail) use ($field): void {
                foreach ($this->kodeFields() as $otherField => $otherValue) {
                    if ($field !== $otherField && $value === $otherValue) {
                        $fail('Kode jenis surat harus unik.');

                        return;
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    private function kodeFields(): array
    {
        return [
            'kodeKeterangan' => $this->kodeKeterangan,
            'kodeDomisili' => $this->kodeDomisili,
            'kodeKelahiran' => $this->kodeKelahiran,
            'kodePindah' => $this->kodePindah,
            'kodeNikah' => $this->kodeNikah,
            'kodeKartuKeluarga' => $this->kodeKartuKeluarga,
            'kodeKematian' => $this->kodeKematian,
        ];
    }
}
