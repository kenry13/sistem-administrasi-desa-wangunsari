<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Surat\SuratLampiran;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;

final class SuratLampiranController
{
    public function __invoke(Request $request, SuratLampiran $lampiran): BinaryFileResponse
    {
        Gate::authorize('view', $lampiran);
        abort_unless($lampiran->disk === config('surat.private_disk'), 404);

        $disk = Storage::disk($lampiran->disk);
        abort_unless($disk->exists($lampiran->path), 404);

        $aktor = $request->user();
        abort_unless($aktor instanceof User, 403);

        activity('data-sensitif')
            ->causedBy($aktor)
            ->withProperties([
                'surat_id' => $lampiran->surat_id,
                'jenis_lampiran' => $lampiran->jenis->value,
            ])
            ->log('Lampiran surat diakses');

        return response()->file($disk->path($lampiran->path), [
            'Content-Type' => $lampiran->mime,
            'Content-Disposition' => HeaderUtils::makeDisposition('inline', $lampiran->nama_asli),
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
