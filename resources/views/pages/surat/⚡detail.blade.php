<?php

declare(strict_types=1);

use App\Actions\Surat\BatalkanSurat;
use App\Actions\Surat\BeriNomorSurat;
use App\Actions\Surat\SerahkanSurat;
use App\Actions\Surat\SetujuiSurat;
use App\Actions\Surat\SelesaikanSurat;
use App\Actions\Surat\TerimaSuratDesa;
use App\Actions\Surat\TeruskanSuratDesa;
use App\Actions\Surat\TolakSurat;
use App\Enums\RoleKode;
use App\Enums\StatusSurat;
use App\Exceptions\TransisiSuratTidakValid;
use App\Livewire\Forms\Surat\TindakanSuratForm;
use App\Models\Pegawai;
use App\Models\Surat\Surat;
use App\Models\Surat\SuratLampiran;
use App\Models\Surat\SuratTracking;
use App\Models\User;
use App\Queries\Surat\DaftarPegawaiSuratQuery;
use Flux\Flux;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Detail Surat')] class extends Component
{
    #[Locked]
    public int $suratId;

    public TindakanSuratForm $form;

    public bool $showApprovalModal = false;

    public bool $showRejectModal = false;

    public bool $showForwardModal = false;

    public bool $showCompleteModal = false;

    public bool $showCancelModal = false;

    private DaftarPegawaiSuratQuery $daftarPegawai;

    public function boot(DaftarPegawaiSuratQuery $daftarPegawai): void
    {
        $this->daftarPegawai = $daftarPegawai;
    }

    public function mount(Surat $surat): void
    {
        $this->authorize('view', $surat);
        $this->suratId = $surat->getKey();
    }

    #[Computed]
    public function surat(): Surat
    {
        $surat = Surat::query()
            ->with([
                'rt:id,rw_id,nomor',
                'rw:id,nomor',
                'pihaks',
                'lampirans.surat',
                'keterangan.jenisKeterangan',
                'domisili',
                'trackings' => fn ($query) => $query->latest('waktu'),
            ])
            ->findOrFail($this->suratId);

        $this->authorize('view', $surat);

        return $surat;
    }

    #[Computed]
    public function pegawaiAktif(): Collection
    {
        return $this->daftarPegawai->handle();
    }

    public function mintaSetujui(): void
    {
        if (! $this->periksaOtorisasiModal(fn () => $this->authorize('approve', $this->surat))) {
            return;
        }

        $this->showApprovalModal = true;
    }

    public function setujui(SetujuiSurat $action): void
    {
        $surat = $this->jalankanAksi(
            fn (): Surat => $action->handle($this->aktor(), $this->surat),
            null,
        );

        if ($surat !== null) {
            $this->arahkanKeAntreanSetelahTindakan($surat, 'berhasil disetujui');
        }
    }

    public function mintaTolak(): void
    {
        if (! $this->periksaOtorisasiModal(fn () => $this->authorize('reject', $this->surat))) {
            return;
        }

        $this->form->resetFields();
        $this->showRejectModal = true;
    }

    public function tolak(TolakSurat $action): void
    {
        $this->form->validate($this->form->rulesFor('tolak'));

        $surat = $this->jalankanAksi(
            fn (): Surat => $action->handle($this->aktor(), $this->surat, $this->form->alasan),
            null,
        );

        if ($surat !== null) {
            $this->arahkanKeAntreanSetelahTindakan($surat, 'ditolak');
        }
    }

    public function terima(TerimaSuratDesa $action): void
    {
        $this->jalankanAksi(
            fn (): Surat => $action->handle($this->aktor(), $this->surat),
            'Surat berhasil diterima untuk diproses.',
        );
    }

    public function mintaTeruskan(): void
    {
        if (! $this->periksaOtorisasiModal(fn () => $this->authorize('forwardAtVillage', $this->surat))) {
            return;
        }

        $this->form->resetFields();
        $this->showForwardModal = true;
    }

    public function teruskan(TeruskanSuratDesa $action): void
    {
        $this->form->validate($this->form->rulesFor('teruskan'));
        $pegawaiTujuan = Pegawai::query()->findOrFail($this->form->pegawaiTujuanId);

        $this->jalankanAksi(
            fn (): Surat => $action->handle($this->aktor(), $this->surat, $pegawaiTujuan),
            'Surat diteruskan ke pegawai tujuan.',
        );
    }

    public function beriNomor(BeriNomorSurat $action): void
    {
        $surat = $this->jalankanAksi(
            fn (): Surat => $action->handle($this->aktor(), $this->surat),
            null,
        );

        if ($surat !== null) {
            Flux::toast(variant: 'success', text: 'Nomor surat: '.$surat->no_surat);
        }
    }

    public function mintaSelesaikan(): void
    {
        if (! $this->periksaOtorisasiModal(fn () => $this->authorize('complete', $this->surat))) {
            return;
        }

        $kepalaDesa = $this->pegawaiAktif
            ->first(fn (Pegawai $pegawai): bool => $pegawai->jabatan->is_kepala_desa);
        $this->form->resetFields();
        $this->form->penandatanganId = $kepalaDesa?->getKey();
        $this->showCompleteModal = true;
    }

    public function selesaikan(SelesaikanSurat $action): void
    {
        $this->form->validate($this->form->rulesFor('selesaikan'));
        $penandatangan = $this->form->penandatanganId === null
            ? null
            : Pegawai::query()->findOrFail($this->form->penandatanganId);

        $this->jalankanAksi(
            fn (): Surat => $action->handle($this->aktor(), $this->surat, $penandatangan),
            'Surat berhasil diselesaikan.',
        );
    }

    public function serahkan(SerahkanSurat $action): void
    {
        $this->jalankanAksi(
            fn (): Surat => $action->handle($this->aktor(), $this->surat),
            'Surat berhasil diserahkan.',
        );
    }

    public function mintaBatalkan(): void
    {
        if (! $this->periksaOtorisasiModal(fn () => $this->authorize('cancel', $this->surat))) {
            return;
        }

        $this->form->resetFields();
        $this->showCancelModal = true;
    }

    public function batalkan(BatalkanSurat $action): void
    {
        $this->form->validate($this->form->rulesFor('batalkan'));

        $this->jalankanAksi(
            fn (): Surat => $action->handle($this->aktor(), $this->surat, $this->form->alasan),
            'Surat berhasil dibatalkan.',
        );
    }

    public function maskNik(?string $nik): string
    {
        if (! is_string($nik) || strlen($nik) !== 16) {
            return '—';
        }

        return substr($nik, 0, 4).'••••••••'.substr($nik, -4);
    }

    public function nikUntukTampilan(?string $nik): string
    {
        return $this->bolehMelihatNikPenuh() ? ($nik ?? '—') : $this->maskNik($nik);
    }

    public function statusTahapAktif(StatusSurat $status): int
    {
        return match ($status) {
            StatusSurat::Draft, StatusSurat::PerluPerbaikan, StatusSurat::Dibatalkan => 0,
            StatusSurat::MenungguRt => 1,
            StatusSurat::MenungguRw => 2,
            StatusSurat::MenungguDesa, StatusSurat::DiprosesDesa => 3,
            StatusSurat::Selesai, StatusSurat::Diserahkan => 4,
        };
    }

    public function alasanPerbaikan(): ?string
    {
        return $this->surat->trackings
            ->first(fn (SuratTracking $tracking): bool => $tracking->status === StatusSurat::PerluPerbaikan)
            ?->catatan;
    }

    public function untukWarga(): bool
    {
        $pendudukId = $this->aktor()->penduduk_id;

        return $pendudukId !== null
            && in_array($pendudukId, [
                $this->surat->pemohon_id,
                $this->surat->untuk_penduduk_id,
            ], true);
    }

    public function ditugaskanKeAktor(SuratTracking $tracking): bool
    {
        $pegawai = $this->pegawaiAktif
            ->first(fn (Pegawai $pegawai): bool => $pegawai->penduduk_id === $this->aktor()->penduduk_id);

        return $pegawai !== null && $tracking->ke_pegawai_id === $pegawai->getKey();
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return $this->view([
            'surat' => $this->surat,
            'pegawaiAktif' => $this->pegawaiAktif,
            'bolehMelihatNikPenuh' => $this->bolehMelihatNikPenuh(),
            'tahapAktif' => $this->statusTahapAktif($this->surat->status),
            'alasanPerbaikan' => $this->alasanPerbaikan(),
            'untukWarga' => $this->untukWarga(),
            'administrator' => $this->aktor()->hasRole(RoleKode::Administrator->label()),
            'bolehMelihatLampiran' => $this->bolehMelihatLampiran(),
        ]);
    }

    private function bolehMelihatLampiran(): bool
    {
        $aktor = $this->aktor();
        $surat = $this->surat;

        if ($surat->lampirans->isNotEmpty()) {
            return $surat->lampirans->every(
                fn (SuratLampiran $lampiran): bool => Gate::forUser($aktor)->allows('view', $lampiran),
            );
        }

        if (
            $this->untukWarga()
            || ! $aktor->hasAnyRole([
                RoleKode::RukunTetangga->label(),
                RoleKode::RukunWarga->label(),
                RoleKode::PihakDesa->label(),
            ])
        ) {
            return true;
        }

        return collect([
            'approve',
            'reject',
            'acceptAtVillage',
            'forwardAtVillage',
            'assignNumber',
            'complete',
            'handOver',
        ])->contains(
            fn (string $ability): bool => Gate::forUser($aktor)->allows($ability, $surat),
        );
    }

    private function bolehMelihatNikPenuh(): bool
    {
        $aktor = $this->aktor();

        return $aktor->hasRole(RoleKode::PihakDesa->label())
            && $aktor->can('surat.proses-desa')
            && ! $this->untukWarga()
            && $this->pegawaiAktif->contains(
                fn (Pegawai $pegawai): bool => $pegawai->penduduk_id === $aktor->penduduk_id,
            );
    }

    private function jalankanAksi(\Closure $aksi, ?string $pesanSukses): ?Surat
    {
        try {
            $surat = $aksi();
        } catch (TransisiSuratTidakValid) {
            $this->tutupModal();
            unset($this->surat);
            Flux::toast(
                variant: 'warning',
                text: 'Status surat telah berubah. Data terbaru sudah dimuat; periksa kembali sebelum bertindak.',
            );

            return null;
        } catch (AuthorizationException) {
            $this->tutupModal();
            unset($this->surat);
            Flux::toast(
                variant: 'warning',
                text: 'Anda tidak lagi berwenang melakukan tindakan ini. Data terbaru sudah dimuat.',
            );

            return null;
        }

        $this->tutupModal();
        unset($this->surat);

        if ($pesanSukses !== null) {
            Flux::toast(variant: 'success', text: $pesanSukses);
        }

        return $surat;
    }

    private function arahkanKeAntreanSetelahTindakan(Surat $surat, string $hasil): void
    {
        $tahapTujuan = match ($surat->status->tahap()) {
            'penduduk' => 'warga untuk perbaikan',
            'rt' => 'antrean RT',
            'rw' => 'antrean RW',
            'desa' => 'antrean Desa',
            'selesai' => 'tahap selesai',
        };

        Flux::toast(
            variant: 'success',
            text: "Surat {$surat->no_resi} {$hasil}. Tahap tujuan: {$tahapTujuan}.",
        );
        $this->redirectRoute('surat.antrean');
    }

    private function periksaOtorisasiModal(\Closure $otorisasi): bool
    {
        try {
            $otorisasi();
        } catch (AuthorizationException) {
            unset($this->surat);
            Flux::toast(
                variant: 'warning',
                text: 'Anda tidak lagi berwenang melakukan tindakan ini. Data terbaru sudah dimuat.',
            );

            return false;
        }

        return true;
    }

    private function tutupModal(): void
    {
        $this->showApprovalModal = false;
        $this->showRejectModal = false;
        $this->showForwardModal = false;
        $this->showCompleteModal = false;
        $this->showCancelModal = false;
        $this->form->resetFields();
        $this->resetErrorBag();
    }

    private function aktor(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
};
?>

<div>
    <section class="mx-auto w-full max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8" aria-labelledby="page-title">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="space-y-2">
                <flux:breadcrumbs>
                    <flux:breadcrumbs.item :href="route('dashboard')">Beranda</flux:breadcrumbs.item>
                    @if ($untukWarga)
                        <flux:breadcrumbs.item :href="route('surat.pelacakan')">Pelacakan Surat</flux:breadcrumbs.item>
                    @elseif ($administrator)
                        <flux:breadcrumbs.item :href="route('surat.arsip')">Arsip Surat</flux:breadcrumbs.item>
                    @else
                        <flux:breadcrumbs.item :href="route('surat.antrean')">Antrean Surat</flux:breadcrumbs.item>
                    @endif
                    <flux:breadcrumbs.item>Detail</flux:breadcrumbs.item>
                </flux:breadcrumbs>
                <flux:heading id="page-title" level="1">{{ $surat->jenis->label() }}</flux:heading>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono text-sm">{{ $surat->no_resi }}</span>
                    <flux:badge size="sm" :color="$surat->status->warna()">{{ $surat->status->label() }}</flux:badge>
                    @if ($surat->status === App\Enums\StatusSurat::DiprosesDesa && $surat->trackings->firstWhere('ke_pegawai_id') && $this->ditugaskanKeAktor($surat->trackings->firstWhere('ke_pegawai_id')))
                        <flux:badge size="sm" color="emerald">Ditugaskan ke Anda</flux:badge>
                    @endif
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                @can('approve', $surat)
                    <flux:button type="button" variant="primary" icon="check" class="min-h-11" wire:click="mintaSetujui">Setujui</flux:button>
                @endcan
                @can('reject', $surat)
                    <flux:button type="button" variant="danger" icon="x-mark" class="min-h-11" wire:click="mintaTolak">Tolak</flux:button>
                @endcan
                @can('acceptAtVillage', $surat)
                    <flux:button type="button" variant="primary" icon="inbox-arrow-down" class="min-h-11" wire:click="terima">Terima</flux:button>
                @endcan
                @can('forwardAtVillage', $surat)
                    <flux:button type="button" variant="ghost" icon="arrow-right" class="min-h-11" wire:click="mintaTeruskan">Teruskan</flux:button>
                @endcan
                @can('assignNumber', $surat)
                    @if ($surat->no_surat === null)
                        <flux:button type="button" variant="ghost" icon="hashtag" class="min-h-11" wire:click="beriNomor" wire:loading.attr="disabled">Beri nomor</flux:button>
                    @endif
                @endcan
                @can('complete', $surat)
                    <flux:button type="button" variant="primary" icon="check-badge" class="min-h-11" wire:click="mintaSelesaikan">Selesaikan</flux:button>
                @endcan
                @can('handOver', $surat)
                    <flux:button type="button" variant="primary" icon="hand-raised" class="min-h-11" wire:click="serahkan">Serahkan</flux:button>
                @endcan
                @can('resubmit', $surat)
                    <flux:button
                        variant="primary"
                        icon="pencil-square"
                        class="min-h-11"
                        :href="route('surat.pengajuan', ['surat' => $surat->getKey()])"
                        wire:navigate
                    >Perbaiki</flux:button>
                @endcan
                @can('cancel', $surat)
                    <flux:button type="button" variant="ghost" icon="no-symbol" class="min-h-11" wire:click="mintaBatalkan">Batalkan</flux:button>
                @endcan
            </div>
        </header>

        @if ($alasanPerbaikan)
            <flux:callout variant="warning" icon="exclamation-triangle" heading="Alasan perlu perbaikan">
                {{ $alasanPerbaikan }}
            </flux:callout>
        @endif

        @if (in_array($surat->status, [App\Enums\StatusSurat::Selesai, App\Enums\StatusSurat::Diserahkan], true))
            @if ($untukWarga)
                <flux:callout variant="success" icon="check-circle" heading="Surat siap diambil di kantor desa">
                    Silakan datang ke kantor desa untuk mengambil surat cetak.
                </flux:callout>
            @else
                <flux:callout variant="success" icon="check-circle" heading="Surat telah selesai; menunggu penyerahan">
                    Proses penyerahan surat kepada warga belum dicatat.
                </flux:callout>
            @endif
        @endif

        <ol class="grid grid-cols-5 gap-2" aria-label="Tahapan surat">
            @foreach (['Penduduk', 'RT', 'RW', 'Desa', 'Selesai'] as $index => $label)
                <li
                    wire:key="tahap-surat-{{ $index }}"
                    class="flex min-h-14 items-center justify-center gap-2 rounded-lg border px-2 py-2 text-center text-xs sm:text-sm {{ $index < $tahapAktif ? 'border-emerald-300 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-200' : ($index === $tahapAktif ? 'border-emerald-600 bg-emerald-600 font-semibold text-white dark:border-emerald-400 dark:bg-emerald-700' : 'border-zinc-200 text-zinc-500 dark:border-zinc-700 dark:text-zinc-400') }}"
                >
                    @if ($index < $tahapAktif)
                        <flux:icon icon="check" class="hidden size-4 sm:block" />
                    @endif
                    <span>{{ $label }}</span>
                </li>
            @endforeach
        </ol>

        <div class="grid gap-6 lg:grid-cols-2">
            <flux:card class="space-y-4">
                <flux:heading level="2">Ringkasan surat</flux:heading>
                <dl class="grid gap-x-4 gap-y-3 sm:grid-cols-2">
                    <div><dt class="text-sm text-zinc-500">Nomor resi</dt><dd class="font-mono">{{ $surat->no_resi }}</dd></div>
                    <div><dt class="text-sm text-zinc-500">Nomor registrasi</dt><dd class="font-mono">{{ $surat->reg_no ?? '—' }}</dd></div>
                    <div><dt class="text-sm text-zinc-500">Nomor surat</dt><dd class="font-mono">{{ $surat->no_surat ?? '—' }}</dd></div>
                    <div><dt class="text-sm text-zinc-500">Tanggal diajukan</dt><dd>{{ $surat->diajukan_at?->translatedFormat('d F Y H:i') ?? '—' }}</dd></div>
                    <div><dt class="text-sm text-zinc-500">RT / RW</dt><dd>RT {{ $surat->rt?->nomor ?? '—' }} / RW {{ $surat->rw?->nomor ?? '—' }}</dd></div>
                    <div><dt class="text-sm text-zinc-500">Tanggal surat</dt><dd>{{ $surat->tanggal_surat?->translatedFormat('d F Y') ?? '—' }}</dd></div>
                </dl>
            </flux:card>

            <flux:card class="space-y-4">
                <flux:heading level="2">Pemohon dan tujuan</flux:heading>
                <dl class="grid gap-x-4 gap-y-3 sm:grid-cols-2">
                    <div><dt class="text-sm text-zinc-500">Nama pemohon</dt><dd>{{ $surat->pemohon_nama }}</dd></div>
                    <div><dt class="text-sm text-zinc-500">NIK pemohon</dt><dd class="font-mono">{{ $this->nikUntukTampilan($surat->pemohon_nik) }}</dd></div>
                    <div><dt class="text-sm text-zinc-500">Untuk</dt><dd>{{ $surat->untuk_nama ?: $surat->pemohon_nama }}</dd></div>
                    <div><dt class="text-sm text-zinc-500">NIK tujuan</dt><dd class="font-mono">{{ $this->nikUntukTampilan($surat->untuk_nik) }}</dd></div>
                </dl>
            </flux:card>
        </div>

        @if ($surat->keterangan || $surat->domisili)
            <flux:card class="space-y-4">
                <flux:heading level="2">Rincian pengajuan</flux:heading>
                @if ($surat->keterangan)
                    <dl class="grid gap-3 sm:grid-cols-2">
                        <div><dt class="text-sm text-zinc-500">Jenis keterangan</dt><dd>{{ $surat->keterangan->jenisKeterangan?->nama ?? '—' }}</dd></div>
                        <div class="sm:col-span-2"><dt class="text-sm text-zinc-500">Keperluan</dt><dd class="whitespace-pre-line">{{ $surat->keterangan->keperluan }}</dd></div>
                    </dl>
                @endif
                @if ($surat->domisili)
                    <dl class="grid gap-3 sm:grid-cols-2">
                        <div class="sm:col-span-2"><dt class="text-sm text-zinc-500">Alamat domisili</dt><dd class="whitespace-pre-line">{{ $surat->domisili->alamat }}</dd></div>
                        <div class="sm:col-span-2"><dt class="text-sm text-zinc-500">Alamat asal</dt><dd class="whitespace-pre-line">{{ $surat->domisili->alamat_asal ?: '—' }}</dd></div>
                        <div><dt class="text-sm text-zinc-500">Tinggal sejak</dt><dd>{{ $surat->domisili->tinggal_sejak?->translatedFormat('d F Y') ?? '—' }}</dd></div>
                    </dl>
                @endif
            </flux:card>
        @endif

        @if ($surat->pihaks->isNotEmpty())
            <flux:card class="space-y-4">
                <flux:heading level="2">Pihak terkait</flux:heading>
                <x-table-card :card="false">
                    <flux:table>
                        <flux:table.columns>
                            <flux:table.column>Peran</flux:table.column>
                            <flux:table.column>Nama</flux:table.column>
                            <flux:table.column>NIK</flux:table.column>
                            <flux:table.column>Jenis kelamin</flux:table.column>
                            <flux:table.column>Tanggal lahir</flux:table.column>
                            <flux:table.column>Alamat</flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            @foreach ($surat->pihaks as $pihak)
                                <flux:table.row :key="$pihak->id">
                                    <flux:table.cell>{{ $pihak->peran->label() }}</flux:table.cell>
                                    <flux:table.cell>
                                        <span class="block font-medium">{{ $pihak->nama }}</span>
                                        @if ($pihak->no_kk)
                                            <span class="block text-xs text-zinc-500">No. KK: {{ $bolehMelihatNikPenuh ? $pihak->no_kk : $this->maskNik($pihak->no_kk) }}</span>
                                        @endif
                                    </flux:table.cell>
                                    <flux:table.cell class="font-mono">{{ $this->nikUntukTampilan($pihak->nik) }}</flux:table.cell>
                                    <flux:table.cell>{{ $pihak->jenis_kelamin->label() }}</flux:table.cell>
                                    <flux:table.cell>{{ $pihak->tanggal_lahir?->translatedFormat('d F Y') ?? '—' }}</flux:table.cell>
                                    <flux:table.cell>{{ $pihak->alamat ?: '—' }}</flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                </x-table-card>
            </flux:card>
        @endif

        <flux:card class="space-y-4">
            <flux:heading level="2">Lampiran</flux:heading>
            @if (! $bolehMelihatLampiran)
                <flux:text>Lampiran hanya dapat dilihat pada tahap pemeriksaan Anda.</flux:text>
            @elseif ($surat->lampirans->isEmpty())
                <flux:text>Belum ada lampiran.</flux:text>
            @else
                <ul class="grid gap-3 sm:grid-cols-2">
                    @foreach ($surat->lampirans as $lampiran)
                        <li wire:key="lampiran-surat-{{ $lampiran->id }}" class="flex items-center justify-between gap-3 rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                            <div class="min-w-0">
                                <p class="font-medium">{{ $lampiran->jenis->label() }}</p>
                                <p class="truncate text-sm text-zinc-500">{{ $lampiran->nama_asli }}</p>
                            </div>
                            @can('view', $lampiran)
                                <flux:button
                                    size="sm"
                                    variant="ghost"
                                    icon="eye"
                                    :href="route('surat.lampiran.tampil', $lampiran)"
                                    target="_blank"
                                    rel="noopener"
                                >Lihat</flux:button>
                            @endcan
                        </li>
                    @endforeach
                </ul>
            @endif
        </flux:card>

        <flux:card class="space-y-4">
            <flux:heading level="2">Riwayat pelacakan</flux:heading>
            @if ($surat->trackings->isEmpty())
                <flux:text>Belum ada catatan pelacakan.</flux:text>
            @else
                <ol class="relative space-y-5 border-s border-zinc-200 ps-5 dark:border-zinc-700">
                    @foreach ($surat->trackings as $tracking)
                        <li wire:key="tracking-surat-{{ $tracking->id }}" class="relative space-y-1">
                            <span class="absolute -start-[1.62rem] top-1 flex size-3 items-center justify-center rounded-full bg-emerald-600 ring-4 ring-white dark:bg-emerald-400 dark:ring-zinc-900"></span>
                            <div class="flex flex-wrap items-center gap-2">
                                <flux:badge size="sm" :color="$tracking->status->warna()">{{ $tracking->status->label() }}</flux:badge>
                                <time class="text-sm text-zinc-500">{{ $tracking->waktu?->translatedFormat('d F Y H:i') }}</time>
                            </div>
                            <p class="font-medium">{{ $tracking->keterangan }}</p>
                            <p class="text-sm text-zinc-600 dark:text-zinc-300">
                                {{ $untukWarga ? $tracking->aktor_jabatan : trim(($tracking->aktor_nama ? $tracking->aktor_nama.' · ' : '').$tracking->aktor_jabatan) }}
                            </p>
                            @if ($tracking->catatan)
                                <p class="rounded-lg bg-zinc-50 p-3 text-sm dark:bg-zinc-800">{{ $tracking->catatan }}</p>
                            @endif
                            @if ($tracking->ke_nama)
                                <p class="text-sm text-zinc-500">
                                    Diteruskan kepada {{ $untukWarga ? 'pegawai Desa' : $tracking->ke_nama }}
                                </p>
                                @if (! $untukWarga && $this->ditugaskanKeAktor($tracking))
                                    <flux:badge size="sm" color="emerald">Ditugaskan ke Anda</flux:badge>
                                @endif
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif
        </flux:card>
    </section>

    @can('approve', $surat)
        <flux:modal wire:model.self="showApprovalModal" class="max-w-lg">
            <div class="space-y-5">
                <div class="space-y-1">
                    <flux:heading level="2">Setujui surat?</flux:heading>
                    <flux:text>Surat akan diteruskan ke tahap berikutnya.</flux:text>
                </div>
                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <flux:button type="button" variant="ghost" class="min-h-11" wire:click="$set('showApprovalModal', false)">Kembali</flux:button>
                    <flux:button type="button" variant="primary" class="min-h-11" wire:click="setujui" wire:loading.attr="disabled">Ya, setujui</flux:button>
                </div>
            </div>
        </flux:modal>
    @endcan

    @can('reject', $surat)
        <flux:modal wire:model.self="showRejectModal" class="max-w-lg">
            <form wire:submit="tolak" class="space-y-5">
                <div class="space-y-1">
                    <flux:heading level="2">Tolak surat?</flux:heading>
                    <flux:text>Alasan wajib diisi dan akan ditampilkan kepada pemohon.</flux:text>
                </div>
                <flux:textarea wire:model="form.alasan" label="Alasan penolakan" rows="3" required />
                @error('form.alasan')<flux:error name="form.alasan" />@enderror
                @error('alasan')<flux:error name="alasan" />@enderror
                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <flux:button type="button" variant="ghost" class="min-h-11" wire:click="$set('showRejectModal', false)">Kembali</flux:button>
                    <flux:button type="submit" variant="danger" class="min-h-11" wire:loading.attr="disabled">Tolak surat</flux:button>
                </div>
            </form>
        </flux:modal>
    @endcan

    @can('forwardAtVillage', $surat)
        <flux:modal wire:model.self="showForwardModal" class="max-w-lg">
            <form wire:submit="teruskan" class="space-y-5">
                <div class="space-y-1">
                    <flux:heading level="2">Teruskan surat</flux:heading>
                    <flux:text>Surat tetap dapat diakses semua petugas Desa yang berwenang.</flux:text>
                </div>
                <flux:field>
                    <flux:label>Pegawai tujuan</flux:label>
                    <flux:select wire:model="form.pegawaiTujuanId" required>
                        <option value="">Pilih pegawai</option>
                        @foreach ($pegawaiAktif->filter(fn ($pegawai) => $pegawai->jabatan->menerima_surat) as $pegawai)
                            <option value="{{ $pegawai->id }}">{{ $pegawai->penduduk->nama }} — {{ $pegawai->jabatan->nama }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="form.pegawaiTujuanId" />
                </flux:field>
                @error('pegawai_tujuan')<flux:error name="pegawai_tujuan" />@enderror
                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <flux:button type="button" variant="ghost" class="min-h-11" wire:click="$set('showForwardModal', false)">Kembali</flux:button>
                    <flux:button type="submit" variant="primary" class="min-h-11" wire:loading.attr="disabled">Teruskan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endcan

    @can('complete', $surat)
        <flux:modal wire:model.self="showCompleteModal" class="max-w-lg">
            <form wire:submit="selesaikan" class="space-y-5">
                <div class="space-y-1">
                    <flux:heading level="2">Selesaikan surat?</flux:heading>
                    <flux:text>Surat harus sudah memiliki nomor sebelum diselesaikan.</flux:text>
                </div>
                <flux:field>
                    <flux:label>Penandatangan</flux:label>
                    <flux:select wire:model="form.penandatanganId">
                        <option value="">Gunakan Kepala Desa aktif</option>
                        @foreach ($pegawaiAktif as $pegawai)
                            <option value="{{ $pegawai->id }}">{{ $pegawai->penduduk->nama }} — {{ $pegawai->jabatan->nama }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="form.penandatanganId" />
                </flux:field>
                @error('no_surat')<flux:error name="no_surat" />@enderror
                @error('penandatangan')<flux:error name="penandatangan" />@enderror
                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <flux:button type="button" variant="ghost" class="min-h-11" wire:click="$set('showCompleteModal', false)">Kembali</flux:button>
                    <flux:button type="submit" variant="primary" class="min-h-11" wire:loading.attr="disabled">Selesaikan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endcan

    @can('cancel', $surat)
        <flux:modal wire:model.self="showCancelModal" class="max-w-lg">
            <form wire:submit="batalkan" class="space-y-5">
                <div class="space-y-1">
                    <flux:heading level="2">Batalkan surat?</flux:heading>
                    <flux:text>Isi alasan pembatalan. Tindakan ini tidak dapat dibatalkan.</flux:text>
                </div>
                <flux:textarea wire:model="form.alasan" label="Alasan pembatalan" rows="3" required />
                @error('form.alasan')<flux:error name="form.alasan" />@enderror
                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <flux:button type="button" variant="ghost" class="min-h-11" wire:click="$set('showCancelModal', false)">Kembali</flux:button>
                    <flux:button type="submit" variant="danger" class="min-h-11" wire:loading.attr="disabled">Ya, batalkan surat</flux:button>
                </div>
            </form>
        </flux:modal>
    @endcan
</div>
