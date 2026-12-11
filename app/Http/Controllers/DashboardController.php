<?php

namespace App\Http\Controllers;

use App\Enums\RoleKode;
use App\Enums\StatusSurat;
use App\Models\Penduduk;
use App\Models\Surat\Surat;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $cards = [];
        $lettersByStatus = [];

        if ($user->hasRole(RoleKode::Penduduk->label())) {
            $ownedLetters = Surat::query()
                ->where(function (Builder $query) use ($user): void {
                    $query->where('pemohon_id', $user->penduduk_id)
                        ->orWhere('untuk_penduduk_id', $user->penduduk_id);
                });
            $activeStatuses = [
                StatusSurat::Draft->value,
                StatusSurat::MenungguRt->value,
                StatusSurat::MenungguRw->value,
                StatusSurat::MenungguDesa->value,
                StatusSurat::DiprosesDesa->value,
            ];

            $cards['surat-aktif'] = [
                'key' => 'surat-aktif',
                'label' => 'Surat aktif',
                'value' => (clone $ownedLetters)->whereIn('status', $activeStatuses)->count(),
                'icon' => 'document-text',
                'href' => route('surat.pelacakan'),
            ];
            $cards['surat-perlu-perbaikan'] = [
                'key' => 'surat-perlu-perbaikan',
                'label' => 'Perlu perbaikan',
                'value' => (clone $ownedLetters)->where('status', StatusSurat::PerluPerbaikan->value)->count(),
                'icon' => 'wrench-screwdriver',
                'href' => route('surat.pelacakan', ['status' => StatusSurat::PerluPerbaikan->value]),
            ];
        }

        $queueStatuses = [];

        if ($user->hasRole(RoleKode::RukunTetangga->label())) {
            $queueStatuses[] = StatusSurat::MenungguRt->value;
        }

        if ($user->hasRole(RoleKode::RukunWarga->label())) {
            $queueStatuses[] = StatusSurat::MenungguRw->value;
        }

        if ($queueStatuses !== []) {
            $cards['surat-antrean-wilayah'] = [
                'key' => 'surat-antrean-wilayah',
                'label' => 'Antrean wilayah',
                'value' => Surat::query()
                    ->untukPengguna($user)
                    ->bukanPemohonAtauTujuan($user)
                    ->whereIn('status', $queueStatuses)
                    ->count(),
                'icon' => 'inbox',
                'href' => route('surat.antrean'),
            ];
        }

        if ($user->hasRole(RoleKode::PihakDesa->label())) {
            $cards['surat-antrean-desa'] = [
                'key' => 'surat-antrean-desa',
                'label' => 'Antrean Desa',
                'value' => Surat::query()
                    ->untukPengguna($user)
                    ->whereIn('status', [
                        StatusSurat::MenungguDesa->value,
                        StatusSurat::DiprosesDesa->value,
                    ])
                    ->bukanPemohonAtauTujuan($user)
                    ->count(),
                'icon' => 'briefcase',
                'href' => route('surat.antrean', ['tahap' => 'desa']),
            ];
            $cards['penduduk-total'] = [
                'key' => 'penduduk-total',
                'label' => 'Jumlah penduduk',
                'value' => Penduduk::query()->count(),
                'icon' => 'users',
            ];
        }

        if ($user->hasRole(RoleKode::Administrator->label())) {
            $cards['pengguna-total'] = [
                'key' => 'pengguna-total',
                'label' => 'Jumlah pengguna',
                'value' => User::query()->count(),
                'icon' => 'user-group',
            ];
            $cards['penduduk-total'] = [
                'key' => 'penduduk-total',
                'label' => 'Jumlah penduduk',
                'value' => Penduduk::query()->count(),
                'icon' => 'users',
            ];

            $statusCounts = Surat::query()
                ->select('status')
                ->selectRaw('COUNT(*) AS jumlah')
                ->groupBy('status')
                ->pluck('jumlah', 'status');

            $lettersByStatus = array_map(
                fn (StatusSurat $status): array => [
                    'key' => $status->value,
                    'label' => $status->label(),
                    'value' => (int) ($statusCounts[$status->value] ?? 0),
                ],
                StatusSurat::cases(),
            );
        }

        return view('dashboard', [
            'cards' => array_values($cards),
            'lettersByStatus' => $lettersByStatus,
        ]);
    }
}
