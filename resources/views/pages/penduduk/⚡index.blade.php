<?php

declare(strict_types=1);

use App\Actions\Penduduk\BuatPenduduk;
use App\Actions\Penduduk\CatatAksesNikPenduduk;
use App\Actions\Penduduk\HapusPenduduk;
use App\Actions\Penduduk\UbahPenduduk;
use App\Enums\JenisKelamin;
use App\Enums\StatusPenduduk;
use App\Livewire\Forms\Penduduk\PendudukForm;
use App\Models\Penduduk;
use App\Models\User;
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

new #[Title('Penduduk')] class extends Component
{
    use WithPagination;

    public PendudukForm $form;

    public string $search = '';

    public string $rwFilter = '';

    public string $rtFilter = '';

    public string $statusFilter = '';

    public string $jenisKelaminFilter = '';

    public ?int $editingPendudukId = null;

    public ?int $deletingPendudukId = null;

    public ?string $deletingPendudukName = null;

    public bool $showForm = false;

    public bool $showDeleteConfirmation = false;

    private DaftarPendudukQuery $daftarPenduduk;

    private DaftarPilihanWilayahQuery $daftarWilayah;

    public function boot(DaftarPendudukQuery $daftarPenduduk, DaftarPilihanWilayahQuery $daftarWilayah): void
    {
        $this->daftarPenduduk = $daftarPenduduk;
        $this->daftarWilayah = $daftarWilayah;
    }

    public function mount(): void
    {
        $this->authorize('viewAny', Penduduk::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRwFilter(): void
    {
        $this->rtFilter = '';
        $this->resetPage();
        unset($this->wilayahFilterOptions);
    }

    public function updatedRtFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedJenisKelaminFilter(): void
    {
        $this->resetPage();
    }

    public function updatedFormRwId(): void
    {
        $this->form->rtId = null;
        unset($this->wilayahOptions);
    }

    public function updatedFormStatus(): void
    {
        if ($this->form->status !== StatusPenduduk::Meninggal->value) {
            $this->form->tanggalMeninggal = null;
        }
    }

    public function updatedFormWargaNegara(): void
    {
        if ($this->form->wargaNegara !== 'WNA') {
            $this->form->negaraNama = null;
            $this->form->noPassport = null;
            $this->form->kitasKitap = null;
        }
    }

    #[Computed]
    public function penduduks(): LengthAwarePaginator
    {
        return $this->daftarPenduduk->handle([
            'search' => trim($this->search),
            'rwId' => $this->rwFilter !== '' ? (int) $this->rwFilter : null,
            'rtId' => $this->rtFilter !== '' ? (int) $this->rtFilter : null,
            'status' => $this->statusFilter !== '' ? $this->statusFilter : null,
            'jenisKelamin' => $this->jenisKelaminFilter !== '' ? $this->jenisKelaminFilter : null,
        ]);
    }

    /** @return array{rws: Collection<int, \App\Models\Rw>, rts: Collection<int, \App\Models\Rt>} */
    #[Computed]
    public function wilayahOptions(): array
    {
        return $this->daftarWilayah->handle($this->form->rwId);
    }

    /** @return array{rws: Collection<int, \App\Models\Rw>, rts: Collection<int, \App\Models\Rt>} */
    #[Computed]
    public function wilayahFilterOptions(): array
    {
        return $this->daftarWilayah->handle($this->rwFilter !== '' ? (int) $this->rwFilter : null);
    }

    /** @return list<StatusPenduduk> */
    #[Computed]
    public function statusOptions(): array
    {
        return StatusPenduduk::cases();
    }

    /** @return list<JenisKelamin> */
    #[Computed]
    public function jenisKelaminOptions(): array
    {
        return JenisKelamin::cases();
    }

    /** @return array<string, list<string>> */
    #[Computed]
    public function pilihanTetap(): array
    {
        return [
            'agama' => ['Islam', 'Kristen Protestan', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Kepercayaan', 'Lainnya'],
            'pendidikan' => ['Tidak/Belum Sekolah', 'SD/MI', 'SMP/MTs', 'SMA/SMK/MA', 'Diploma I/II', 'Diploma III', 'Diploma IV/S1', 'S2', 'S3', 'Lainnya'],
            'pekerjaan' => ['Belum/Tidak Bekerja', 'Pelajar/Mahasiswa', 'Ibu Rumah Tangga', 'PNS', 'TNI', 'Polri', 'Pegawai BUMN/BUMD', 'Karyawan Swasta', 'Wiraswasta', 'Petani/Pekebun', 'Buruh', 'Nelayan', 'Lainnya'],
            'statusKawin' => ['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati', 'Lainnya'],
        ];
    }

    public function openCreate(): void
    {
        $this->authorize('create', Penduduk::class);
        $this->resetForm();
        $this->showForm = true;
    }

    public function editPenduduk(
        int $pendudukId,
        UbahPenduduk $ubahPenduduk,
        CatatAksesNikPenduduk $catatAksesNik,
    ): void {
        $penduduk = $ubahPenduduk->findForUpdate($this->actor(), $pendudukId);
        $catatAksesNik->handle($this->actor(), $penduduk);
        $this->resetForm();
        $this->editingPendudukId = $penduduk->getKey();
        $this->form->fill([
            'nik' => $penduduk->nik,
            'noKk' => $penduduk->no_kk,
            'nama' => $penduduk->nama,
            'jenisKelamin' => $penduduk->jenis_kelamin->value,
            'tempatLahir' => $penduduk->tempat_lahir,
            'tanggalLahir' => $penduduk->tanggal_lahir->toDateString(),
            'agama' => $penduduk->agama,
            'pendidikan' => $penduduk->pendidikan,
            'pekerjaan' => $penduduk->pekerjaan,
            'statusKawin' => $penduduk->status_kawin,
            'hubDgnKk' => $penduduk->hub_dgn_kk,
            'hubDgnKkUrutan' => $penduduk->hub_dgn_kk_urutan,
            'wargaNegara' => $penduduk->warga_negara,
            'negaraNama' => $penduduk->negara_nama,
            'noPassport' => $penduduk->no_passport,
            'kitasKitap' => $penduduk->kitas_kitap,
            'alamat' => $penduduk->alamat,
            'rwId' => $penduduk->rt?->rw_id,
            'rtId' => $penduduk->rt_id,
            'status' => $penduduk->status->value,
            'tanggalMeninggal' => $penduduk->tanggal_meninggal?->toDateString(),
        ]);
        $this->showForm = true;
    }

    public function save(BuatPenduduk $buatPenduduk, UbahPenduduk $ubahPenduduk): void
    {
        if ($this->editingPendudukId === null) {
            $this->authorize('create', Penduduk::class);
        } else {
            $ubahPenduduk->findForUpdate($this->actor(), $this->editingPendudukId);
        }

        $this->form->validate($this->form->rules($this->editingPendudukId));
        $attributes = $this->form->modelAttributes();

        if ($this->editingPendudukId === null) {
            $buatPenduduk->handle($this->actor(), $attributes);
            Flux::toast(variant: 'success', text: 'Penduduk berhasil ditambahkan.');
        } else {
            $ubahPenduduk->handle($this->actor(), $this->editingPendudukId, $attributes);
            Flux::toast(variant: 'success', text: 'Data penduduk berhasil diperbarui.');
        }

        $this->showForm = false;
        $this->resetForm();
        $this->resetPage();
        unset($this->penduduks);
    }

    public function requestDelete(int $pendudukId): void
    {
        $penduduk = $this->penduduks->getCollection()->firstWhere('id', $pendudukId);
        abort_unless($penduduk instanceof Penduduk, 404);
        $this->authorize('delete', $penduduk);

        $this->deletingPendudukId = $penduduk->getKey();
        $this->deletingPendudukName = $penduduk->nama;
        $this->showDeleteConfirmation = true;
    }

    public function confirmDelete(HapusPenduduk $hapusPenduduk): void
    {
        abort_unless($this->deletingPendudukId !== null, 404);
        $this->authorize('delete', Penduduk::query()->findOrFail($this->deletingPendudukId));

        $hapusPenduduk->handle($this->actor(), $this->deletingPendudukId);
        $this->clearDeleteConfirmation();
        Flux::toast(variant: 'success', text: 'Data penduduk berhasil dihapus.');
        unset($this->penduduks);
    }

    public function clearDeleteConfirmation(): void
    {
        $this->deletingPendudukId = null;
        $this->deletingPendudukName = null;
        $this->showDeleteConfirmation = false;
    }

    public function render(): View
    {
        return $this->view([
            'penduduks' => $this->penduduks,
            'wilayahOptions' => $this->wilayahOptions,
            'wilayahFilterOptions' => $this->wilayahFilterOptions,
            'statusOptions' => $this->statusOptions,
            'jenisKelaminOptions' => $this->jenisKelaminOptions,
            'pilihanTetap' => $this->pilihanTetap,
        ]);
    }

    public function resetForm(): void
    {
        $this->resetValidation();
        $this->form->reset();
        $this->form->wargaNegara = 'WNI';
        $this->form->status = StatusPenduduk::Aktif->value;
        $this->editingPendudukId = null;
        unset($this->wilayahOptions);
    }

    private function actor(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    public function maskNik(string $nik): string
    {
        return strlen($nik) === 16
            ? substr($nik, 0, 4).'••••••••'.substr($nik, -4)
            : '••••';
    }
};
?>

<div>
    <div wire:loading role="status" class="sr-only">Memuat data penduduk...</div>
    <section class="mx-auto w-full max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8" aria-labelledby="page-title">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="space-y-2">
                <flux:heading id="page-title" level="1">Penduduk</flux:heading>
                <flux:text>Kelola biodata, alamat, dan status kependudukan.</flux:text>
            </div>

            @can('create', App\Models\Penduduk::class)
                <flux:button variant="primary" icon="plus" wire:click="openCreate">
                    Tambah Penduduk
                </flux:button>
            @endcan
        </header>

        <flux:card class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    label="Pencarian"
                    placeholder="Nama, NIK, atau no. KK"
                    icon="magnifying-glass"
                />
                <flux:select wire:model.live="rwFilter" label="RW">
                    <flux:select.option value="">Semua RW</flux:select.option>
                    @foreach ($wilayahFilterOptions['rws'] as $rw)
                        <flux:select.option value="{{ $rw->id }}">RW {{ $rw->nomor }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="rtFilter" label="RT" :disabled="$rwFilter === ''">
                    <flux:select.option value="">Semua RT</flux:select.option>
                    @foreach ($wilayahFilterOptions['rts'] as $rt)
                        <flux:select.option value="{{ $rt->id }}">RT {{ $rt->nomor }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="statusFilter" label="Status penduduk">
                    <flux:select.option value="">Semua status</flux:select.option>
                    @foreach ($statusOptions as $status)
                        <flux:select.option value="{{ $status->value }}">{{ $status->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="jenisKelaminFilter" label="Jenis kelamin">
                    <flux:select.option value="">Semua jenis kelamin</flux:select.option>
                    @foreach ($jenisKelaminOptions as $jenisKelamin)
                        <flux:select.option value="{{ $jenisKelamin->value }}">{{ $jenisKelamin->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        </flux:card>

        <flux:card class="overflow-hidden p-0">
            @if ($penduduks->isEmpty())
                <div class="flex min-h-64 flex-col items-center justify-center gap-3 px-6 py-10 text-center">
                    <flux:icon icon="users" class="size-10 text-zinc-400 dark:text-zinc-500" />
                    <div class="space-y-1">
                        <flux:heading level="2">Data penduduk tidak ditemukan</flux:heading>
                        <flux:text>Ubah filter pencarian atau tambahkan data penduduk.</flux:text>
                    </div>
                </div>
            @else
                <div class="overflow-x-auto">
                    <flux:table>
                        <flux:table.columns>
                            <flux:table.column class="min-w-44 px-4 py-3 first:ps-4 last:pe-4">Nama</flux:table.column>
                            <flux:table.column class="min-w-40 px-4 py-3 first:ps-4 last:pe-4">NIK</flux:table.column>
                            <flux:table.column class="min-w-40 px-4 py-3 first:ps-4 last:pe-4">No. KK</flux:table.column>
                            <flux:table.column class="min-w-28 px-4 py-3 first:ps-4 last:pe-4">Jenis kelamin</flux:table.column>
                            <flux:table.column class="min-w-32 px-4 py-3 first:ps-4 last:pe-4">Wilayah</flux:table.column>
                            <flux:table.column class="min-w-32 px-4 py-3 first:ps-4 last:pe-4">Status</flux:table.column>
                            <flux:table.column align="end" class="min-w-20 px-4 py-3 first:ps-4 last:pe-4">Tindakan</flux:table.column>
                        </flux:table.columns>

                        <flux:table.rows>
                            @foreach ($penduduks as $penduduk)
                                <flux:table.row :key="$penduduk->id">
                                    <flux:table.cell variant="strong" class="px-4 py-4 first:ps-4 last:pe-4">
                                        {{ $penduduk->nama }}
                                    </flux:table.cell>
                                    <flux:table.cell class="px-4 py-4 first:ps-4 last:pe-4 font-mono text-sm">
                                        {{ $this->maskNik($penduduk->nik) }}
                                    </flux:table.cell>
                                    <flux:table.cell class="px-4 py-4 first:ps-4 last:pe-4 font-mono text-sm">
                                        {{ $penduduk->no_kk ? $this->maskNik($penduduk->no_kk) : '—' }}
                                    </flux:table.cell>
                                    <flux:table.cell class="px-4 py-4 first:ps-4 last:pe-4">
                                        {{ $penduduk->jenis_kelamin->label() }}
                                    </flux:table.cell>
                                    <flux:table.cell class="px-4 py-4 first:ps-4 last:pe-4">
                                        @if ($penduduk->rt?->rw)
                                            RW {{ $penduduk->rt->rw->nomor }} / RT {{ $penduduk->rt->nomor }}
                                        @else
                                            Belum ditentukan
                                        @endif
                                    </flux:table.cell>
                                    <flux:table.cell class="px-4 py-4 first:ps-4 last:pe-4">
                                        <flux:badge size="sm" :color="$penduduk->status->value === 'aktif' ? 'green' : 'zinc'">
                                            {{ $penduduk->status->label() }}
                                        </flux:badge>
                                    </flux:table.cell>
                                    <flux:table.cell align="end" class="px-4 py-4 first:ps-4 last:pe-4">
                                        <flux:dropdown position="bottom" align="end">
                                            <flux:button
                                                size="sm"
                                                variant="ghost"
                                                icon="ellipsis-vertical"
                                                aria-label="Tindakan untuk {{ $penduduk->nama }}"
                                                class="min-h-11 min-w-11"
                                            />
                                            <flux:menu>
                                                <flux:menu.item
                                                    :href="route('penduduk.show', $penduduk->id)"
                                                    icon="eye"
                                                >
                                                    Lihat detail
                                                </flux:menu.item>
                                                @can('update', $penduduk)
                                                    <flux:menu.item
                                                        icon="pencil-square"
                                                        wire:click="editPenduduk({{ $penduduk->id }})"
                                                    >
                                                        Ubah
                                                    </flux:menu.item>
                                                @endcan
                                                @can('delete', $penduduk)
                                                    <flux:menu.item
                                                        variant="danger"
                                                        icon="trash"
                                                        wire:click="requestDelete({{ $penduduk->id }})"
                                                    >
                                                        Hapus
                                                    </flux:menu.item>
                                                @endcan
                                            </flux:menu>
                                        </flux:dropdown>
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                </div>

                <div class="border-t border-zinc-200 px-4 py-4 dark:border-zinc-700 sm:px-6">
                    {{ $penduduks->links() }}
                </div>
            @endif
        </flux:card>
    </section>

    <flux:modal name="penduduk-form" wire:model.self="showForm" class="max-h-[90vh] max-w-5xl overflow-y-auto">
        <form wire:submit="save" class="space-y-6">
            <div class="space-y-1">
                <flux:heading level="2">{{ $editingPendudukId === null ? 'Tambah penduduk' : 'Ubah data penduduk' }}</flux:heading>
                <flux:text>Isi biodata sesuai dokumen kependudukan. NIK ditampilkan tersamar di daftar.</flux:text>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <flux:input wire:model="form.nik" label="NIK" inputmode="numeric" maxlength="16" />
                <flux:input wire:model="form.noKk" label="No. KK (opsional)" inputmode="numeric" maxlength="16" />
                <flux:input wire:model="form.nama" label="Nama lengkap" />
                <flux:select wire:model="form.jenisKelamin" label="Jenis kelamin">
                    <flux:select.option value="">Pilih jenis kelamin</flux:select.option>
                    @foreach ($jenisKelaminOptions as $jenisKelamin)
                        <flux:select.option value="{{ $jenisKelamin->value }}">{{ $jenisKelamin->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="form.tempatLahir" label="Tempat lahir" />
                <flux:input wire:model="form.tanggalLahir" type="date" label="Tanggal lahir" />
                <flux:input wire:model="form.agama" label="Agama (pilih atau isikan)" list="penduduk-agama-options" />
                <datalist id="penduduk-agama-options">
                    @foreach ($pilihanTetap['agama'] as $pilihan)
                        <option value="{{ $pilihan }}"></option>
                    @endforeach
                </datalist>
                <flux:input wire:model="form.pendidikan" label="Pendidikan (pilih atau isikan)" list="penduduk-pendidikan-options" />
                <datalist id="penduduk-pendidikan-options">
                    @foreach ($pilihanTetap['pendidikan'] as $pilihan)
                        <option value="{{ $pilihan }}"></option>
                    @endforeach
                </datalist>
                <flux:input wire:model="form.pekerjaan" label="Pekerjaan (pilih atau isikan)" list="penduduk-pekerjaan-options" />
                <datalist id="penduduk-pekerjaan-options">
                    @foreach ($pilihanTetap['pekerjaan'] as $pilihan)
                        <option value="{{ $pilihan }}"></option>
                    @endforeach
                </datalist>
                <flux:input wire:model="form.statusKawin" label="Status kawin (pilih atau isikan)" list="penduduk-status-kawin-options" />
                <datalist id="penduduk-status-kawin-options">
                    @foreach ($pilihanTetap['statusKawin'] as $pilihan)
                        <option value="{{ $pilihan }}"></option>
                    @endforeach
                </datalist>
                <flux:input wire:model="form.hubDgnKk" label="Hubungan dengan KK" />
                <flux:input wire:model="form.hubDgnKkUrutan" type="number" min="1" max="255" label="Urutan dalam KK" />
                <flux:select wire:model="form.wargaNegara" label="Warga negara">
                    <flux:select.option value="WNI">WNI</flux:select.option>
                    <flux:select.option value="WNA">WNA</flux:select.option>
                </flux:select>
                @if ($form->wargaNegara === 'WNA')
                    <flux:input wire:model="form.negaraNama" label="Nama negara" />
                    <flux:input wire:model="form.noPassport" label="Nomor paspor (opsional)" />
                    <flux:input wire:model="form.kitasKitap" label="KITAS/KITAP (opsional)" />
                @endif
            </div>

            <flux:textarea wire:model="form.alamat" label="Alamat" rows="3" />

            <div class="grid gap-4 sm:grid-cols-3">
                <flux:select wire:model.live="form.rwId" label="RW">
                    <flux:select.option value="">Belum ditentukan</flux:select.option>
                    @foreach ($wilayahOptions['rws'] as $rw)
                        <flux:select.option value="{{ $rw->id }}">RW {{ $rw->nomor }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="form.rtId" label="RT" :disabled="$form->rwId === null">
                    <flux:select.option value="">Belum ditentukan</flux:select.option>
                    @foreach ($wilayahOptions['rts'] as $rt)
                        <flux:select.option value="{{ $rt->id }}">RT {{ $rt->nomor }}{{ $rt->nama_daerah ? ' — '.$rt->nama_daerah : '' }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="form.status" label="Status">
                    @foreach ($statusOptions as $status)
                        <flux:select.option value="{{ $status->value }}">{{ $status->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                @if ($form->status === \App\Enums\StatusPenduduk::Meninggal->value)
                    <flux:input wire:model="form.tanggalMeninggal" type="date" label="Tanggal meninggal" />
                @endif
            </div>

            <div class="flex flex-col-reverse justify-end gap-3 sm:flex-row">
                <flux:modal.close>
                    <flux:button type="button" variant="ghost" wire:click="resetForm">Batal</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled">
                    {{ $editingPendudukId === null ? 'Simpan penduduk' : 'Simpan perubahan' }}
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="penduduk-delete" wire:model.self="showDeleteConfirmation" class="max-w-lg">
        <div class="space-y-5">
            <div class="space-y-1">
                <flux:heading level="2">Hapus data penduduk?</flux:heading>
                <flux:text>Data {{ $deletingPendudukName }} akan dihapus secara lunak. Penghapusan ditolak jika masih ada akun, penugasan aktif, atau surat terkait.</flux:text>
            </div>
            @error('penduduk')
                <flux:callout variant="danger">{{ $message }}</flux:callout>
            @enderror
            <div class="flex flex-col-reverse justify-end gap-3 sm:flex-row">
                <flux:modal.close>
                    <flux:button type="button" variant="ghost" wire:click="clearDeleteConfirmation">Batal</flux:button>
                </flux:modal.close>
                <flux:button variant="danger" wire:click="confirmDelete" wire:loading.attr="disabled">Hapus penduduk</flux:button>
            </div>
        </div>
    </flux:modal>
</div>