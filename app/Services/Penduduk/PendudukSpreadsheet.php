<?php

declare(strict_types=1);

namespace App\Services\Penduduk;

use App\Enums\JenisKelamin;
use App\Enums\StatusPenduduk;
use App\Models\Penduduk;
use App\Models\Rw;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Rap2hpoutre\FastExcel\FastExcel;

final class PendudukSpreadsheet
{
    /** @var array<string, string> */
    private const HEADERS = [
        'NIK' => 'nik',
        'No. KK' => 'no_kk',
        'Nama' => 'nama',
        'Jenis Kelamin' => 'jenis_kelamin',
        'Tempat Lahir' => 'tempat_lahir',
        'Tanggal Lahir' => 'tanggal_lahir',
        'Agama' => 'agama',
        'Pendidikan' => 'pendidikan',
        'Pekerjaan' => 'pekerjaan',
        'Status Kawin' => 'status_kawin',
        'Hubungan dengan KK' => 'hub_dgn_kk',
        'Urutan dalam KK' => 'hub_dgn_kk_urutan',
        'Warga Negara' => 'warga_negara',
        'Nama Negara' => 'negara_nama',
        'No. Paspor' => 'no_passport',
        'KITAS/KITAP' => 'kitas_kitap',
        'Alamat' => 'alamat',
        'RW' => 'rw_nomor',
        'RT' => 'rt_nomor',
        'Status Penduduk' => 'status',
        'Tanggal Meninggal' => 'tanggal_meninggal',
    ];

