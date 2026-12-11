<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Surat\UnduhPdfSurat;
use App\Models\Surat\Surat;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

final class SuratPdfController
{
    public function __invoke(Request $request, Surat $surat, UnduhPdfSurat $unduhPdf): Response
    {
        Gate::authorize('viewPdf', $surat);

        $aktor = $request->user();
        abort_unless($aktor instanceof User, 403);

        return $unduhPdf->handle($aktor, $surat, $request->boolean('unduh'));
    }
}
