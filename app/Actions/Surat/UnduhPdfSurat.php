<?php

declare(strict_types=1);

namespace App\Actions\Surat;

use App\Enums\JenisSurat;
use App\Enums\PeranPihak;
use App\Models\Surat\Surat;
use App\Models\User;
use App\Services\Pengaturan\PengaturanDesa;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

final readonly class UnduhPdfSurat
{
    public function __construct(private PengaturanDesa $pengaturanDesa) {}

    public function handle(User $aktor, Surat $surat, bool $unduh): Response
    {
        $template = match ($surat->jenis) {
            JenisSurat::Keterangan => 'pdf.surat.keterangan',
            JenisSurat::Domisili => 'pdf.surat.domisili',
            default => null,
        };

        if ($template === null) {
            return response(
                'PDF untuk jenis surat '.$surat->jenis->label().' belum didukung.',
                Response::HTTP_UNPROCESSABLE_ENTITY,
                ['Content-Type' => 'text/plain; charset=UTF-8'],
            );
        }

        $surat->loadMissing([
            'pihaks',
            'keterangan.jenisKeterangan',
            'domisili',
        ]);

        $pengaturan = $this->pengaturanDesa->all();
        $subjek = $surat->pihaks->firstWhere('peran', PeranPihak::Subjek);
        $namaFile = 'surat-'.Str::slug($surat->no_resi).'.pdf';
        $kontenPdf = Pdf::loadView($template, [
            'surat' => $surat,
            'pengaturan' => $pengaturan,
            'subjek' => $subjek,
            'logoDataUri' => $this->logoDataUri($pengaturan['desa.logo']),
        ])
            ->setPaper('A4')
            ->setOptions([
                'defaultFont' => 'DejaVu Sans',
                'isRemoteEnabled' => false,
                'isPhpEnabled' => false,
                'isJavascriptEnabled' => false,
                'allowedRemoteHosts' => [],
                'allowedProtocols' => [
                    'data://' => ['rules' => []],
                ],
                'chroot' => resource_path('views/pdf/surat'),
            ])
            ->output();

        if ($unduh) {
            activity('surat-pdf')
                ->causedBy($aktor)
                ->performedOn($surat)
                ->withProperties([
                    'surat_id' => $surat->getKey(),
                    'no_resi' => $surat->no_resi,
                ])
                ->log('PDF surat diunduh');
        }

        return response($kontenPdf, Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($unduh ? 'attachment' : 'inline').'; filename="'.$namaFile.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function logoDataUri(?string $path): ?string
    {
        if ($path === null) {
            return null;
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            throw new RuntimeException('Berkas logo yang tercatat pada pengaturan desa tidak ditemukan.');
        }

        $mimeType = $disk->mimeType($path);

        if (! in_array($mimeType, ['image/jpeg', 'image/png'], true)) {
            throw new RuntimeException('Format berkas logo pada pengaturan desa tidak didukung.');
        }

        return 'data:'.$mimeType.';base64,'.base64_encode($disk->get($path));
    }
}
