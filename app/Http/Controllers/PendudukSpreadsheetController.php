<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Penduduk\EksporPenduduk;
use App\Actions\Penduduk\UnduhKesalahanImporPenduduk;
use App\Actions\Penduduk\UnduhTemplatePenduduk;
use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class PendudukSpreadsheetController extends Controller
{
    public function template(Request $request, UnduhTemplatePenduduk $unduhTemplate): BinaryFileResponse
    {
        return response()
            ->download($unduhTemplate->handle($this->actor($request)), 'template-penduduk.xlsx')
            ->deleteFileAfterSend(true);
    }

    public function export(Request $request, EksporPenduduk $ekspor): BinaryFileResponse
    {
        return response()
            ->download(
                $ekspor->handle($this->actor($request), $request->only(['search', 'rwId', 'rtId', 'status', 'jenisKelamin'])),
                'data-penduduk.xlsx',
            )
            ->deleteFileAfterSend(true);
    }

    public function errors(
        Request $request,
        string $token,
        UnduhKesalahanImporPenduduk $unduhKesalahan,
    ): BinaryFileResponse {
        return response()
            ->download($unduhKesalahan->handle($this->actor($request), $token), 'kesalahan-impor-penduduk.xlsx')
            ->deleteFileAfterSend(true);
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
