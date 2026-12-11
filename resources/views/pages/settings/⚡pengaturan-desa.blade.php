<?php

declare(strict_types=1);

use App\Actions\Pengaturan\SimpanPengaturanDesa;
use App\Enums\JenisSurat;
use App\Livewire\Forms\PengaturanDesaForm;
use App\Models\User;
use App\Services\Pengaturan\PengaturanDesa;
use App\Services\Surat\PenomoranSurat;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Pengaturan Desa')] class extends Component
{
    use WithFileUploads;

    public PengaturanDesaForm $form;

    public string $tabAktif = 'profil';

    private PengaturanDesa $pengaturanDesa;

    private PenomoranSurat $penomoranSurat;

    public function boot(PengaturanDesa $pengaturanDesa, PenomoranSurat $penomoranSurat): void
    {
        $this->pengaturanDesa = $pengaturanDesa;
        $this->penomoranSurat = $penomoranSurat;
    }

    public function mount(): void
    {
        $this->otorisasi();

        $settings = $this->pengaturanDesa->all();

        $this->form->fill([
            'nama' => $settings['desa.nama'] ?? '',
            'kecamatan' => $settings['desa.kecamatan'] ?? '',
            'kabupaten' => $settings['desa.kabupaten'] ?? '',
            'provinsi' => $settings['desa.provinsi'] ?? '',
            'kodePos' => $settings['desa.kode_pos'] ?? '',
            'alamat' => $settings['desa.alamat'] ?? '',
            'telepon' => $settings['desa.telepon'] ?? '',
            'email' => $settings['desa.email'] ?? '',
            'formatNomor' => $settings['surat.format_nomor'] ?? '{urut}/{kode}/{bulan-romawi}/{tahun}',
            'kodeKeterangan' => $settings['surat.kode.keterangan'] ?? 'SKT',
            'kodeDomisili' => $settings['surat.kode.domisili'] ?? 'DOM',
            'kodeKelahiran' => $settings['surat.kode.kelahiran'] ?? 'KEL',
            'kodePindah' => $settings['surat.kode.pindah'] ?? 'PIN',
            'kodeNikah' => $settings['surat.kode.nikah'] ?? 'NKH',
            'kodeKartuKeluarga' => $settings['surat.kode.kartu_keluarga'] ?? 'KK',
            'kodeKematian' => $settings['surat.kode.kematian'] ?? 'KMT',
        ]);
    }

    public function pilihTab(string $tab): void
    {
        abort_unless(in_array($tab, ['profil', 'penomoran'], true), 404);

        $this->tabAktif = $tab;
    }

    public function simpan(SimpanPengaturanDesa $simpanPengaturanDesa): void
    {
        $aktor = $this->otorisasi();

        try {
            $this->form->validate();
        } catch (ValidationException $exception) {
            foreach (array_keys($exception->errors()) as $field) {
                if (str_starts_with($field, 'form.formatNomor') || str_starts_with($field, 'form.kode')) {
                    $this->tabAktif = 'penomoran';

                    break;
                }
            }

            throw $exception;
        }

        $simpanPengaturanDesa->handle($aktor, [
            'desa.nama' => $this->nilaiSetting($this->form->nama),
            'desa.kecamatan' => $this->nilaiSetting($this->form->kecamatan),
            'desa.kabupaten' => $this->nilaiSetting($this->form->kabupaten),
            'desa.provinsi' => $this->nilaiSetting($this->form->provinsi),
            'desa.kode_pos' => $this->nilaiSetting($this->form->kodePos),
            'desa.alamat' => $this->nilaiSetting($this->form->alamat),
            'desa.telepon' => $this->nilaiSetting($this->form->telepon),
            'desa.email' => $this->nilaiSetting($this->form->email),
            'surat.format_nomor' => $this->form->formatNomor,
            'surat.kode.keterangan' => $this->form->kodeKeterangan,
            'surat.kode.domisili' => $this->form->kodeDomisili,
            'surat.kode.kelahiran' => $this->form->kodeKelahiran,
            'surat.kode.pindah' => $this->form->kodePindah,
            'surat.kode.nikah' => $this->form->kodeNikah,
            'surat.kode.kartu_keluarga' => $this->form->kodeKartuKeluarga,
            'surat.kode.kematian' => $this->form->kodeKematian,
        ], $this->form->logo);

        $this->form->logo = null;
        Flux::toast(variant: 'success', text: 'Pengaturan desa berhasil disimpan.');
    }

    public function nomorContoh(string $kode): string
    {
        if (preg_match('/\A[A-Z0-9]{1,10}\z/', $kode) !== 1) {
            return 'Masukkan kode yang valid untuk melihat pratinjau.';
        }

        $waktu = now('Asia/Jakarta');

        try {
            return $this->penomoranSurat->formatNomor(
                $this->form->formatNomor,
                $kode,
                1,
                $waktu->year,
                $waktu->month,
            );
        } catch (ValidationException) {
            return 'Perbaiki format nomor untuk melihat pratinjau.';
        }
    }

    public function logoUrl(): ?string
    {
        $path = $this->pengaturanDesa->get('desa.logo');

        return $path === null ? null : Storage::disk('public')->url($path);
    }

    public function profilBelumDiisi(): bool
    {
        return $this->form->kecamatan === ''
            && $this->form->kabupaten === ''
            && $this->form->provinsi === ''
            && $this->form->kodePos === ''
            && $this->form->alamat === ''
            && $this->form->telepon === ''
            && $this->form->email === ''
            && $this->logoUrl() === null;
    }

    /**
     * @return array<int, array{jenis: JenisSurat, kode: string}>
     */
    public function daftarKodeSurat(): array
    {
        return [
            ['jenis' => JenisSurat::Keterangan, 'kode' => $this->form->kodeKeterangan],
            ['jenis' => JenisSurat::Domisili, 'kode' => $this->form->kodeDomisili],
            ['jenis' => JenisSurat::Kelahiran, 'kode' => $this->form->kodeKelahiran],
            ['jenis' => JenisSurat::Pindah, 'kode' => $this->form->kodePindah],
            ['jenis' => JenisSurat::Nikah, 'kode' => $this->form->kodeNikah],
            ['jenis' => JenisSurat::KartuKeluarga, 'kode' => $this->form->kodeKartuKeluarga],
            ['jenis' => JenisSurat::Kematian, 'kode' => $this->form->kodeKematian],
        ];
    }

    private function otorisasi(): User
    {
        $aktor = Auth::user();
        abort_unless($aktor instanceof User, 403);

        Gate::forUser($aktor)->authorize('pengaturan.kelola');

        return $aktor;
    }

    private function nilaiSetting(string $value): ?string
    {
        $value = trim($value);

        return $value === '' ? null : $value;
    }
};
?>

