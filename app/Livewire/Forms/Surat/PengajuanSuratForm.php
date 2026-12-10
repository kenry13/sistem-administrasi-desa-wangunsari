<?php

declare(strict_types=1);

namespace App\Livewire\Forms\Surat;

use App\Enums\JenisSurat;
use Illuminate\Validation\Rule;
use Livewire\Form;

final class PengajuanSuratForm extends Form
{
    public ?int $untukPendudukId = null;

    /** @var array<string, mixed> */
    public array $detail = [];

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(JenisSurat $jenis, bool $wajibLengkap = false): array
    {
        return self::rulesUntuk($jenis, $wajibLengkap);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rulesUntuk(JenisSurat $jenis, bool $wajibLengkap = false): array
    {
        $bidang = config("surat.jenis.{$jenis->value}.bidang", []);
        $rules = [
            'untukPendudukId' => ['nullable', 'integer'],
            'detail' => ['sometimes', 'array:'.implode(',', array_keys($bidang))],
        ];

        foreach ($bidang as $nama => $definisi) {
            $rules["detail.{$nama}"] = [
                $wajibLengkap && $definisi['wajib'] ? 'required' : 'nullable',
                ...match ($definisi['tipe']) {
                    'select' => ['integer'],
                    'date' => ['date', 'before_or_equal:today'],
                    default => ['string', 'max:'.($definisi['maksimum'] ?? 5000)],
                },
            ];

            if (($definisi['sumber'] ?? null) === 'jenis_surat_keterangan') {
                $rules["detail.{$nama}"][] = Rule::exists('jenis_surat_keterangans', 'id')
                    ->where('is_aktif', true);
            }
        }

        return $rules;
    }
}