    /** @var array<string, list<string>> */
    private const OPTIONS = [
        'agama' => ['Islam', 'Kristen Protestan', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Kepercayaan', 'Lainnya'],
        'pendidikan' => ['Tidak/Belum Sekolah', 'SD/MI', 'SMP/MTs', 'SMA/SMK/MA', 'Diploma I/II', 'Diploma III', 'Diploma IV/S1', 'S2', 'S3', 'Lainnya'],
        'pekerjaan' => ['Belum/Tidak Bekerja', 'Pelajar/Mahasiswa', 'Ibu Rumah Tangga', 'PNS', 'TNI', 'Polri', 'Pegawai BUMN/BUMD', 'Karyawan Swasta', 'Wiraswasta', 'Petani/Pekebun', 'Buruh', 'Nelayan', 'Lainnya'],
        'status_kawin' => ['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati', 'Lainnya'],
    ];

    /** @return list<string> */
    public function headers(): array
    {
        return array_keys(self::HEADERS);
    }

    /** @return array<string, string> */
    public function exampleRow(): array
    {
        return [
            'NIK' => '0000000000000001',
            'No. KK' => '0000000000000002',
            'Nama' => 'CONTOH FIKTIF - HAPUS SEBELUM IMPOR',
            'Jenis Kelamin' => 'L',
            'Tempat Lahir' => 'Contoh',
            'Tanggal Lahir' => '2000-01-01',
            'Agama' => 'Islam',
            'Pendidikan' => 'SMA/SMK/MA',
            'Pekerjaan' => 'Pelajar/Mahasiswa',
            'Status Kawin' => 'Belum Kawin',
            'Hubungan dengan KK' => 'Kepala Keluarga',
            'Urutan dalam KK' => '1',
            'Warga Negara' => 'WNI',
            'Nama Negara' => '',
            'No. Paspor' => '',
            'KITAS/KITAP' => '',
            'Alamat' => 'Alamat contoh fiktif',
            'RW' => '1',
            'RT' => '1',
            'Status Penduduk' => StatusPenduduk::Aktif->value,
            'Tanggal Meninggal' => '',
        ];
    }

    /** @return list<array{Kolom: string, Petunjuk: string}> */
    public function instructions(): array
    {
        return [
            ['Kolom' => 'Semua nomor identitas', 'Petunjuk' => 'NIK, No. KK, RW, RT, dan urutan dalam KK harus berupa TEKS. Jangan gunakan format angka atau notasi ilmiah agar angka nol tidak hilang.'],
            ['Kolom' => 'Tanggal', 'Petunjuk' => 'Gunakan YYYY-MM-DD atau DD/MM/YYYY. Tanggal lahir dan tanggal meninggal tidak boleh di masa depan.'],
            ['Kolom' => 'Jenis Kelamin', 'Petunjuk' => 'Nilai yang diterima: L atau P.'],
            ['Kolom' => 'Agama', 'Petunjuk' => implode(', ', self::OPTIONS['agama']).'; nilai khusus dapat ditulis sebagai Lainnya: nama.'],
            ['Kolom' => 'Pendidikan', 'Petunjuk' => implode(', ', self::OPTIONS['pendidikan']).'; nilai khusus dapat ditulis sebagai Lainnya: nama.'],
            ['Kolom' => 'Pekerjaan', 'Petunjuk' => implode(', ', self::OPTIONS['pekerjaan']).'; nilai khusus dapat ditulis sebagai Lainnya: nama.'],
            ['Kolom' => 'Status Kawin', 'Petunjuk' => implode(', ', self::OPTIONS['status_kawin']).'; nilai khusus dapat ditulis sebagai Lainnya: nama.'],
            ['Kolom' => 'Status Penduduk', 'Petunjuk' => implode(', ', array_map(
                static fn (StatusPenduduk $status): string => $status->value,
                StatusPenduduk::cases(),
            )).'.'],
            ['Kolom' => 'Warga Negara', 'Petunjuk' => 'Gunakan WNI atau WNA. Untuk WNA, Nama Negara dan No. Paspor wajib diisi.'],
            ['Kolom' => 'Tanggal Meninggal', 'Petunjuk' => 'Wajib diisi jika Status Penduduk adalah meninggal; kosongkan untuk status lain.'],
            ['Kolom' => 'Lokasi', 'Petunjuk' => 'Isi nomor RW dan RT, bukan ID. Kosongkan keduanya jika lokasi belum ditentukan. Nomor RT harus berada di RW yang dipilih.'],
            ['Kolom' => 'Baris contoh', 'Petunjuk' => 'Baris CONTOH FIKTIF hanya contoh format. Hapus baris tersebut sebelum mengunggah data.'],
            ['Kolom' => 'Pembaruan data', 'Petunjuk' => 'Pencocokan dilakukan dengan NIK yang sama. Sel kosong tidak menghapus nilai lama.'],
        ];
    }

    /**
     * @return list<array{row: int, values: array<string, mixed>}>
     */
    public function readRows(string $path, string $extension): array
    {
        $reader = (new FastExcel)
            ->limitRows(2001)
            ->limitColumns(count(self::HEADERS) + 1);

        if ($extension === 'csv') {
            $reader->configureCsv(',', '"', 'UTF-8', true);
        } else {
            $reader->sheet('Penduduk');
        }

        $rows = [];
        $rowNumber = 1;

        foreach ($reader->importLazy($path) as $values) {
            $rowNumber++;

            if (! is_array($values)) {
                continue;
            }

            $isEmpty = collect($values)->every(static fn (mixed $value): bool => $value === null || trim((string) $value) === '');

            if (! $isEmpty) {
                $rows[] = ['row' => $rowNumber, 'values' => $values];
            }
        }

        return $rows;
    }

    /**
     * @param  list<array{row: int, values: array<string, mixed>}>  $rows
     * @return array{
     *     records: list<array{row: int, values: array<string, mixed>, attributes: array<string, mixed>, operation: string, errors: list<array{column: string, message: string}>}>,
     *     errors: list<array{row: int, nik: string, column: string, message: string}>,
     *     counts: array{valid: int, create: int, update: int, skip: int, rejected: int}
     * }
     */
    public function validateRows(array $rows, string $existingMode): array
    {
        $nikCounts = [];
        $niks = [];

        foreach ($rows as $row) {
            $value = $row['values']['NIK'] ?? null;

            if (is_string($value) && preg_match('/\A[0-9]{16}\z/', trim($value)) === 1) {
                $nik = trim($value);
                $nikCounts[$nik] = ($nikCounts[$nik] ?? 0) + 1;
                $niks[] = $nik;
            }
        }

        $existingResidents = Penduduk::withTrashed()
            ->with('user:id,penduduk_id,nik')
            ->whereIn('nik', array_values(array_unique($niks)))
            ->get([
                'id',
                'nik',
                'status',
                'deleted_at',
            ])
            ->keyBy('nik');

        $rwRows = Rw::query()
            ->with('rts:id,rw_id,nomor')
            ->get(['id', 'nomor'])
            ->keyBy('nomor');

        $records = [];
        $errors = [];

        foreach ($rows as $row) {
            $source = $row['values'];
            $issues = [];
            $missingHeaders = array_diff($this->headers(), array_keys($source));
            $extraHeaders = array_diff(array_keys($source), $this->headers());

            if ($missingHeaders !== [] || $extraHeaders !== []) {
                $issues[] = [
                    'column' => 'Header',
                    'message' => 'Header kolom tidak sesuai template. Unduh template terbaru dan gunakan nama kolom yang tersedia.',
                ];
            }

            foreach (['NIK', 'No. KK', 'RW', 'RT', 'Urutan dalam KK'] as $identifierColumn) {
                $value = $source[$identifierColumn] ?? null;

                if ($value !== null && $value !== '' && ! is_string($value)) {
                    $issues[] = [
                        'column' => $identifierColumn,
                        'message' => 'Kolom nomor harus disimpan sebagai teks, bukan angka.',
                    ];
                }
            }

            $attributes = $this->toAttributes($source);
            $validator = Validator::make(
                $attributes,
                $this->rules(),
                [
                    'nik.required' => 'NIK wajib diisi.',
                    'nik.regex' => 'NIK harus 16 digit angka dan disimpan sebagai teks.',
                    'no_kk.regex' => 'No. KK harus 16 digit angka dan disimpan sebagai teks.',
                    'nama.required' => 'Nama wajib diisi.',
                    'jenis_kelamin.required' => 'Jenis kelamin wajib diisi.',
                    'jenis_kelamin.in' => 'Jenis kelamin harus L atau P.',
                    'tempat_lahir.required' => 'Tempat lahir wajib diisi.',
                    'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
                    'tanggal_lahir.date_format' => 'Tanggal lahir harus berformat YYYY-MM-DD atau DD/MM/YYYY.',
                    'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh di masa depan.',
                    'warga_negara.required' => 'Warga Negara wajib diisi.',
                    'warga_negara.in' => 'Warga Negara harus WNI atau WNA.',
                    'negara_nama.required_if' => 'Nama Negara wajib diisi untuk WNA.',
                    'no_passport.required_if' => 'No. Paspor wajib diisi untuk WNA.',
                    'alamat.required' => 'Alamat wajib diisi.',
                    'status.required' => 'Status Penduduk wajib diisi.',
                    'status.in' => 'Status Penduduk tidak dikenal.',
                    'tanggal_meninggal.required_if' => 'Tanggal Meninggal wajib diisi untuk status meninggal.',
                    'tanggal_meninggal.date_format' => 'Tanggal Meninggal harus berformat YYYY-MM-DD atau DD/MM/YYYY.',
                    'tanggal_meninggal.before_or_equal' => 'Tanggal Meninggal tidak boleh di masa depan.',
                ],
                $this->attributeLabels(),
            );

            foreach ($validator->errors()->messages() as $field => $messages) {
                foreach ($messages as $message) {
                    $issues[] = [
                        'column' => $this->labelFor($field),
                        'message' => $message,
                    ];
                }
            }

            $nik = is_string($attributes['nik'] ?? null) ? trim($attributes['nik']) : '';

            if ($nik !== '' && ($nikCounts[$nik] ?? 0) > 1) {
                $issues[] = [
                    'column' => 'NIK',
                    'message' => 'NIK ini muncul lebih dari sekali dalam file.',
                ];
            }

            $rtId = $this->resolveRtId($attributes, $rwRows, $issues);

            if (($attributes['warga_negara'] ?? null) === 'WNI') {
                foreach (['negara_nama' => 'Nama Negara', 'no_passport' => 'No. Paspor', 'kitas_kitap' => 'KITAS/KITAP'] as $field => $label) {
                    if (($attributes[$field] ?? '') !== '') {
                        $issues[] = [
                            'column' => $label,
                            'message' => 'Kolom ini hanya boleh diisi untuk WNA.',
                        ];
                    }
                }
            }

            if ($nik !== '' && ($existingResidents->get($nik)?->trashed() ?? false)) {
                $issues[] = [
                    'column' => 'NIK',
                    'message' => 'NIK terkait data yang sudah dihapus dan tidak dapat digunakan untuk impor.',
                ];
            }

            $existing = $nik !== '' ? $existingResidents->get($nik) : null;
            $operation = $existing === null ? 'create' : ($existingMode === 'update' ? 'update' : 'skip');

            if (
                $existing !== null
                && $existingMode === 'update'
                && $existing->status->value !== ($attributes['status'] ?? null)
                && (
                    in_array($existing->status, [StatusPenduduk::Pindah, StatusPenduduk::Meninggal], true)
                    || in_array($attributes['status'] ?? null, [StatusPenduduk::Pindah->value, StatusPenduduk::Meninggal->value], true)
                )
            ) {
                $issues[] = [
                    'column' => 'Status Penduduk',
                    'message' => 'Perubahan status pindah atau meninggal harus dilakukan melalui halaman Penduduk.',
                ];
            }

            if ($existing !== null && $existingMode === 'update' && $existing->user !== null && $existing->user->nik !== $existing->nik) {
                $issues[] = [
                    'column' => 'NIK',
                    'message' => 'NIK akun tertaut tidak sesuai. Perbaiki data melalui halaman Penduduk sebelum impor.',
                ];
            }

            if ($issues !== []) {
                foreach ($issues as $issue) {
                    $errors[] = [
                        'row' => $row['row'],
                        'nik' => $this->maskIdentifier($nik),
                        'column' => $issue['column'],
                        'message' => $issue['message'],
                    ];
                }

                $operation = 'rejected';
            }

            $attributes['rt_id'] = $rtId;
            unset($attributes['rw_nomor'], $attributes['rt_nomor']);

            $records[] = [
                'row' => $row['row'],
                'values' => $source,
                'attributes' => $attributes,
                'operation' => $operation,
                'errors' => $issues,
            ];
        }

        $valid = collect($records)->whereNotIn('operation', ['rejected'])->count();

        return [
            'records' => $records,
            'errors' => $errors,
            'counts' => [
                'valid' => $valid,
                'create' => collect($records)->where('operation', 'create')->count(),
                'update' => collect($records)->where('operation', 'update')->count(),
                'skip' => collect($records)->where('operation', 'skip')->count(),
                'rejected' => collect($records)->where('operation', 'rejected')->count(),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $source
     * @return array<string, mixed>
     */
    public function errorFileRow(array $source, int $row, string $reason): array
    {
        $rowValues = [];

        foreach (self::HEADERS as $header => $field) {
            $value = $source[$header] ?? '';

            if ($header === 'NIK' || $header === 'No. KK') {
                $value = $this->maskIdentifier((string) $value);
            }

            $rowValues[$header] = is_scalar($value) || $value === null ? (string) $value : '';
        }

        $rowValues['Baris Sumber'] = (string) $row;
        $rowValues['Alasan Ditolak'] = $reason;

        return $rowValues;
    }

    public function maskIdentifier(string $value): string
    {
        $value = trim($value);

        return preg_match('/\A[0-9]{16}\z/', $value) === 1
            ? substr($value, 0, 4).'••••••••'.substr($value, -4)
            : '••••';
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(): array
    {
        $validOptions = static function (string $field): \Closure {
            return static function (string $attribute, mixed $value, \Closure $fail) use ($field): void {
                if ($value === null || $value === '') {
                    return;
                }

                $allowed = self::OPTIONS[$field] ?? [];
                $isCustom = is_string($value) && preg_match('/\ALainnya:\s*\S/u', $value) === 1;

                if (! in_array($value, $allowed, true) && ! $isCustom) {
                    $fail('Nilai '.$attribute.' tidak termasuk pilihan yang diterima.');
                }
            };
        };

        return [
            'nik' => ['required', 'string', 'regex:/\A[0-9]{16}\z/'],
            'no_kk' => ['nullable', 'string', 'regex:/\A[0-9]{16}\z/'],
            'nama' => ['required', 'string', 'max:255'],
            'jenis_kelamin' => ['required', Rule::in(array_map(
                static fn (JenisKelamin $jenisKelamin): string => $jenisKelamin->value,
                JenisKelamin::cases(),
            ))],
            'tempat_lahir' => ['required', 'string', 'max:255'],
            'tanggal_lahir' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'agama' => ['nullable', 'string', 'max:255', $validOptions('agama')],
            'pendidikan' => ['nullable', 'string', 'max:255', $validOptions('pendidikan')],
            'pekerjaan' => ['nullable', 'string', 'max:255', $validOptions('pekerjaan')],
            'status_kawin' => ['nullable', 'string', 'max:255', $validOptions('status_kawin')],
            'hub_dgn_kk' => ['nullable', 'string', 'max:255'],
            'hub_dgn_kk_urutan' => ['nullable', 'integer', 'between:1,255'],
            'warga_negara' => ['required', Rule::in(['WNI', 'WNA'])],
            'negara_nama' => ['nullable', 'required_if:warga_negara,WNA', 'string', 'max:255'],
            'no_passport' => ['nullable', 'required_if:warga_negara,WNA', 'string', 'max:255'],
            'kitas_kitap' => ['nullable', 'string', 'max:255'],
            'alamat' => ['required', 'string', 'max:5000'],
            'rw_nomor' => ['nullable', 'string', 'regex:/\A[0-9]{1,5}\z/'],
            'rt_nomor' => ['nullable', 'string', 'regex:/\A[0-9]{1,5}\z/'],
            'status' => ['required', Rule::in(array_map(
                static fn (StatusPenduduk $status): string => $status->value,
                StatusPenduduk::cases(),
            ))],
            'tanggal_meninggal' => [
                'nullable',
                'required_if:status,meninggal',
                'prohibited_unless:status,meninggal',
                'date_format:Y-m-d',
                'before_or_equal:today',
            ],
        ];
    }

    /** @return array<string, string> */
    private function attributeLabels(): array
    {
        return [
            'nik' => 'NIK',
            'no_kk' => 'No. KK',
            'nama' => 'Nama',
            'jenis_kelamin' => 'Jenis Kelamin',
            'tempat_lahir' => 'Tempat Lahir',
            'tanggal_lahir' => 'Tanggal Lahir',
            'agama' => 'Agama',
            'pendidikan' => 'Pendidikan',
            'pekerjaan' => 'Pekerjaan',
            'status_kawin' => 'Status Kawin',
            'hub_dgn_kk' => 'Hubungan dengan KK',
            'hub_dgn_kk_urutan' => 'Urutan dalam KK',
            'warga_negara' => 'Warga Negara',
            'negara_nama' => 'Nama Negara',
            'no_passport' => 'No. Paspor',
            'kitas_kitap' => 'KITAS/KITAP',
            'alamat' => 'Alamat',
            'rw_nomor' => 'RW',
            'rt_nomor' => 'RT',
            'status' => 'Status Penduduk',
            'tanggal_meninggal' => 'Tanggal Meninggal',
        ];
    }

    private function labelFor(string $field): string
    {
        return $this->attributeLabels()[$field] ?? $field;
    }

    /**
     * @param  array<string, mixed>  $source
     * @return array<string, mixed>
     */
    private function toAttributes(array $source): array
    {
        $attributes = [];

        foreach (self::HEADERS as $header => $field) {
            $value = $source[$header] ?? null;

            if ($value instanceof DateTimeInterface) {
                $value = $value->format('Y-m-d');
            } elseif (is_string($value)) {
                $value = trim($value);
            }

            if ($value === '') {
                $value = null;
            }

            if (in_array($field, ['tanggal_lahir', 'tanggal_meninggal'], true) && is_string($value)) {
                $value = $this->normalizeDate($value) ?? $value;
            }

            if ($field === 'hub_dgn_kk_urutan' && is_string($value) && ctype_digit($value)) {
                $value = (int) $value;
            }

            $attributes[$field] = $value;
        }

        return $attributes;
    }

    private function normalizeDate(string $value): ?string
    {
        foreach (['!Y-m-d', '!d/m/Y'] as $format) {
            $date = DateTimeImmutable::createFromFormat($format, $value);
            $errors = DateTimeImmutable::getLastErrors();

            if (
                $date !== false
                && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            ) {
                return $date->format('Y-m-d');
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  EloquentCollection<int, Rw>  $rwRows
     * @param  list<array{column: string, message: string}>  $issues
     */
    private function resolveRtId(array $attributes, EloquentCollection $rwRows, array &$issues): ?int
    {
        $rwNumber = $attributes['rw_nomor'] ?? null;
        $rtNumber = $attributes['rt_nomor'] ?? null;

        if (($rwNumber === null) !== ($rtNumber === null)) {
            $issues[] = [
                'column' => $rwNumber === null ? 'RW' : 'RT',
                'message' => 'Nomor RW dan RT harus diisi bersama atau dikosongkan bersama.',
            ];

            return null;
        }

        if ($rwNumber === null) {
            return null;
        }

        $rw = $rwRows->get((int) $rwNumber);

        if ($rw === null) {
            $issues[] = [
                'column' => 'RW',
                'message' => 'Nomor RW tidak ditemukan.',
            ];

            return null;
        }

        $rt = $rw->rts->firstWhere('nomor', (int) $rtNumber);

        if ($rt === null) {
            $issues[] = [
                'column' => 'RT',
                'message' => 'Nomor RT tidak ditemukan di dalam RW yang dipilih.',
            ];

            return null;
        }

        return $rt->getKey();
    }
}