<section class="mx-auto w-full max-w-5xl space-y-6">
    <header class="space-y-2">
        <flux:heading size="xl">Pengaturan Desa</flux:heading>
        <flux:text>Kelola profil desa dan format penomoran surat.</flux:text>
    </header>

    <flux:card class="space-y-6">
        <div class="flex flex-wrap gap-2 border-b border-zinc-200 pb-4 dark:border-zinc-700" role="tablist" aria-label="Pengaturan desa">
            <flux:button
                type="button"
                size="sm"
                :variant="$tabAktif === 'profil' ? 'primary' : 'ghost'"
                wire:click="pilihTab('profil')"
                role="tab"
                aria-selected="{{ $tabAktif === 'profil' ? 'true' : 'false' }}"
            >Profil Desa</flux:button>
            <flux:button
                type="button"
                size="sm"
                :variant="$tabAktif === 'penomoran' ? 'primary' : 'ghost'"
                wire:click="pilihTab('penomoran')"
                role="tab"
                aria-selected="{{ $tabAktif === 'penomoran' ? 'true' : 'false' }}"
            >Penomoran Surat</flux:button>
        </div>

        @if ($tabAktif === 'profil')
            <div role="tabpanel" aria-label="Profil Desa" class="space-y-6">
                @if ($this->profilBelumDiisi())
                    <flux:callout variant="secondary" icon="information-circle">
                        Profil desa belum dilengkapi. Isi informasi berikut agar tersedia pada administrasi desa.
                    </flux:callout>
                @endif

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <flux:field>
                        <flux:label>Nama desa</flux:label>
                        <flux:input wire:model.live.debounce.300ms="form.nama" autocomplete="organization" />
                        <flux:error name="form.nama" />
                    </flux:field>
                    <flux:field>
                        <flux:label>Kecamatan</flux:label>
                        <flux:input wire:model.live.debounce.300ms="form.kecamatan" />
                        <flux:error name="form.kecamatan" />
                    </flux:field>
                    <flux:field>
                        <flux:label>Kabupaten/Kota</flux:label>
                        <flux:input wire:model.live.debounce.300ms="form.kabupaten" />
                        <flux:error name="form.kabupaten" />
                    </flux:field>
                    <flux:field>
                        <flux:label>Provinsi</flux:label>
                        <flux:input wire:model.live.debounce.300ms="form.provinsi" />
                        <flux:error name="form.provinsi" />
                    </flux:field>
                    <flux:field>
                        <flux:label>Kode pos</flux:label>
                        <flux:input wire:model.live.debounce.300ms="form.kodePos" inputmode="numeric" />
                        <flux:error name="form.kodePos" />
                    </flux:field>
                    <flux:field>
                        <flux:label>Telepon</flux:label>
                        <flux:input wire:model.live.debounce.300ms="form.telepon" type="tel" autocomplete="tel" />
                        <flux:error name="form.telepon" />
                    </flux:field>
                    <flux:field class="sm:col-span-2">
                        <flux:label>Email desa</flux:label>
                        <flux:input wire:model.live.debounce.300ms="form.email" type="email" autocomplete="email" />
                        <flux:error name="form.email" />
                    </flux:field>
                    <flux:field class="sm:col-span-2">
                        <flux:label>Alamat</flux:label>
                        <flux:textarea wire:model.live.debounce.300ms="form.alamat" rows="3" />
                        <flux:error name="form.alamat" />
                    </flux:field>
                </div>

                <flux:field>
                    <flux:label>Logo desa</flux:label>
                    @if ($this->logoUrl())
                        <img
                            src="{{ $this->logoUrl() }}"
                            alt="Logo Desa"
                            class="size-24 rounded-lg border border-zinc-200 bg-white object-contain p-2 dark:border-zinc-700 dark:bg-zinc-800"
                        >
                    @endif
                    <input
                        type="file"
                        wire:model="form.logo"
                        accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                        class="block min-h-11 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 file:mr-3 file:rounded-md file:border-0 file:bg-zinc-100 file:px-3 file:py-1.5 file:font-medium dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:file:bg-zinc-800"
                    >
                    <flux:text size="sm">JPG atau PNG, maksimal 2 MB.</flux:text>
                    @if ($form->logo)
                        <flux:text size="sm">Berkas dipilih: {{ $form->logo->getClientOriginalName() }}</flux:text>
                    @endif
                    <flux:error name="form.logo" />
                </flux:field>
            </div>
        @else
            <div role="tabpanel" aria-label="Penomoran Surat" class="space-y-6">
                <flux:field>
                    <flux:label>Format nomor surat</flux:label>
                    <flux:input wire:model.live.debounce.300ms="form.formatNomor" maxlength="255" placeholder="{urut}/{kode}/{bulan-romawi}/{tahun}" />
                    <flux:text size="sm">Placeholder yang tersedia: {urut}, {kode}, {bulan-romawi}, {tahun}. Placeholder {urut} wajib dicantumkan.</flux:text>
                    <flux:error name="form.formatNomor" />
                </flux:field>

                <div class="space-y-4">
                    <flux:heading size="lg">Kode jenis surat</flux:heading>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($this->daftarKodeSurat() as $item)
                            @php
                                $field = match ($item['jenis']) {
                                    \App\Enums\JenisSurat::Keterangan => 'kodeKeterangan',
                                    \App\Enums\JenisSurat::Domisili => 'kodeDomisili',
                                    \App\Enums\JenisSurat::Kelahiran => 'kodeKelahiran',
                                    \App\Enums\JenisSurat::Pindah => 'kodePindah',
                                    \App\Enums\JenisSurat::Nikah => 'kodeNikah',
                                    \App\Enums\JenisSurat::KartuKeluarga => 'kodeKartuKeluarga',
                                    \App\Enums\JenisSurat::Kematian => 'kodeKematian',
                                };
                            @endphp
                            <flux:field wire:key="pengaturan-kode-{{ $item['jenis']->value }}">
                                <flux:label>{{ $item['jenis']->label() }}</flux:label>
                                <flux:input wire:model.live.debounce.300ms="form.{{ $field }}" maxlength="10" />
                                <flux:error name="form.{{ $field }}" />
                            </flux:field>
                        @endforeach
                    </div>
                </div>

                <section class="space-y-3 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700" aria-labelledby="pratinjau-nomor">
                    <flux:heading id="pratinjau-nomor" size="lg">Pratinjau nomor surat</flux:heading>
                    <flux:text size="sm">Contoh menggunakan nomor urut 1 dan tanggal hari ini. Pratinjau tidak menyimpan atau menaikkan counter.</flux:text>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        @foreach ($this->daftarKodeSurat() as $item)
                            <div wire:key="pratinjau-{{ $item['jenis']->value }}" class="flex flex-col gap-1 rounded-lg bg-zinc-50 px-3 py-2 dark:bg-zinc-800">
                                <span class="text-sm text-zinc-600 dark:text-zinc-300">{{ $item['jenis']->label() }}</span>
                                <code class="break-all text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $this->nomorContoh($item['kode']) }}</code>
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>
        @endif

        <div class="flex flex-col-reverse gap-3 border-t border-zinc-200 pt-5 dark:border-zinc-700 sm:flex-row sm:justify-end">
            <flux:button
                type="button"
                variant="primary"
                class="min-h-11 w-full sm:w-auto"
                wire:click="simpan"
                wire:loading.attr="disabled"
                wire:target="simpan"
            >
                <span wire:loading.remove wire:target="simpan">Simpan pengaturan</span>
                <span wire:loading wire:target="simpan">Menyimpan...</span>
            </flux:button>
        </div>
    </flux:card>
</section>
