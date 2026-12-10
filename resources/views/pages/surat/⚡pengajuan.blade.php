<?php

declare(strict_types=1);

use App\Actions\Surat\AjukanSurat;
use App\Actions\Surat\AjukanUlangSurat;
use App\Actions\Surat\BatalkanSurat;
use App\Actions\Surat\HapusDraftSurat;
use App\Actions\Surat\HapusLampiranSurat;
use App\Actions\Surat\SimpanDraftSurat;
use App\Actions\Surat\UnggahLampiranSurat;
use App\Enums\JenisSurat;
use App\Enums\StatusSurat;
use App\Livewire\Forms\Surat\PengajuanSuratForm;
use App\Models\Penduduk;
use App\Models\Surat\JenisSuratKeterangan;
use App\Models\Surat\Surat;
use App\Models\Surat\SuratLampiran;
use App\Models\User;
use App\Queries\Surat\DaftarSuratPendudukQuery;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

new #[Title('Pengajuan Surat')] class extends Component
{
    use WithFileUploads;
    use WithPagination;

    public PengajuanSuratForm $form;

    #[Url(as: 'surat')]
    public ?int $suratId = null;

    public ?string $jenisDipilih = null;

    public int $langkah = 1;

    /** @var array<string, TemporaryUploadedFile|null> */
    public array $unggahan = [];

    public bool $pengajuanBerhasil = false;

    public bool $showCancelModal = false;

    public bool $showDeleteDraftModal = false;

    public bool $showDeleteAttachmentModal = false;

    public ?int $suratAkanDibatalkanId = null;

    public ?int $draftAkanDihapusId = null;

    public ?int $lampiranAkanDihapusId = null;

    public string $alasanBatal = '';

    private DaftarSuratPendudukQuery $daftarSurat;

    public function boot(DaftarSuratPendudukQuery $daftarSurat): void
    {
        $this->daftarSurat = $daftarSurat;
    }

    public function mount(): void
    {
        $this->actor();

        if ($this->suratId !== null) {
            $surat = Surat::query()->findOrFail($this->suratId);

            if ($surat->status === StatusSurat::MenungguRt && $surat->diajukan_at !== null) {
                abort_unless($surat->pemohon_id === $this->pemohon()->getKey(), 403);
                $this->jenisDipilih = $surat->jenis->value;
                $this->pengajuanBerhasil = true;
            } else {
                $this->bukaDraft($surat->getKey());
            }
        }
    }

    #[Computed]
    public function daftarSuratSaya(): LengthAwarePaginator
    {
        return $this->daftarSurat->handle($this->pemohon());
    }

    #[Computed]
    public function anggotaKeluarga(): Collection
    {
        $pemohon = $this->pemohon();

        if ($pemohon->no_kk === null) {
            return new Collection;
        }

        return Penduduk::query()
            ->where('status', 'aktif')
            ->where('no_kk', $pemohon->no_kk)
            ->whereKeyNot($pemohon->getKey())
            ->orderBy('hub_dgn_kk_urutan')
            ->orderBy('nama')
            ->get(['id', 'nama', 'nik', 'hub_dgn_kk']);
    }

    #[Computed]
    public function jenisKeterangan(): Collection
    {
        return JenisSuratKeterangan::query()
            ->where('is_aktif', true)
            ->orderBy('nama')
            ->get(['id', 'nama']);
    }

    #[Computed]
    public function suratAktif(): ?Surat
    {
        if ($this->suratId === null) {
            return null;
        }

        return Surat::query()
            ->with([
                'pihaks',
                'lampirans',
                'keterangan.jenisKeterangan',
                'domisili',
            ])
            ->find($this->suratId);
    }

    #[Computed]
    public function alasanPerbaikan(): ?string
    {
        return $this->suratAktif?->trackings()
            ->where('status', StatusSurat::PerluPerbaikan->value)
            ->latest('waktu')
            ->value('catatan');
    }

    public function pilihJenis(string $jenis, SimpanDraftSurat $simpanDraft): void
    {
        abort_if($this->suratId !== null, 403);

        $jenisSurat = JenisSurat::tryFrom($jenis);
        abort_unless($jenisSurat !== null, 404);

        $konfigurasi = config("surat.jenis.{$jenis}");
        abort_unless(is_array($konfigurasi) && ($konfigurasi['aktif'] ?? false), 404);

        $this->jenisDipilih = $jenis;
        $this->form->reset();
        $this->form->detail = array_fill_keys(array_keys($konfigurasi['bidang']), null);
        $this->form->untukPendudukId = null;
        $surat = $this->simpanDraft($simpanDraft);
        $this->suratId = $surat->getKey();
        $this->resetPage();
        unset($this->suratAktif, $this->daftarSuratSaya);
    }

    public function bukaDraft(int $suratId): void
    {
        $surat = Surat::query()->findOrFail($suratId);
        $this->pastikanPemilikDapatMengubah($surat);

        $this->suratId = $surat->getKey();
        $this->jenisDipilih = $surat->jenis->value;
        $this->langkah = 1;
        $this->pengajuanBerhasil = false;
        $this->form->untukPendudukId = $surat->untuk_penduduk_id;
        $this->form->detail = match ($surat->jenis) {
            JenisSurat::Keterangan => [
                'jenis_keterangan_id' => $surat->keterangan?->jenis_keterangan_id,
                'keperluan' => $surat->keterangan?->keperluan,
            ],
            JenisSurat::Domisili => [
                'alamat' => $surat->domisili?->alamat,
                'alamat_asal' => $surat->domisili?->alamat_asal,
                'tinggal_sejak' => $surat->domisili?->tinggal_sejak?->toDateString(),
            ],
            default => [],
        };

        unset($this->suratAktif, $this->alasanPerbaikan);
    }

    public function lanjutKeLampiran(SimpanDraftSurat $simpanDraft): void
    {
        abort_unless($this->jenisDipilih !== null, 403);

        $this->simpanDraft($simpanDraft);
        $this->langkah = 2;
        unset($this->suratAktif, $this->daftarSuratSaya);
    }

    public function lanjutKeTinjau(SimpanDraftSurat $simpanDraft): void
    {
        abort_unless($this->jenisDipilih !== null, 403);

        $this->simpanDraft($simpanDraft);
        $this->langkah = 3;
        unset($this->suratAktif, $this->daftarSuratSaya);
    }

    public function kembaliKeData(): void
    {
        $this->langkah = 1;
    }

    public function kembaliKeLampiran(): void
    {
        $this->langkah = 2;
    }

    public function unggahLampiran(string $jenis, UnggahLampiranSurat $unggahLampiran): void
    {
        $surat = $this->suratUntukDiubah();
        $file = $this->unggahan[$jenis] ?? null;

        abort_unless($file instanceof TemporaryUploadedFile, 422);

        $unggahLampiran->handle($this->actor(), $surat, $jenis, $file);
        unset($this->unggahan[$jenis]);
        unset($this->suratAktif, $this->daftarSuratSaya);
        Flux::toast(variant: 'success', text: 'Lampiran berhasil diunggah.');
    }

    public function mintaHapusLampiran(int $lampiranId): void
    {
        $surat = $this->suratUntukDiubah();
        $surat->lampirans()->whereKey($lampiranId)->firstOrFail();
        $this->lampiranAkanDihapusId = $lampiranId;
        $this->showDeleteAttachmentModal = true;
    }

    public function hapusLampiran(HapusLampiranSurat $hapusLampiran): void
    {
        $surat = $this->suratUntukDiubah();
        $lampiran = $surat->lampirans()->whereKey($this->lampiranAkanDihapusId)->firstOrFail();

        $hapusLampiran->handle($this->actor(), $lampiran);
        $this->showDeleteAttachmentModal = false;
        $this->lampiranAkanDihapusId = null;
        unset($this->suratAktif, $this->daftarSuratSaya);
        Flux::toast(variant: 'success', text: 'Lampiran berhasil dihapus.');
    }

    public function kirim(
        SimpanDraftSurat $simpanDraft,
        AjukanSurat $ajukanSurat,
        AjukanUlangSurat $ajukanUlangSurat,
    ): void {
        $surat = $this->simpanDraft($simpanDraft);

        $surat = $surat->status === StatusSurat::PerluPerbaikan
            ? $ajukanUlangSurat->handle($this->actor(), $surat)
            : $ajukanSurat->handle($this->actor(), $surat);

        $this->pengajuanBerhasil = true;
        $this->langkah = 3;
        unset($this->suratAktif, $this->daftarSuratSaya);
        Flux::toast(variant: 'success', text: 'Surat berhasil diajukan.');
    }

    public function mintaBatalkan(int $suratId): void
    {
        $surat = Surat::query()->findOrFail($suratId);
        $this->authorize('cancel', $surat);
        $this->suratAkanDibatalkanId = $surat->getKey();
        $this->alasanBatal = '';
        $this->showCancelModal = true;
    }

    public function batalkan(BatalkanSurat $batalkanSurat): void
    {
        $surat = Surat::query()->findOrFail($this->suratAkanDibatalkanId);
        $this->authorize('cancel', $surat);

        $batalkanSurat->handle($this->actor(), $surat, $this->alasanBatal);
        $this->showCancelModal = false;
        $this->suratAkanDibatalkanId = null;
        $this->alasanBatal = '';

        if ($this->suratId === $surat->getKey()) {
            $this->resetPengajuan();
        }

        unset($this->daftarSuratSaya, $this->suratAktif);
        Flux::toast(variant: 'success', text: 'Surat berhasil dibatalkan.');
    }

    public function mintaHapusDraft(int $suratId): void
    {
        $surat = Surat::query()->findOrFail($suratId);
        $this->pastikanPemilikDapatMenghapus($surat);
        $this->draftAkanDihapusId = $surat->getKey();
        $this->showDeleteDraftModal = true;
    }

    public function hapusDraft(HapusDraftSurat $hapusDraft): void
    {
        $surat = Surat::query()->findOrFail($this->draftAkanDihapusId);
        $hapusDraft->handle($this->actor(), $surat);

        if ($this->suratId === $surat->getKey()) {
            $this->resetPengajuan();
        }

        $this->showDeleteDraftModal = false;
        $this->draftAkanDihapusId = null;
        unset($this->daftarSuratSaya, $this->suratAktif);
        Flux::toast(variant: 'success', text: 'Draf berhasil dihapus.');
    }

    public function resetPengajuan(): void
    {
        $this->suratId = null;
        $this->jenisDipilih = null;
        $this->langkah = 1;
        $this->pengajuanBerhasil = false;
        $this->unggahan = [];
        $this->form->reset();
        unset($this->suratAktif, $this->alasanPerbaikan);
    }

    public function maskNik(string $nik): string
    {
        return strlen($nik) === 16
            ? substr($nik, 0, 4).'••••••••'.substr($nik, -4)
            : '••••';
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return $this->view([
            'jenisSurat' => config('surat.jenis', []),
            'daftarSuratSaya' => $this->daftarSuratSaya,
            'anggotaKeluarga' => $this->anggotaKeluarga,
            'jenisKeterangan' => $this->jenisKeterangan,
            'suratAktif' => $this->suratAktif,
            'alasanPerbaikan' => $this->alasanPerbaikan,
        ]);
    }

    private function simpanDraft(SimpanDraftSurat $action): Surat
    {
        $jenis = JenisSurat::tryFrom((string) $this->jenisDipilih);
        abort_unless($jenis !== null, 403);

        $this->form->validate($this->form->rules($jenis));

        return $action->handle(
            $this->actor(),
            $jenis,
            [
                'untukPendudukId' => $this->form->untukPendudukId,
                'detail' => $this->form->detail,
            ],
            $this->suratId === null ? null : $this->suratUntukDiubah(),
        );
    }

    private function suratUntukDiubah(): Surat
    {
        abort_unless($this->suratId !== null, 403);

        $surat = Surat::query()->findOrFail($this->suratId);
        $this->pastikanPemilikDapatMengubah($surat);

        return $surat;
    }

    private function pastikanPemilikDapatMengubah(Surat $surat): void
    {
        abort_unless(
            $this->actor()->can('surat.ajukan')
                && $this->actor()->penduduk_id === $surat->pemohon_id
                && in_array($surat->status, [StatusSurat::Draft, StatusSurat::PerluPerbaikan], true),
            403,
        );
    }

    private function pastikanPemilikDapatMenghapus(Surat $surat): void
    {
        abort_unless(
            $this->actor()->can('surat.ajukan')
                && $this->actor()->penduduk_id === $surat->pemohon_id
                && $surat->status === StatusSurat::Draft
                && $surat->diajukan_at === null,
            403,
        );
    }

    private function pemohon(): Penduduk
    {
        $aktor = $this->actor();
        abort_unless($aktor->penduduk_id !== null, 403);

        $pemohon = Penduduk::query()
            ->whereKey($aktor->penduduk_id)
            ->where('status', 'aktif')
            ->first();

        abort_unless($pemohon instanceof Penduduk, 403);

        return $pemohon;
    }

    private function actor(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active && $user->can('surat.ajukan'), 403);

        return $user;
    }
};
?>

