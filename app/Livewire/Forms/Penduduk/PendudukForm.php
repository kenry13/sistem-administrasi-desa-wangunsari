<?php

declare(strict_types=1);

namespace App\Livewire\Forms\Penduduk;

use App\Enums\JenisKelamin;
use App\Enums\StatusPenduduk;
use Illuminate\Validation\Rule;
use Livewire\Form;

final class PendudukForm extends Form
{
    public string $nik = '';

    public ?string $noKk = null;

    public string $nama = '';

    public string $jenisKelamin = '';

    public string $tempatLahir = '';

    public ?string $tanggalLahir = null;

    public ?string $agama = null;

    public ?string $pendidikan = null;

    public ?string $pekerjaan = null;

    public ?string $statusKawin = null;

    public ?string $hubDgnKk = null;

    public ?int $hubDgnKkUrutan = null;

    public string $wargaNegara = 'WNI';

    public ?string $negaraNama = null;

    public ?string $noPassport = null;

    public ?string $kitasKitap = null;

    public string $alamat = '';

    public ?int $rwId = null;

    public ?int $rtId = null;

    public string $status = 'aktif';

    public ?string $tanggalMeninggal = null;

    /** @return array<string, array<int, mixed>> */
    public function rules(?int $ignorePendudukId = null): array
    {
        $statusIsMeninggal = $this->status === StatusPenduduk::Meninggal->value;
        $wargaNegaraAsing = $this->wargaNegara === 'WNA';

        return [
            'nik' => ['required', 'regex:/\A[0-9]{16}\z/', Rule::unique('penduduks', 'nik')->ignore($ignorePendudukId)],
            'noKk' => ['nullable', 'regex:/\A[0-9]{16}\z/'],
            'nama' => ['required', 'string', 'max:255'],
            'jenisKelamin' => ['required', Rule::in(array_map(
                static fn (JenisKelamin $jenisKelamin): string => $jenisKelamin->value,
                JenisKelamin::cases(),
            ))],
            'tempatLahir' => ['required', 'string', 'max:255'],
            'tanggalLahir' => ['required', 'date', 'before_or_equal:today'],
            'agama' => ['nullable', 'string', 'max:255'],
            'pendidikan' => ['nullable', 'string', 'max:255'],
            'pekerjaan' => ['nullable', 'string', 'max:255'],
            'statusKawin' => ['nullable', 'string', 'max:255'],
            'hubDgnKk' => ['nullable', 'string', 'max:255'],
            'hubDgnKkUrutan' => ['nullable', 'integer', 'between:1,255'],
            'wargaNegara' => ['required', Rule::in(['WNI', 'WNA'])],
            'negaraNama' => [$wargaNegaraAsing ? 'required' : 'nullable', 'string', 'max:255'],
            'noPassport' => ['nullable', 'string', 'max:255'],
            'kitasKitap' => ['nullable', 'string', 'max:255'],
            'alamat' => ['required', 'string', 'max:5000'],
            'rwId' => ['nullable', 'integer', Rule::exists('rws', 'id')],
            'rtId' => $this->rwId === null
                ? ['nullable', 'prohibited']
                : ['nullable', 'integer', Rule::exists('rts', 'id')->where('rw_id', $this->rwId)],
            'status' => ['required', Rule::in(array_map(
                static fn (StatusPenduduk $status): string => $status->value,
                StatusPenduduk::cases(),
            ))],
            'tanggalMeninggal' => $statusIsMeninggal
                ? ['required', 'date', 'before_or_equal:today']
                : ['nullable', 'prohibited'],
        ];
    }

    /** @return array<string, mixed> */
    public function modelAttributes(): array
    {
        return [
            'nik' => trim($this->nik),
            'no_kk' => $this->nullableValue($this->noKk),
            'nama' => trim($this->nama),
            'jenis_kelamin' => $this->jenisKelamin,
            'tempat_lahir' => trim($this->tempatLahir),
            'tanggal_lahir' => $this->tanggalLahir,
            'agama' => $this->nullableValue($this->agama),
            'pendidikan' => $this->nullableValue($this->pendidikan),
            'pekerjaan' => $this->nullableValue($this->pekerjaan),
            'status_kawin' => $this->nullableValue($this->statusKawin),
            'hub_dgn_kk' => $this->nullableValue($this->hubDgnKk),
            'hub_dgn_kk_urutan' => $this->hubDgnKkUrutan,
            'warga_negara' => $this->wargaNegara,
            'negara_nama' => $this->wargaNegara === 'WNA' ? $this->nullableValue($this->negaraNama) : null,
            'no_passport' => $this->wargaNegara === 'WNA' ? $this->nullableValue($this->noPassport) : null,
            'kitas_kitap' => $this->wargaNegara === 'WNA' ? $this->nullableValue($this->kitasKitap) : null,
            'alamat' => trim($this->alamat),
            'rt_id' => $this->rtId,
            'status' => $this->status,
            'tanggal_meninggal' => $this->tanggalMeninggal,
        ];
    }

    private function nullableValue(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
