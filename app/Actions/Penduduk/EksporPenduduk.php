<?php

declare(strict_types=1);

namespace App\Actions\Penduduk;

use App\Enums\JenisKelamin;
use App\Enums\StatusPenduduk;
use App\Models\Penduduk;
use App\Models\Rt;
use App\Models\User;
use App\Queries\Penduduk\DaftarPendudukQuery;
use App\Services\Penduduk\PendudukSpreadsheet;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Rap2hpoutre\FastExcel\FastExcel;

final readonly class EksporPenduduk
{
    public function __construct(
        private DaftarPendudukQuery $daftarPenduduk,
        private PendudukSpreadsheet $spreadsheet,
    ) {}

    /** @param array<string, mixed> $input */
    public function handle(User $actor, array $input): string
    {
        Gate::forUser($actor)->authorize('viewAny', Penduduk::class);

        if (! RateLimiter::attempt('penduduk-export:'.$actor->getKey(), 10, static fn (): bool => true, 60)) {
            abort(429, 'Batas ekspor tercapai. Coba kembali dalam satu menit.');
        }

        $filters = Validator::make($input, [
            'search' => ['nullable', 'string', 'max:255'],
            'rwId' => ['nullable', 'integer', Rule::exists('rws', 'id')],
            'rtId' => ['nullable', 'integer', Rule::exists('rts', 'id')],
            'status' => ['nullable', Rule::in(array_map(
                static fn (StatusPenduduk $status): string => $status->value,
                StatusPenduduk::cases(),
            ))],
            'jenisKelamin' => ['nullable', Rule::in(array_map(
                static fn (JenisKelamin $jenisKelamin): string => $jenisKelamin->value,
                JenisKelamin::cases(),
            ))],
        ])->validate();

        if (isset($filters['rtId'], $filters['rwId'])) {
            abort_unless(
                Rt::query()->whereKey($filters['rtId'])->where('rw_id', $filters['rwId'])->exists(),
                422,
                'RT yang dipilih tidak sesuai dengan RW.',
            );
        }

        $filters['rwId'] = isset($filters['rwId']) ? (int) $filters['rwId'] : null;
        $filters['rtId'] = isset($filters['rtId']) ? (int) $filters['rtId'] : null;
        $filters['search'] = trim($filters['search'] ?? '');
        $fullNik = Gate::forUser($actor)->allows('create', Penduduk::class);
        $query = $this->daftarPenduduk->forExport($filters);
        $count = 0;
        $rows = (function () use ($query, $fullNik, &$count): \Generator {
            foreach ($query->lazyById(500, 'penduduks.id') as $penduduk) {
                $count++;

                yield [
                    'NIK' => $fullNik ? $penduduk->nik : $this->spreadsheet->maskIdentifier($penduduk->nik),
                    'No. KK' => $penduduk->no_kk ?? '',
                    'Nama' => $penduduk->nama,
                    'Jenis Kelamin' => $penduduk->jenis_kelamin->value,
                    'Tempat Lahir' => $penduduk->tempat_lahir,
                    'Tanggal Lahir' => $penduduk->tanggal_lahir->toDateString(),
                    'Agama' => $penduduk->agama ?? '',
                    'Pendidikan' => $penduduk->pendidikan ?? '',
                    'Pekerjaan' => $penduduk->pekerjaan ?? '',
                    'Status Kawin' => $penduduk->status_kawin ?? '',
                    'Hubungan dengan KK' => $penduduk->hub_dgn_kk ?? '',
                    'Urutan dalam KK' => $penduduk->hub_dgn_kk_urutan === null ? '' : (string) $penduduk->hub_dgn_kk_urutan,
                    'Warga Negara' => $penduduk->warga_negara,
                    'Nama Negara' => $penduduk->negara_nama ?? '',
                    'No. Paspor' => $penduduk->no_passport ?? '',
                    'KITAS/KITAP' => $penduduk->kitas_kitap ?? '',
                    'Alamat' => $penduduk->alamat,
                    'RW' => $penduduk->rt?->rw?->nomor === null ? '' : (string) $penduduk->rt->rw->nomor,
                    'RT' => $penduduk->rt?->nomor === null ? '' : (string) $penduduk->rt->nomor,
                    'Status Penduduk' => $penduduk->status->value,
                    'Tanggal Meninggal' => $penduduk->tanggal_meninggal?->toDateString() ?? '',
                ];
            }
        })();

        $disk = Storage::disk('local');
        $directory = 'penduduk/downloads';
        $disk->makeDirectory($directory);
        $relativePath = $directory.'/ekspor-penduduk-'.Str::random(24).'.xlsx';

        (new FastExcel($rows))
            ->stringValues()
            ->escapeFormulas()
            ->export($disk->path($relativePath));

        activity('penduduk')
            ->causedBy($actor)
            ->withProperties([
                'jumlah_baris' => $count,
                'filter' => [
                    'pencarian_digunakan' => $filters['search'] !== '',
                    'rw_id' => $filters['rwId'],
                    'rt_id' => $filters['rtId'],
                    'status' => $filters['status'] ?? null,
                    'jenis_kelamin' => $filters['jenisKelamin'] ?? null,
                ],
                'nik_penuh' => $fullNik,
            ])
            ->log('Data penduduk diekspor');

        return $disk->path($relativePath);
    }
}