<div>
    <div wire:loading role="status" class="sr-only">Menyimpan pengajuan surat...</div>
    <section class="mx-auto w-full max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8" aria-labelledby="page-title">
        <header class="space-y-2">
            <flux:breadcrumbs>
                <flux:breadcrumbs.item :href="route('dashboard')">Beranda</flux:breadcrumbs.item>
                <flux:breadcrumbs.item>Pengajuan surat</flux:breadcrumbs.item>
            </flux:breadcrumbs>
            <flux:heading id="page-title" level="1">Pengajuan Surat</flux:heading>
            <flux:text>Pilih jenis surat, lengkapi data, lalu kirim untuk diproses.</flux:text>
        </header>

        @if ($pengajuanBerhasil && $suratAktif)
            <flux:card class="mx-auto max-w-2xl space-y-5 p-6 text-center sm:p-8">
                <div class="mx-auto flex size-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                    <flux:icon icon="check" class="size-7" />
                </div>
                <div class="space-y-2">
                    <flux:heading level="2">Pengajuan berhasil dikirim</flux:heading>
                    <flux:text>Status surat: Menunggu RT.</flux:text>
                </div>
                <div class="space-y-2 rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800">
                    <flux:text class="text-sm">Nomor resi</flux:text>
                    <p class="font-mono text-lg font-semibold tracking-wide">{{ $suratAktif->no_resi }}</p>
                    <flux:button
                        type="button"
                        size="sm"
                        variant="ghost"
                        icon="clipboard"
                        x-on:click="navigator.clipboard.writeText(@js($suratAktif->no_resi))"
                    >Salin nomor resi</flux:button>
                </div>
                <div class="flex flex-col justify-center gap-3 sm:flex-row">
                    <flux:button :href="route('surat.pelacakan')" variant="primary" icon="magnifying-glass">Pelacakan Surat</flux:button>
                    <flux:button type="button" variant="ghost" wire:click="resetPengajuan">Ajukan surat lain</flux:button>
                </div>
            </flux:card>
        @elseif ($jenisDipilih === null)
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($jenisSurat as $kode => $jenis)
                    <flux:card wire:key="jenis-surat-{{ $kode }}" class="flex h-full flex-col gap-4">
                        <div class="flex items-start gap-3">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                                <flux:icon :icon="$jenis['ikon']" class="size-6" />
                            </span>
                            <div class="min-w-0 flex-1 space-y-1">
                                <flux:heading level="2">{{ $jenis['label'] }}</flux:heading>
                                <flux:text>{{ $jenis['deskripsi'] }}</flux:text>
                            </div>
                        </div>
                        @if ($jenis['aktif'])
                            <flux:button
                                type="button"
                                variant="primary"
                                class="mt-auto min-h-11 w-full"
                                icon="arrow-right"
                                wire:click="pilihJenis('{{ $kode }}')"
                                wire:loading.attr="disabled"
                            >Ajukan surat</flux:button>
                        @else
                            <flux:button type="button" class="mt-auto min-h-11 w-full" disabled>
                                Segera hadir
                            </flux:button>
                        @endif
                    </flux:card>
                @endforeach
            </div>
        @else
            @php($konfigurasiSurat = $jenisSurat[$jenisDipilih])

            @if ($alasanPerbaikan)
                <flux:callout variant="warning" icon="exclamation-triangle" heading="Surat perlu diperbaiki">
                    {{ $alasanPerbaikan }}
                </flux:callout>
            @endif

            <flux:card class="space-y-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="space-y-1">
                        <flux:heading level="2">{{ $konfigurasiSurat['label'] }}</flux:heading>
                        <flux:text>Draft tersimpan otomatis saat berpindah langkah.</flux:text>
                    </div>
                    <flux:button type="button" variant="ghost" icon="x-mark" wire:click="resetPengajuan">Tutup pengajuan</flux:button>
                </div>

                <ol class="grid grid-cols-3 gap-2" aria-label="Langkah pengajuan surat">
                    @foreach (['Data', 'Lampiran', 'Tinjau & Kirim'] as $urutan => $namaLangkah)
                        <li wire:key="langkah-{{ $urutan }}" class="flex items-center gap-2 rounded-lg border px-3 py-2 text-sm {{ $langkah === $urutan + 1 ? 'border-emerald-600 bg-emerald-50 font-semibold text-emerald-800 dark:border-emerald-400 dark:bg-emerald-950 dark:text-emerald-200' : 'border-zinc-200 text-zinc-500 dark:border-zinc-700' }}">
                            <span class="flex size-6 shrink-0 items-center justify-center rounded-full border text-xs">{{ $urutan + 1 }}</span>
                            <span class="hidden sm:inline">{{ $namaLangkah }}</span>
                            <span class="sm:hidden">{{ $urutan + 1 }}/3</span>
                        </li>
                    @endforeach
                </ol>

                @if ($langkah === 1)
                    <div class="space-y-6">
                        <div class="space-y-3">
                            <flux:heading level="3">Data subjek</flux:heading>
                            <flux:text>Data diambil dari kependudukan dan tidak dapat diubah di formulir ini.</flux:text>
                            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                <flux:input label="Nama" :value="$suratAktif?->pihaks->first()?->nama" readonly />
                                <flux:input label="NIK" :value="$suratAktif?->pihaks->first()?->nik ? $this->maskNik($suratAktif->pihaks->first()->nik) : '—'" readonly />
                                <flux:input label="Tempat, tanggal lahir" :value="$suratAktif?->pihaks->first() ? $suratAktif->pihaks->first()->tempat_lahir.', '.$suratAktif->pihaks->first()->tanggal_lahir->translatedFormat('d F Y') : ''" readonly />
                                <flux:input label="Jenis kelamin" :value="$suratAktif?->pihaks->first()?->jenis_kelamin?->label()" readonly />
                                <flux:input label="Alamat" :value="$suratAktif?->pihaks->first()?->alamat" readonly />
                            </div>
                        </div>

                        <flux:field>
                            <flux:label>Surat untuk</flux:label>
                            <flux:select wire:model="form.untukPendudukId">
                                <flux:select.option value="">Diri sendiri</flux:select.option>
                                @foreach ($anggotaKeluarga as $anggota)
                                    <flux:select.option wire:key="anggota-{{ $anggota->id }}" value="{{ $anggota->id }}">
                                        {{ $anggota->nama }}{{ $anggota->hub_dgn_kk ? ' — '.$anggota->hub_dgn_kk : '' }}
                                    </flux:select.option>
                                @endforeach
                            </flux:select>
                            @error('form.untukPendudukId')<flux:error name="form.untukPendudukId" />@enderror
                        </flux:field>

                        @foreach ($konfigurasiSurat['bidang'] as $namaBidang => $bidang)
                            @if ($bidang['tipe'] === 'select' && ($bidang['sumber'] ?? null) === 'jenis_surat_keterangan')
                                <flux:field>
                                    <flux:label>{{ $bidang['label'] }}</flux:label>
                                    <flux:select wire:model="form.detail.{{ $namaBidang }}">
                                        <flux:select.option value="">Pilih {{ strtolower($bidang['label']) }}</flux:select.option>
                                        @foreach ($jenisKeterangan as $jenisKeteranganPilihan)
                                            <flux:select.option wire:key="jenis-keterangan-{{ $jenisKeteranganPilihan->id }}" value="{{ $jenisKeteranganPilihan->id }}">
                                                {{ $jenisKeteranganPilihan->nama }}
                                            </flux:select.option>
                                        @endforeach
                                    </flux:select>
                                    @error('form.detail.'.$namaBidang)<flux:error :name="'form.detail.'.$namaBidang" />@enderror
                                </flux:field>
                            @elseif ($bidang['tipe'] === 'textarea')
                                <flux:textarea
                                    wire:model="form.detail.{{ $namaBidang }}"
                                    :label="$bidang['label']"
                                    rows="3"
                                    :required="$bidang['wajib']"
                                />
                                @error('form.detail.'.$namaBidang)<flux:error :name="'form.detail.'.$namaBidang" />@enderror
                            @elseif ($bidang['tipe'] === 'date')
                                <flux:input
                                    wire:model="form.detail.{{ $namaBidang }}"
                                    type="date"
                                    :label="$bidang['label']"
                                    :required="$bidang['wajib']"
                                />
                                @error('form.detail.'.$namaBidang)<flux:error :name="'form.detail.'.$namaBidang" />@enderror
                            @endif
                        @endforeach

                        <div class="flex justify-end">
                            <flux:button type="button" variant="primary" class="min-h-11 w-full sm:w-auto" wire:click="lanjutKeLampiran">
                                Simpan dan lanjut
                            </flux:button>
                        </div>
                    </div>
                @elseif ($langkah === 2)
                    <div class="space-y-5">
                        <div>
                            <flux:heading level="3">Unggah lampiran</flux:heading>
                            <flux:text>Gunakan JPG, PNG, atau PDF. Ukuran maksimal 2 MB per berkas.</flux:text>
                        </div>

                        @foreach ($konfigurasiSurat['lampiran'] as $jenisLampiran => $definisiLampiran)
                            @php($lampiranTersimpan = $suratAktif?->lampirans->first(fn (SuratLampiran $lampiran): bool => $lampiran->jenis->value === $jenisLampiran))
                            <div wire:key="lampiran-{{ $jenisLampiran }}" class="space-y-3 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <flux:heading level="4">{{ $definisiLampiran['label'] }}</flux:heading>
                                    <flux:badge size="sm" :color="$definisiLampiran['wajib'] ? 'amber' : 'zinc'">
                                        {{ $definisiLampiran['wajib'] ? 'Wajib' : 'Opsional' }}
                                    </flux:badge>
                                </div>

                                @if ($lampiranTersimpan)
                                    <div class="space-y-3">
                                        @if (str_starts_with($lampiranTersimpan->mime, 'image/'))
                                            <a href="{{ route('surat.lampiran.tampil', $lampiranTersimpan) }}" target="_blank" rel="noopener" class="inline-flex max-w-full">
                                                <img src="{{ route('surat.lampiran.tampil', $lampiranTersimpan) }}" alt="Pratinjau {{ strtolower($definisiLampiran['label']) }}" class="max-h-56 max-w-full rounded-lg border border-zinc-200 object-contain dark:border-zinc-700" />
                                            </a>
                                        @else
                                            <iframe
                                                src="{{ route('surat.lampiran.tampil', $lampiranTersimpan) }}"
                                                title="Pratinjau {{ strtolower($definisiLampiran['label']) }}"
                                                class="h-64 w-full rounded-lg border border-zinc-200 dark:border-zinc-700"
                                            ></iframe>
                                        @endif
                                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                            <flux:text class="break-all">{{ $lampiranTersimpan->nama_asli }} · {{ number_format($lampiranTersimpan->ukuran / 1024, 0) }} KB</flux:text>
                                            <div class="flex gap-2">
                                                <flux:button type="button" size="sm" variant="ghost" icon="arrow-down-tray" :href="route('surat.lampiran.tampil', $lampiranTersimpan)" target="_blank">Buka</flux:button>
                                                <flux:button type="button" size="sm" variant="danger" icon="trash" wire:click="mintaHapusLampiran({{ $lampiranTersimpan->id }})">Hapus</flux:button>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                <div class="grid gap-3 sm:grid-cols-[1fr_auto] sm:items-end">
                                    <flux:input
                                        type="file"
                                        wire:model="unggahan.{{ $jenisLampiran }}"
                                        accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                                        :label="$lampiranTersimpan ? 'Pilih berkas pengganti' : 'Pilih berkas'"
                                    />
                                    <flux:button
                                        type="button"
                                        variant="primary"
                                        class="min-h-11"
                                        icon="arrow-up-tray"
                                        wire:click="unggahLampiran('{{ $jenisLampiran }}')"
                                        wire:loading.attr="disabled"
                                        wire:target="unggahan.{{ $jenisLampiran }}, unggahLampiran"
                                    >Unggah</flux:button>
                                </div>
                                <div wire:loading wire:target="unggahan.{{ $jenisLampiran }}" class="text-sm text-zinc-500">Mengunggah berkas...</div>
                                @error('lampiran')<flux:error name="lampiran" />@enderror
                                @error('unggahan.'.$jenisLampiran)<flux:error name="unggahan.'.$jenisLampiran" />@enderror
                            </div>
                        @endforeach

                        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-between">
                            <flux:button type="button" variant="ghost" class="min-h-11" wire:click="kembaliKeData">Kembali</flux:button>
                            <flux:button type="button" variant="primary" class="min-h-11" wire:click="lanjutKeTinjau">Simpan dan lanjut</flux:button>
                        </div>
                    </div>
                @else
                    <div class="space-y-6">
                        <div>
                            <flux:heading level="3">Periksa pengajuan Anda</flux:heading>
                            <flux:text>Pastikan data dan dokumen sudah benar sebelum dikirim.</flux:text>
                        </div>

                        <div class="space-y-3 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                            <flux:heading level="4">Data pemohon dan subjek</flux:heading>
                            @if ($suratAktif?->pihaks->first())
                                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                                    <div><dt class="text-zinc-500">Nama</dt><dd class="font-medium">{{ $suratAktif->pihaks->first()->nama }}</dd></div>
                                    <div><dt class="text-zinc-500">NIK</dt><dd class="font-mono">{{ $this->maskNik($suratAktif->pihaks->first()->nik) }}</dd></div>
                                    <div><dt class="text-zinc-500">Surat untuk</dt><dd>{{ $suratAktif->untuk_nama ?? 'Diri sendiri' }}</dd></div>
                                </dl>
                            @endif
                        </div>

                        <div class="space-y-3 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                            <flux:heading level="4">Data {{ strtolower($konfigurasiSurat['label']) }}</flux:heading>
                            <dl class="grid gap-3 text-sm sm:grid-cols-2">
                                @foreach ($konfigurasiSurat['bidang'] as $namaBidang => $bidang)
                                    @php($nilaiDetail = data_get($suratAktif?->keterangan ?? $suratAktif?->domisili, $namaBidang))
                                    @if ($namaBidang === 'jenis_keterangan_id')
                                        @php($nilaiDetail = $suratAktif?->keterangan?->jenisKeterangan?->nama)
                                    @endif
                                    <div>
                                        <dt class="text-zinc-500">{{ $bidang['label'] }}</dt>
                                        <dd class="whitespace-pre-line font-medium">{{ $nilaiDetail ?: '—' }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </div>

                        <div class="space-y-3 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                            <flux:heading level="4">Lampiran</flux:heading>
                            <ul class="space-y-2">
                                @foreach ($konfigurasiSurat['lampiran'] as $jenisLampiran => $definisiLampiran)
                                    @php($lampiranTersimpan = $suratAktif?->lampirans->first(fn (SuratLampiran $lampiran): bool => $lampiran->jenis->value === $jenisLampiran))
                                    <li class="flex flex-wrap items-center justify-between gap-2 text-sm">
                                        <span>{{ $definisiLampiran['label'] }}{{ $definisiLampiran['wajib'] ? ' (wajib)' : ' (opsional)' }}</span>
                                        @if ($lampiranTersimpan)
                                            <span class="font-medium text-emerald-700 dark:text-emerald-300">{{ $lampiranTersimpan->nama_asli }}</span>
                                        @else
                                            <span class="text-zinc-500">Belum diunggah</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-between">
                            <flux:button type="button" variant="ghost" class="min-h-11" wire:click="kembaliKeLampiran">Kembali</flux:button>
                            <flux:button type="button" variant="primary" class="min-h-11" icon="paper-airplane" wire:click="kirim" wire:loading.attr="disabled">
                                Kirim pengajuan
                            </flux:button>
                        </div>
                    </div>
                @endif
            </flux:card>
        @endif

        <div class="space-y-3">
            <div>
                <flux:heading level="2">Draf dan surat saya</flux:heading>
                <flux:text>Surat yang pernah diajukan tetap dapat dilihat di daftar ini.</flux:text>
            </div>
            <x-table-card :paginator="$daftarSuratSaya">
                @if ($daftarSuratSaya->isEmpty())
                    <div class="flex min-h-48 flex-col items-center justify-center gap-3 px-6 py-10 text-center">
                        <flux:icon icon="document-text" class="size-10 text-zinc-400 dark:text-zinc-500" />
                        <flux:heading level="3">Belum ada surat</flux:heading>
                        <flux:text>Surat yang Anda buat akan tampil di sini.</flux:text>
                    </div>
                @else
                    <flux:table>
                        <flux:table.columns>
                            <flux:table.column class="min-w-48 px-4 py-3">Jenis surat</flux:table.column>
                            <flux:table.column class="min-w-40 px-4 py-3">Status</flux:table.column>
                            <flux:table.column class="min-w-36 px-4 py-3">Tanggal</flux:table.column>
                            <flux:table.column align="end" class="min-w-28 px-4 py-3">Tindakan</flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            @foreach ($daftarSuratSaya as $surat)
                                <flux:table.row :key="$surat->id">
                                    <flux:table.cell class="px-4 py-4">{{ $surat->jenis->label() }}</flux:table.cell>
                                    <flux:table.cell class="px-4 py-4">
                                        <flux:badge size="sm" :color="$surat->status->warna()">{{ $surat->status->label() }}</flux:badge>
                                    </flux:table.cell>
                                    <flux:table.cell class="px-4 py-4">{{ $surat->created_at?->translatedFormat('d F Y') ?: '—' }}</flux:table.cell>
                                    <flux:table.cell align="end" class="px-4 py-4">
                                        @if (in_array($surat->status, [StatusSurat::Draft, StatusSurat::PerluPerbaikan], true))
                                            @if ($surat->status === StatusSurat::Draft)
                                                <flux:dropdown position="bottom" align="end">
                                                    <flux:button size="sm" variant="ghost" icon="ellipsis-vertical" aria-label="Tindakan {{ $surat->jenis->label() }}" class="min-h-11 min-w-11" />
                                                    <flux:menu>
                                                        <flux:menu.item icon="pencil-square" wire:click="bukaDraft({{ $surat->id }})">Lanjutkan</flux:menu.item>
                                                        @can('cancel', $surat)
                                                            <flux:menu.item icon="no-symbol" wire:click="mintaBatalkan({{ $surat->id }})">Batalkan</flux:menu.item>
                                                        @endcan
                                                        <flux:menu.item variant="danger" icon="trash" wire:click="mintaHapusDraft({{ $surat->id }})">Hapus draf</flux:menu.item>
                                                    </flux:menu>
                                                </flux:dropdown>
                                            @else
                                                <div class="flex justify-end gap-2">
                                                    <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="bukaDraft({{ $surat->id }})">Lanjutkan</flux:button>
                                                    @can('cancel', $surat)
                                                        <flux:button size="sm" variant="ghost" icon="no-symbol" wire:click="mintaBatalkan({{ $surat->id }})">Batalkan</flux:button>
                                                    @endcan
                                                </div>
                                            @endif
                                        @elseif ($surat->status !== StatusSurat::Dibatalkan)
                                            @can('cancel', $surat)
                                                <flux:button size="sm" variant="ghost" icon="no-symbol" wire:click="mintaBatalkan({{ $surat->id }})">Batalkan</flux:button>
                                            @endcan
                                        @endif
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                @endif
            </x-table-card>
        </div>
    </section>

    <flux:modal wire:model.self="showCancelModal" class="max-w-lg">
        <form wire:submit="batalkan" class="space-y-5">
            <div class="space-y-1">
                <flux:heading level="2">Batalkan surat?</flux:heading>
                <flux:text>Surat yang dibatalkan tidak dapat diajukan kembali. Isi alasan pembatalan.</flux:text>
            </div>
            <flux:textarea wire:model="alasanBatal" label="Alasan pembatalan" rows="3" required />
            @error('alasan')<flux:error name="alasan" />@enderror
            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <flux:button type="button" variant="ghost" class="min-h-11" wire:click="$set('showCancelModal', false)">Kembali</flux:button>
                <flux:button type="submit" variant="danger" class="min-h-11" wire:loading.attr="disabled">Ya, batalkan surat</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal wire:model.self="showDeleteDraftModal" class="max-w-lg">
        <div class="space-y-5">
            <div class="space-y-1">
                <flux:heading level="2">Hapus draf?</flux:heading>
                <flux:text>Draf dan seluruh lampirannya akan dihapus. Tindakan ini tidak dapat dibatalkan.</flux:text>
            </div>
            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <flux:button type="button" variant="ghost" class="min-h-11" wire:click="$set('showDeleteDraftModal', false)">Kembali</flux:button>
                <flux:button type="button" variant="danger" class="min-h-11" wire:click="hapusDraft" wire:loading.attr="disabled">Hapus draf</flux:button>
            </div>
        </div>
    </flux:modal>

    <flux:modal wire:model.self="showDeleteAttachmentModal" class="max-w-lg">
        <div class="space-y-5">
            <div class="space-y-1">
                <flux:heading level="2">Hapus lampiran?</flux:heading>
                <flux:text>Berkas lampiran akan dihapus permanen.</flux:text>
            </div>
            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <flux:button type="button" variant="ghost" class="min-h-11" wire:click="$set('showDeleteAttachmentModal', false)">Kembali</flux:button>
                <flux:button type="button" variant="danger" class="min-h-11" wire:click="hapusLampiran" wire:loading.attr="disabled">Hapus lampiran</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
