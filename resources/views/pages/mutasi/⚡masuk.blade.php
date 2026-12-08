<?php

declare(strict_types=1);

use App\Actions\Mutasi\BuatMutasiMasuk;
use App\Enums\JenisMutasi;
use App\Enums\StatusPenduduk;
use App\Livewire\Forms\Penduduk\MutasiMasukForm;
use App\Livewire\Forms\Penduduk\PendudukForm;
use App\Models\Penduduk;
use App\Models\User;
use App\Queries\Penduduk\DaftarMutasiQuery;
use App\Queries\Penduduk\DaftarPendudukQuery;
use App\Queries\Penduduk\DaftarPilihanWilayahQuery;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Mutasi Masuk')] class extends Component
{
    use WithPagination;

    public MutasiMasukForm $form;

    public PendudukForm $pendudukForm;

    public string $tanggalMulai = '';

    public string $tanggalAkhir = '';

    public string $pendudukSearch = '';

    public ?string $pendudukTerpilih = null;

    public bool $showForm = false;

    private DaftarMutasiQuery $daftarMutasi;

    private DaftarPendudukQuery $daftarPenduduk;

    private DaftarPilihanWilayahQuery $daftarWilayah;

    public function boot(
        DaftarMutasiQuery $daftarMutasi,
        DaftarPendudukQuery $daftarPenduduk,
        DaftarPilihanWilayahQuery $daftarWilayah,
    ): void {
        $this->daftarMutasi = $daftarMutasi;
        $this->daftarPenduduk = $daftarPenduduk;
        $this->daftarWilayah = $daftarWilayah;
    }

    public function mount(): void
    {
        $this->authorize('manageMutasi', Penduduk::class);
    }

    public function updatedTanggalMulai(): void
    {
        $this->resetPage();
    }

    public function updatedTanggalAkhir(): void
    {
        $this->resetPage();
    }

    public function updatedFormMode(): void
    {
        $this->form->pendudukId = null;
        $this->pendudukSearch = '';
        $this->pendudukTerpilih = null;
        $this->resetValidation();
        unset($this->pendudukCocok);
    }

    public function updatedFormRwId(): void
    {
        $this->form->rtId = null;
        unset($this->wilayahOptions);
    }

    public function updatedPendudukFormWargaNegara(): void
    {
        if ($this->pendudukForm->wargaNegara !== 'WNA') {
            $this->pendudukForm->negaraNama = null;
            $this->pendudukForm->noPassport = null;
            $this->pendudukForm->kitasKitap = null;
        }
    }

    #[Computed]
    public function mutasis(): LengthAwarePaginator
    {
        return $this->daftarMutasi->handle(JenisMutasi::Masuk, [
            'tanggalMulai' => $this->tanggalMulai !== '' ? $this->tanggalMulai : null,
            'tanggalAkhir' => $this->tanggalAkhir !== '' ? $this->tanggalAkhir : null,
        ]);
    }

    #[Computed]
    public function wilayahOptions(): array
    {
        return $this->daftarWilayah->handle($this->form->rwId);
    }

    /** @return Collection<int, Penduduk> */
    #[Computed]
    public function pendudukCocok(): Collection
    {
        if ($this->form->mode !== 'tautkan' || trim($this->pendudukSearch) === '') {
            return collect();
        }

        return $this->daftarPenduduk->handle([
            'search' => trim($this->pendudukSearch),
            'excludeStatus' => StatusPenduduk::Meninggal->value,
            'perPage' => 10,
        ])->getCollection();
    }

    public function openCreate(): void
    {
        $this->authorize('createMutasi', Penduduk::class);
        $this->resetForm();
        $this->showForm = true;
    }

    public function pilihPenduduk(int $pendudukId): void
    {
        $this->authorize('createMutasi', Penduduk::class);

        $penduduk = Penduduk::query()
            ->whereKey($pendudukId)
            ->where('status', '!=', StatusPenduduk::Meninggal->value)
            ->firstOrFail();

        $this->form->pendudukId = $penduduk->getKey();
        $this->pendudukTerpilih = $penduduk->nama.' ('.$this->maskNik($penduduk->nik).')';
        $this->pendudukSearch = '';
        unset($this->pendudukCocok);
    }

    public function clearPenduduk(): void
    {
        $this->form->pendudukId = null;
        $this->pendudukTerpilih = null;
    }

    public function save(BuatMutasiMasuk $buatMutasiMasuk): void
    {
        $this->authorize('createMutasi', Penduduk::class);
        $this->form->validate($this->form->rules());

        $data = [
            'mode' => $this->form->mode,
            'pendudukId' => $this->form->pendudukId,
            'rtId' => $this->form->rtId,
            'alamat' => trim($this->form->alamat),
            'alamatAsal' => trim($this->form->alamatAsal),
            'tanggal' => $this->form->tanggal,
            'keterangan' => $this->form->keterangan,
        ];

        if ($this->form->mode === 'baru') {
            $this->pendudukForm->rwId = $this->form->rwId;
            $this->pendudukForm->rtId = $this->form->rtId;
            $this->pendudukForm->alamat = $this->form->alamat;
            $this->pendudukForm->status = StatusPenduduk::Aktif->value;
            $this->pendudukForm->tanggalMeninggal = null;
            $this->pendudukForm->validate($this->pendudukForm->rules());
            $data['pendudukAttributes'] = $this->pendudukForm->modelAttributes();
        }

        $buatMutasiMasuk->handle($this->actor(), $data);
        $this->showForm = false;
        $this->resetForm();
        $this->resetPage();
        unset($this->mutasis);
        Flux::toast(variant: 'success', text: 'Mutasi masuk berhasil dicatat.');
    }

    public function render(): View
    {
        return $this->view([
            'mutasis' => $this->mutasis,
            'wilayahOptions' => $this->wilayahOptions,
            'pendudukCocok' => $this->pendudukCocok,
        ]);
    }

    public function maskNik(string $nik): string
    {
        return strlen($nik) === 16
            ? substr($nik, 0, 4).'••••••••'.substr($nik, -4)
            : '••••';
    }

    public function resetForm(): void
    {
        $this->resetValidation();
        $this->form->reset();
        $this->pendudukForm->reset();
        $this->form->mode = 'baru';
        $this->form->tanggal = now()->toDateString();
        $this->pendudukForm->wargaNegara = 'WNI';
        $this->pendudukForm->status = StatusPenduduk::Aktif->value;
        $this->pendudukSearch = '';
        $this->pendudukTerpilih = null;
        unset($this->wilayahOptions, $this->pendudukCocok);
    }

    private function actor(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
};
?>

<div>
<div wire:loading role="status" class="sr-only">Memuat data mutasi masuk...</div>
    <section class="mx-auto w-full max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8" aria-labelledby="page-title">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="space-y-2">
                <flux:breadcrumbs>
                    <flux:breadcrumbs.item :href="route('penduduk.index')">Penduduk</flux:breadcrumbs.item>
                    <flux:breadcrumbs.item>Mutasi masuk</flux:breadcrumbs.item>
                </flux:breadcrumbs>
                <flux:heading id="page-title" level="1">Mutasi Masuk</flux:heading>
                <flux:text>Catat penduduk yang datang ke wilayah desa.</flux:text>
            </div>
            @can('createMutasi', App\Models\Penduduk::class)
                <flux:button variant="primary" icon="plus" wire:click="openCreate">Catat Mutasi Masuk</flux:button>
            @endcan
        </header>

        <flux:card>
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model.live="tanggalMulai" type="date" label="Dari tanggal" />
                <flux:input wire:model.live="tanggalAkhir" type="date" label="Sampai tanggal" />
            </div>
        </flux:card>

        <flux:card class="overflow-hidden p-0">
            @if ($mutasis->isEmpty())
                <div class="flex min-h-64 flex-col items-center justify-center gap-3 px-6 py-10 text-center">
                    <flux:icon icon="arrow-down-left" class="size-10 text-zinc-400 dark:text-zinc-500" />
                    <flux:heading level="2">Belum ada mutasi masuk</flux:heading>
                    <flux:text>Catatan mutasi masuk akan tampil di sini.</flux:text>
                </div>
            @else
                <div class="overflow-x-auto">
                    <flux:table>
                        <flux:table.columns>
                            <flux:table.column class="min-w-36 px-4 py-3">Tanggal</flux:table.column>
                            <flux:table.column class="min-w-52 px-4 py-3">Nama</flux:table.column>
                            <flux:table.column class="min-w-56 px-4 py-3">Alamat asal</flux:table.column>
                            <flux:table.column class="min-w-56 px-4 py-3">Keterangan</flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            @foreach ($mutasis as $mutasi)
                                <flux:table.row :key="$mutasi->id">
                                    <flux:table.cell class="px-4 py-4">{{ $mutasi->tanggal->translatedFormat('d F Y') }}</flux:table.cell>
                                    <flux:table.cell class="px-4 py-4">{{ $mutasi->penduduk?->nama ?? $mutasi->nama }}</flux:table.cell>
                                    <flux:table.cell class="px-4 py-4">{{ $mutasi->alamat }}</flux:table.cell>
                                    <flux:table.cell class="px-4 py-4">{{ $mutasi->keterangan ?: '—' }}</flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                </div>
                <div class="border-t border-zinc-200 px-4 py-4 dark:border-zinc-700 sm:px-6">{{ $mutasis->links() }}</div>
            @endif
        </flux:card>
    </section>

    <flux:modal name="mutasi-masuk-form" wire:model.self="showForm" class="max-h-[90vh] max-w-5xl overflow-y-auto">
        <form wire:submit="save" class="space-y-6">
            <div class="space-y-1">
                <flux:heading level="2">Catat mutasi masuk</flux:heading>
                <flux:text>Pilih membuat data penduduk baru atau menautkan penduduk yang sudah terdaftar.</flux:text>
            </div>

            <flux:select wire:model.live="form.mode" label="Cara pencatatan">
                <flux:select.option value="baru">Buat penduduk baru</flux:select.option>
                <flux:select.option value="tautkan">Tautkan penduduk yang sudah ada</flux:select.option>
            </flux:select>

            @if ($form->mode === 'tautkan')
                @if ($pendudukTerpilih)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-900 dark:bg-emerald-950">
                        <div><flux:text class="text-sm">Penduduk terpilih</flux:text><p class="font-medium">{{ $pendudukTerpilih }}</p></div>
                        <flux:button type="button" size="sm" variant="ghost" wire:click="clearPenduduk">Pilih ulang</flux:button>
                    </div>
                @else
                    <flux:input wire:model.live.debounce.300ms="pendudukSearch" label="Cari penduduk" placeholder="Ketik nama atau NIK" icon="magnifying-glass" />
                    @if (trim($pendudukSearch) !== '')
                        <div class="max-h-56 overflow-y-auto rounded-lg border border-zinc-200 dark:border-zinc-700">
                            @forelse ($pendudukCocok as $penduduk)
                                <button type="button" wire:key="penduduk-match-{{ $penduduk->id }}" wire:click="pilihPenduduk({{ $penduduk->id }})" class="flex w-full items-center justify-between gap-3 border-b border-zinc-100 px-4 py-3 text-left last:border-b-0 hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800">
                                    <span><span class="block font-medium">{{ $penduduk->nama }}</span><span class="font-mono text-sm text-zinc-500">{{ $this->maskNik($penduduk->nik) }}</span></span>
                                    <span class="text-sm text-zinc-500">{{ $penduduk->status->label() }}</span>
                                </button>
                            @empty
                                <p class="px-4 py-3 text-sm text-zinc-500">Tidak ada penduduk yang cocok.</p>
                            @endforelse
                        </div>
                    @endif
                @endif
                @error('form.pendudukId')<flux:error name="form.pendudukId" />@enderror
            @else
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <flux:input wire:model="pendudukForm.nik" label="NIK" inputmode="numeric" maxlength="16" />
                    <flux:input wire:model="pendudukForm.noKk" label="No. KK (opsional)" inputmode="numeric" maxlength="16" />
                    <flux:input wire:model="pendudukForm.nama" label="Nama lengkap" />
                    <flux:select wire:model="pendudukForm.jenisKelamin" label="Jenis kelamin">
                        <flux:select.option value="">Pilih jenis kelamin</flux:select.option>
                        <flux:select.option value="L">Laki-laki</flux:select.option>
                        <flux:select.option value="P">Perempuan</flux:select.option>
                    </flux:select>
                    <flux:input wire:model="pendudukForm.tempatLahir" label="Tempat lahir" />
                    <flux:input wire:model="pendudukForm.tanggalLahir" type="date" label="Tanggal lahir" />
                    <flux:input wire:model="pendudukForm.agama" label="Agama (pilih atau isikan)" list="mutasi-agama-options" />
                    <datalist id="mutasi-agama-options">
                        <option value="Islam"></option><option value="Kristen Protestan"></option><option value="Katolik"></option>
                        <option value="Hindu"></option><option value="Buddha"></option><option value="Konghucu"></option>
                        <option value="Kepercayaan"></option><option value="Lainnya"></option>
                    </datalist>
                    <flux:input wire:model="pendudukForm.pendidikan" label="Pendidikan (pilih atau isikan)" list="mutasi-pendidikan-options" />
                    <datalist id="mutasi-pendidikan-options">
                        <option value="Tidak/Belum Sekolah"></option><option value="SD/MI"></option><option value="SMP/MTs"></option>
                        <option value="SMA/SMK/MA"></option><option value="Diploma I/II"></option><option value="Diploma III"></option>
                        <option value="Diploma IV/S1"></option><option value="S2"></option><option value="S3"></option><option value="Lainnya"></option>
                    </datalist>
                    <flux:input wire:model="pendudukForm.pekerjaan" label="Pekerjaan (pilih atau isikan)" list="mutasi-pekerjaan-options" />
                    <datalist id="mutasi-pekerjaan-options">
                        <option value="Belum/Tidak Bekerja"></option><option value="Pelajar/Mahasiswa"></option><option value="Ibu Rumah Tangga"></option>
                        <option value="PNS"></option><option value="TNI"></option><option value="Polri"></option><option value="Pegawai BUMN/BUMD"></option>
                        <option value="Karyawan Swasta"></option><option value="Wiraswasta"></option><option value="Petani/Pekebun"></option>
                        <option value="Buruh"></option><option value="Nelayan"></option><option value="Lainnya"></option>
                    </datalist>
                    <flux:input wire:model="pendudukForm.statusKawin" label="Status kawin (pilih atau isikan)" list="mutasi-status-kawin-options" />
                    <datalist id="mutasi-status-kawin-options">
                        <option value="Belum Kawin"></option><option value="Kawin"></option><option value="Cerai Hidup"></option>
                        <option value="Cerai Mati"></option><option value="Lainnya"></option>
                    </datalist>
                    <flux:input wire:model="pendudukForm.hubDgnKk" label="Hubungan dengan KK" />
                    <flux:input wire:model="pendudukForm.hubDgnKkUrutan" type="number" min="1" max="255" label="Urutan dalam KK" />
                    <flux:select wire:model.live="pendudukForm.wargaNegara" label="Warga negara">
                        <flux:select.option value="WNI">WNI</flux:select.option>
                        <flux:select.option value="WNA">WNA</flux:select.option>
                    </flux:select>
                    @if ($pendudukForm->wargaNegara === 'WNA')
                        <flux:input wire:model="pendudukForm.negaraNama" label="Nama negara" />
                        <flux:input wire:model="pendudukForm.noPassport" label="Nomor paspor (opsional)" />
                        <flux:input wire:model="pendudukForm.kitasKitap" label="KITAS/KITAP (opsional)" />
                    @endif
                </div>
            @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="form.alamatAsal" label="Alamat asal" />
                <flux:input wire:model="form.tanggal" type="date" label="Tanggal mutasi" />
                <flux:textarea wire:model="form.alamat" label="Alamat domisili di desa" rows="2" />
                <flux:textarea wire:model="form.keterangan" label="Keterangan (opsional)" rows="2" />
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:select wire:model.live="form.rwId" label="RW tujuan">
                    <flux:select.option value="">Belum ditentukan</flux:select.option>
                    @foreach ($wilayahOptions['rws'] as $rw)
                        <flux:select.option value="{{ $rw->id }}">RW {{ $rw->nomor }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="form.rtId" label="RT tujuan" :disabled="$form->rwId === null">
                    <flux:select.option value="">Belum ditentukan</flux:select.option>
                    @foreach ($wilayahOptions['rts'] as $rt)
                        <flux:select.option value="{{ $rt->id }}">RT {{ $rt->nomor }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>

            <div class="flex flex-col-reverse justify-end gap-3 sm:flex-row">
                <flux:modal.close><flux:button type="button" variant="ghost" wire:click="resetForm">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled">Simpan mutasi masuk</flux:button>
            </div>
        </form>
    </flux:modal>
</div>