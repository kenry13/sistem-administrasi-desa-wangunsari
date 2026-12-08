<?php

declare(strict_types=1);

use App\Actions\Kepegawaian\AktifkanPegawai;
use App\Actions\Kepegawaian\BuatJabatan;
use App\Actions\Kepegawaian\BuatPegawai;
use App\Actions\Kepegawaian\HapusJabatan;
use App\Actions\Kepegawaian\HapusPegawai;
use App\Actions\Kepegawaian\NonaktifkanPegawai;
use App\Actions\Kepegawaian\UbahJabatan;
use App\Actions\Kepegawaian\UbahPegawai;
use App\Contracts\Kepegawaian\KepegawaianRepositoryInterface;
use App\DataTransferObjects\Kepegawaian\JabatanData;
use App\DataTransferObjects\Kepegawaian\PegawaiData;
use App\DataTransferObjects\Kepegawaian\PegawaiListFilter;
use App\Livewire\Forms\Kepegawaian\JabatanForm;
use App\Livewire\Forms\Kepegawaian\PegawaiForm;
use App\Models\Pegawai;
use App\Models\PegawaiJabatan;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Kepegawaian')] class extends Component {
    use WithPagination;

    public PegawaiForm $pegawaiForm;

    public JabatanForm $jabatanForm;

    public string $search = '';

    public string $jabatanFilter = '';

    public string $statusFilter = 'all';

    public string $pendudukSearch = '';

    public ?string $selectedPendudukLabel = null;

    public bool $selectedPendudukHasAccount = false;

    public string $accountNote = '';

    public ?int $editingPegawaiId = null;

    public ?int $editingJabatanId = null;

    public string $confirmationType = '';

    public ?int $confirmationId = null;

    public ?string $confirmationLabel = null;

    public bool $showPegawaiForm = false;

    public bool $showJabatanForm = false;

    public bool $showConfirmation = false;

    private KepegawaianRepositoryInterface $kepegawaian;

    public function boot(KepegawaianRepositoryInterface $kepegawaian): void
    {
        $this->kepegawaian = $kepegawaian;
    }

    public function mount(): void
    {
        $this->authorize('manageKepegawaian', User::class);
    }

    #[Computed]
    public function pegawaiRows(): LengthAwarePaginator
    {
        $isActive = match ($this->statusFilter) {
            'active' => true,
            'inactive' => false,
            default => null,
        };

        return $this->kepegawaian->paginatePegawais(new PegawaiListFilter(
            search: trim($this->search),
            jabatanId: $this->jabatanFilter !== '' ? (int) $this->jabatanFilter : null,
            isAktif: $isActive,
        ));
    }

    #[Computed]
    public function jabatanRows(): LengthAwarePaginator
    {
        return $this->kepegawaian->paginateJabatans(50);
    }

    #[Computed]
    public function activeKepalaDesaCount(): int
    {
        return $this->kepegawaian->countActiveKepalaDesa();
    }

    /** @return Collection<int, \App\Models\Penduduk> */
    #[Computed]
    public function pendudukMatches(): Collection
    {
        return $this->kepegawaian->searchPendudukPegawai(
            search: trim($this->pendudukSearch),
            exceptPegawaiId: $this->editingPegawaiId,
            selectedPendudukId: $this->pegawaiForm->pendudukId !== ''
                ? (int) $this->pegawaiForm->pendudukId
                : null,
        );
    }

    public function updatedSearch(): void
    {
        $this->resetPage('pegawaiPage');
    }

    public function updatedJabatanFilter(): void
    {
        $this->resetPage('pegawaiPage');
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage('pegawaiPage');
    }

    public function openCreatePegawai(): void
    {
        $this->authorize('manageKepegawaian', User::class);
        $this->resetPegawaiForm();
        $this->showPegawaiForm = true;
    }

    public function editPegawai(int $pegawaiId): void
    {
        $pegawai = $this->pegawaiRows->getCollection()->firstWhere('id', $pegawaiId);
        abort_unless($pegawai instanceof Pegawai, 404);

        $this->authorize('manageKepegawaian', User::class);
        $this->resetPegawaiForm();
        $this->editingPegawaiId = $pegawai->getKey();
        $this->pegawaiForm->fill([
            'pendudukId' => (string) $pegawai->penduduk_id,
            'jabatanId' => (string) $pegawai->jabatan_id,
            'nip' => $pegawai->nip,
            'isAktif' => $pegawai->is_aktif,
        ]);
        $this->selectedPendudukLabel = $pegawai->penduduk->nama;
        $this->selectedPendudukHasAccount = $pegawai->penduduk->user !== null;
        $this->pendudukSearch = '';
        unset($this->pendudukMatches);
        $this->showPegawaiForm = true;
    }

    public function selectPenduduk(int $pendudukId): void
    {
        $penduduk = $this->pendudukMatches->firstWhere('id', $pendudukId);
        abort_unless($penduduk !== null, 404);

        $this->pegawaiForm->pendudukId = (string) $penduduk->getKey();
        $this->selectedPendudukLabel = $penduduk->nama;
        $this->selectedPendudukHasAccount = (bool) $penduduk->user_exists;
        $this->accountNote = '';
        $this->pendudukSearch = '';
        unset($this->pendudukMatches);
    }

    public function savePegawai(BuatPegawai $buatPegawai, UbahPegawai $ubahPegawai): void
    {
        $this->authorize('manageKepegawaian', User::class);
        $validated = $this->pegawaiForm->validate(
            $this->pegawaiForm->rules(),
            [
                'pendudukId.required' => 'Pilih Penduduk terlebih dahulu.',
                'jabatanId.required' => 'Pilih jabatan pegawai.',
            ],
            ['pendudukId' => 'Penduduk', 'jabatanId' => 'jabatan'],
        );

        $nip = isset($validated['nip']) && trim($validated['nip']) !== ''
            ? trim($validated['nip'])
            : null;
        $data = new PegawaiData(
            pendudukId: (int) $validated['pendudukId'],
            jabatanId: (int) $validated['jabatanId'],
            nip: $nip,
            isAktif: (bool) $validated['isAktif'],
        );

        if ($this->editingPegawaiId === null) {
            $hasAccount = $buatPegawai->handle($this->actor(), $data);
            Flux::toast(variant: 'success', text: 'Pegawai berhasil ditambahkan.');
        } else {
            $hasAccount = $ubahPegawai->handle($this->actor(), $this->editingPegawaiId, $data);
            Flux::toast(variant: 'success', text: 'Data pegawai berhasil diperbarui.');
        }

        $this->accountNote = $data->isAktif && ! $hasAccount
            ? 'Penduduk ini belum punya akun, buat di menu Pengguna.'
            : '';
        $this->showPegawaiForm = false;
        $this->resetPegawaiForm(keepAccountNote: true);
        unset($this->pegawaiRows, $this->jabatanRows, $this->activeKepalaDesaCount);
    }

    public function activatePegawai(int $pegawaiId, AktifkanPegawai $aktifkan): void
    {
        $this->authorize('manageKepegawaian', User::class);
        $hasAccount = $aktifkan->handle($this->actor(), $pegawaiId);
        $this->accountNote = $hasAccount ? '' : 'Penduduk ini belum punya akun, buat di menu Pengguna.';
        Flux::toast(variant: 'success', text: 'Pegawai berhasil diaktifkan.');
        unset($this->pegawaiRows, $this->activeKepalaDesaCount);
    }

    public function requestDeactivatePegawai(int $pegawaiId): void
    {
        $pegawai = $this->pegawaiRows->getCollection()->firstWhere('id', $pegawaiId);
        abort_unless($pegawai instanceof Pegawai && $pegawai->is_aktif, 404);

        $this->authorize('manageKepegawaian', User::class);
        $this->confirmationType = 'deactivate-pegawai';
        $this->confirmationId = $pegawai->getKey();
        $this->confirmationLabel = $pegawai->penduduk->nama;
        $this->showConfirmation = true;
    }

    public function requestDeletePegawai(int $pegawaiId): void
    {
        $pegawai = $this->pegawaiRows->getCollection()->firstWhere('id', $pegawaiId);
        abort_unless($pegawai instanceof Pegawai, 404);

        $this->authorize('manageKepegawaian', User::class);
        $this->confirmationType = 'delete-pegawai';
        $this->confirmationId = $pegawai->getKey();
        $this->confirmationLabel = $pegawai->penduduk->nama;
        $this->showConfirmation = true;
    }

    public function openCreateJabatan(): void
    {
        $this->authorize('manageKepegawaian', User::class);
        $this->resetJabatanForm();
        $this->showJabatanForm = true;
    }

    public function editJabatan(int $jabatanId): void
    {
        $jabatan = $this->jabatanRows->getCollection()->firstWhere('id', $jabatanId);
        abort_unless($jabatan instanceof PegawaiJabatan, 404);

        $this->authorize('manageKepegawaian', User::class);
        $this->resetJabatanForm();
        $this->editingJabatanId = $jabatan->getKey();
        $this->jabatanForm->fill([
            'nama' => $jabatan->nama,
            'urutan' => (string) $jabatan->urutan,
            'isKepalaDesa' => $jabatan->is_kepala_desa,
            'menerimaSurat' => $jabatan->menerima_surat,
        ]);
        $this->showJabatanForm = true;
    }

    public function saveJabatan(BuatJabatan $buatJabatan, UbahJabatan $ubahJabatan): void
    {
        $this->authorize('manageKepegawaian', User::class);
        $validated = $this->jabatanForm->validate(
            $this->jabatanForm->rules(),
            ['nama.required' => 'Nama jabatan wajib diisi.'],
            ['nama' => 'nama jabatan', 'urutan' => 'urutan'],
        );

        $data = new JabatanData(
            nama: trim($validated['nama']),
            urutan: (int) $validated['urutan'],
            isKepalaDesa: (bool) $validated['isKepalaDesa'],
            menerimaSurat: (bool) $validated['menerimaSurat'],
        );

        if ($this->editingJabatanId === null) {
            $buatJabatan->handle($this->actor(), $data);
            Flux::toast(variant: 'success', text: 'Jabatan berhasil ditambahkan.');
        } else {
            $ubahJabatan->handle($this->actor(), $this->editingJabatanId, $data);
            Flux::toast(variant: 'success', text: 'Data jabatan berhasil diperbarui.');
        }

        $this->showJabatanForm = false;
        $this->resetJabatanForm();
        unset($this->jabatanRows, $this->activeKepalaDesaCount);
    }

    public function requestDeleteJabatan(int $jabatanId): void
    {
        $jabatan = $this->jabatanRows->getCollection()->firstWhere('id', $jabatanId);
        abort_unless($jabatan instanceof PegawaiJabatan, 404);

        $this->authorize('manageKepegawaian', User::class);
        $this->confirmationType = 'delete-jabatan';
        $this->confirmationId = $jabatan->getKey();
        $this->confirmationLabel = $jabatan->nama;
        $this->showConfirmation = true;
    }

    public function confirmAction(
        NonaktifkanPegawai $nonaktifkan,
        HapusPegawai $hapusPegawai,
        HapusJabatan $hapusJabatan,
    ): void {
        $this->authorize('manageKepegawaian', User::class);
        abort_unless($this->confirmationId !== null, 404);

        if ($this->confirmationType === 'deactivate-pegawai') {
            $nonaktifkan->handle($this->actor(), $this->confirmationId);
            Flux::toast(variant: 'success', text: 'Pegawai dinonaktifkan.');
        } elseif ($this->confirmationType === 'delete-pegawai') {
            $hapusPegawai->handle($this->actor(), $this->confirmationId);
            Flux::toast(variant: 'success', text: 'Data pegawai dihapus.');
        } elseif ($this->confirmationType === 'delete-jabatan') {
            $hapusJabatan->handle($this->actor(), $this->confirmationId);
            Flux::toast(variant: 'success', text: 'Jabatan berhasil dihapus.');
        } else {
            abort(404);
        }

        $this->clearConfirmation();
        unset($this->pegawaiRows, $this->jabatanRows, $this->activeKepalaDesaCount);
    }

    public function clearConfirmation(): void
    {
        $this->confirmationType = '';
        $this->confirmationId = null;
        $this->confirmationLabel = null;
        $this->showConfirmation = false;
    }

    public function render(): View
    {
        return $this->view([
            'pegawaiRows' => $this->pegawaiRows,
            'jabatanRows' => $this->jabatanRows,
            'activeKepalaDesaCount' => $this->activeKepalaDesaCount,
            'pendudukMatches' => $this->pendudukMatches,
        ]);
    }

    private function resetPegawaiForm(bool $keepAccountNote = false): void
    {
        $this->resetValidation();
        $this->pegawaiForm->reset();
        $this->editingPegawaiId = null;
        $this->pendudukSearch = '';
        $this->selectedPendudukLabel = null;
        $this->selectedPendudukHasAccount = false;

        if (! $keepAccountNote) {
            $this->accountNote = '';
        }
    }

    private function resetJabatanForm(): void
    {
        $this->resetValidation();
        $this->jabatanForm->reset();
        $this->editingJabatanId = null;
    }

    private function actor(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}; ?>

<section class="mx-auto w-full max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8" aria-labelledby="page-title">
    <header class="space-y-2">
        <flux:heading id="page-title" level="1">Kepegawaian Desa</flux:heading>
        <flux:text>Kelola jabatan dan pegawai desa.</flux:text>
    </header>

    @if ($activeKepalaDesaCount === 0)
        <flux:callout variant="warning" icon="exclamation-triangle">
            Belum ada Kepala Desa aktif. Perbarui jabatan atau status pegawai.
        </flux:callout>
    @elseif ($activeKepalaDesaCount > 1)
        <flux:callout variant="danger" icon="exclamation-triangle">
            Terdapat {{ $activeKepalaDesaCount }} pegawai aktif dengan jabatan Kepala Desa. Periksa data kepegawaian.
        </flux:callout>
    @endif

    @if ($accountNote !== '')
        <flux:callout variant="warning" icon="information-circle">{{ $accountNote }}</flux:callout>
    @endif

    <div class="grid gap-6 xl:grid-cols-2">
        <flux:card class="overflow-hidden p-0">
            <div class="space-y-4 border-b border-zinc-200 p-4 dark:border-zinc-700">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <flux:heading level="2">Pegawai</flux:heading>
                        <flux:text class="mt-1">Cari berdasarkan nama, NIK, atau NIP.</flux:text>
                    </div>
                    <flux:button variant="primary" icon="plus" wire:click="openCreatePegawai">Tambah Pegawai</flux:button>
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    <flux:input wire:model.live.debounce.300ms="search" label="Pencarian" placeholder="Nama, NIK, atau NIP" icon="magnifying-glass" />
                    <flux:select wire:model.live="jabatanFilter" label="Jabatan">
                        <flux:select.option value="">Semua jabatan</flux:select.option>
                        @foreach ($jabatanRows as $jabatan)
                            <flux:select.option value="{{ $jabatan->id }}">{{ $jabatan->nama }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:select wire:model.live="statusFilter" label="Status">
                        <flux:select.option value="all">Semua status</flux:select.option>
                        <flux:select.option value="active">Aktif</flux:select.option>
                        <flux:select.option value="inactive">Nonaktif</flux:select.option>
                    </flux:select>
                </div>
            </div>

            @if ($pegawaiRows->isEmpty())
                <div class="flex min-h-56 flex-col items-center justify-center gap-3 px-6 py-10 text-center">
                    <flux:icon icon="briefcase" class="size-10 text-zinc-400 dark:text-zinc-500" />
                    <div class="space-y-1">
                        <flux:heading level="3">Belum ada data pegawai</flux:heading>
                        <flux:text>Ubah filter atau tambahkan pegawai baru.</flux:text>
                    </div>
                </div>
            @else
                <flux:table :paginate="$pegawaiRows" container:class="min-w-0 overflow-x-auto" pagination:class="mt-3 px-4 pb-4">
                    <flux:table.columns>
                        <flux:table.column class="min-w-40 px-4 py-3">Nama / NIK</flux:table.column>
                        <flux:table.column class="min-w-32 px-4 py-3">Jabatan</flux:table.column>
                        <flux:table.column class="min-w-32 px-4 py-3">NIP</flux:table.column>
                        <flux:table.column class="min-w-24 px-4 py-3">Status</flux:table.column>
                        <flux:table.column align="end" class="min-w-20 px-4 py-3">Tindakan</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @foreach ($pegawaiRows as $pegawai)
                            <flux:table.row :key="$pegawai->id">
                                <flux:table.cell variant="strong" class="px-4 py-4">
                                    <div class="grid gap-1">
                                        <span>{{ $pegawai->penduduk->nama }}</span>
                                        <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ substr($pegawai->penduduk->nik, 0, 4).'••••••••'.substr($pegawai->penduduk->nik, -4) }}</span>
                                    </div>
                                </flux:table.cell>
                                <flux:table.cell class="px-4 py-4">{{ $pegawai->jabatan->nama }}</flux:table.cell>
                                <flux:table.cell class="px-4 py-4">{{ $pegawai->nip ?? '—' }}</flux:table.cell>
                                <flux:table.cell class="px-4 py-4">
                                    <flux:badge :color="$pegawai->is_aktif ? 'green' : 'zinc'" size="sm">{{ $pegawai->is_aktif ? 'Aktif' : 'Nonaktif' }}</flux:badge>
                                </flux:table.cell>
                                <flux:table.cell align="end" class="px-4 py-4">
                                    <flux:dropdown position="bottom" align="end">
                                        <flux:button size="sm" variant="ghost" icon="ellipsis-vertical" aria-label="Tindakan {{ $pegawai->penduduk->nama }}" class="min-h-11 min-w-11" />
                                        <flux:menu>
                                            <flux:menu.item icon="pencil-square" wire:click="editPegawai({{ $pegawai->id }})">Ubah</flux:menu.item>
                                            @if ($pegawai->is_aktif)
                                                <flux:menu.item variant="danger" icon="no-symbol" wire:click="requestDeactivatePegawai({{ $pegawai->id }})">Nonaktifkan</flux:menu.item>
                                            @else
                                                <flux:menu.item icon="check-circle" wire:click="activatePegawai({{ $pegawai->id }})">Aktifkan</flux:menu.item>
                                            @endif
                                            <flux:menu.item variant="danger" icon="trash" wire:click="requestDeletePegawai({{ $pegawai->id }})">Hapus</flux:menu.item>
                                        </flux:menu>
                                    </flux:dropdown>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            @endif
        </flux:card>

        <flux:card class="overflow-hidden p-0">
            <div class="flex flex-col gap-3 border-b border-zinc-200 p-4 dark:border-zinc-700 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <flux:heading level="2">Jabatan</flux:heading>
                    <flux:text class="mt-1">Hanya satu jabatan dapat ditandai sebagai Kepala Desa.</flux:text>
                </div>
                <flux:button variant="primary" icon="plus" wire:click="openCreateJabatan">Tambah Jabatan</flux:button>
            </div>

            @if ($jabatanRows->isEmpty())
                <div class="flex min-h-56 flex-col items-center justify-center gap-3 px-6 py-10 text-center">
                    <flux:icon icon="identification" class="size-10 text-zinc-400 dark:text-zinc-500" />
                    <div class="space-y-1">
                        <flux:heading level="3">Belum ada jabatan</flux:heading>
                        <flux:text>Tambahkan jabatan untuk mengelola pegawai.</flux:text>
                    </div>
                </div>
            @else
                <flux:table :paginate="$jabatanRows" container:class="min-w-0 overflow-x-auto" pagination:class="mt-3 px-4 pb-4">
                    <flux:table.columns>
                        <flux:table.column class="min-w-40 px-4 py-3">Nama jabatan</flux:table.column>
                        <flux:table.column class="min-w-20 px-4 py-3">Urutan</flux:table.column>
                        <flux:table.column class="min-w-28 px-4 py-3">Kepala Desa</flux:table.column>
                        <flux:table.column class="min-w-28 px-4 py-3">Menerima surat</flux:table.column>
                        <flux:table.column class="min-w-24 px-4 py-3">Pegawai</flux:table.column>
                        <flux:table.column align="end" class="min-w-20 px-4 py-3">Tindakan</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @foreach ($jabatanRows as $jabatan)
                            <flux:table.row :key="$jabatan->id">
                                <flux:table.cell variant="strong" class="px-4 py-4">{{ $jabatan->nama }}</flux:table.cell>
                                <flux:table.cell class="px-4 py-4">{{ $jabatan->urutan }}</flux:table.cell>
                                <flux:table.cell class="px-4 py-4">
                                    <flux:badge :color="$jabatan->is_kepala_desa ? 'emerald' : 'zinc'" size="sm">{{ $jabatan->is_kepala_desa ? 'Ya' : 'Tidak' }}</flux:badge>
                                </flux:table.cell>
                                <flux:table.cell class="px-4 py-4">{{ $jabatan->menerima_surat ? 'Ya' : 'Tidak' }}</flux:table.cell>
                                <flux:table.cell class="px-4 py-4">{{ $jabatan->pegawais_count }}</flux:table.cell>
                                <flux:table.cell align="end" class="px-4 py-4">
                                    <flux:dropdown position="bottom" align="end">
                                        <flux:button size="sm" variant="ghost" icon="ellipsis-vertical" aria-label="Tindakan jabatan {{ $jabatan->nama }}" class="min-h-11 min-w-11" />
                                        <flux:menu>
                                            <flux:menu.item icon="pencil-square" wire:click="editJabatan({{ $jabatan->id }})">Ubah</flux:menu.item>
                                            <flux:menu.item variant="danger" icon="trash" wire:click="requestDeleteJabatan({{ $jabatan->id }})">Hapus</flux:menu.item>
                                        </flux:menu>
                                    </flux:dropdown>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            @endif
        </flux:card>
    </div>

    <flux:modal name="pegawai-form" wire:model.self="showPegawaiForm" class="max-w-2xl">
        <form wire:submit="savePegawai" class="space-y-5">
            <div>
                <flux:heading size="lg">{{ $editingPegawaiId === null ? 'Tambah Pegawai' : 'Ubah Pegawai' }}</flux:heading>
                <flux:text class="mt-1">Pilih Penduduk, jabatan, dan status kepegawaian.</flux:text>
            </div>
            <flux:field>
                <flux:label>Cari Penduduk (nama/NIK)</flux:label>
                <flux:input wire:model.live.debounce.300ms="pendudukSearch" placeholder="Ketik nama atau NIK" icon="magnifying-glass" />
                <flux:error name="pegawaiForm.pendudukId" />
                @if ($pendudukMatches->isNotEmpty())
                    <div class="max-h-48 overflow-y-auto rounded-lg border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                        @foreach ($pendudukMatches as $penduduk)
                            <button type="button" wire:key="pegawai-penduduk-{{ $penduduk->id }}" wire:click="selectPenduduk({{ $penduduk->id }})" class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left text-sm hover:bg-emerald-50 dark:hover:bg-emerald-950/50">
                                <span>{{ $penduduk->nama }}</span>
                                <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ substr($penduduk->nik, 0, 4).'••••••••'.substr($penduduk->nik, -4) }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
                @if ($selectedPendudukLabel !== null)
                    <flux:text class="text-sm">Terpilih: {{ $selectedPendudukLabel }}</flux:text>
                @endif
                @if ($selectedPendudukLabel !== null && ! $selectedPendudukHasAccount)
                    <flux:text class="text-sm text-amber-700 dark:text-amber-300">Penduduk ini belum punya akun, buat di menu Pengguna.</flux:text>
                @endif
            </flux:field>
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:field>
                    <flux:label>Jabatan</flux:label>
                    <flux:select wire:model="pegawaiForm.jabatanId">
                        <flux:select.option value="">Pilih jabatan</flux:select.option>
                        @foreach ($jabatanRows as $jabatan)
                            <flux:select.option value="{{ $jabatan->id }}">{{ $jabatan->nama }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="pegawaiForm.jabatanId" />
                </flux:field>
                <flux:field>
                    <flux:label>NIP (opsional)</flux:label>
                    <flux:input wire:model="pegawaiForm.nip" maxlength="255" />
                    <flux:error name="pegawaiForm.nip" />
                </flux:field>
            </div>
            <flux:field>
                <flux:checkbox wire:model="pegawaiForm.isAktif" label="Pegawai aktif" />
                <flux:error name="pegawaiForm.isAktif" />
            </flux:field>
            <div class="flex justify-end gap-3">
                <flux:button type="button" variant="ghost" wire:click="$set('showPegawaiForm', false)">Batal</flux:button>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="savePegawai">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="jabatan-form" wire:model.self="showJabatanForm" class="max-w-lg">
        <form wire:submit="saveJabatan" class="space-y-5">
            <div>
                <flux:heading size="lg">{{ $editingJabatanId === null ? 'Tambah Jabatan' : 'Ubah Jabatan' }}</flux:heading>
                <flux:text class="mt-1">Penetapan Kepala Desa akan menghapus tanda dari jabatan sebelumnya.</flux:text>
            </div>
            <flux:field>
                <flux:label>Nama jabatan</flux:label>
                <flux:input wire:model="jabatanForm.nama" maxlength="255" />
                <flux:error name="jabatanForm.nama" />
            </flux:field>
            <flux:field>
                <flux:label>Urutan</flux:label>
                <flux:input wire:model="jabatanForm.urutan" type="number" min="1" />
                <flux:error name="jabatanForm.urutan" />
            </flux:field>
            <div class="space-y-3">
                <flux:checkbox wire:model="jabatanForm.isKepalaDesa" label="Jabatan Kepala Desa" />
                <flux:checkbox wire:model="jabatanForm.menerimaSurat" label="Menerima surat" />
            </div>
            <div class="flex justify-end gap-3">
                <flux:button type="button" variant="ghost" wire:click="$set('showJabatanForm', false)">Batal</flux:button>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveJabatan">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="pegawai-confirmation" wire:model.self="showConfirmation" class="max-w-lg">
        <div class="space-y-5">
            <div>
                <flux:heading size="lg">
                    {{ $confirmationType === 'deactivate-pegawai' ? 'Nonaktifkan pegawai?' : 'Hapus data?' }}
                </flux:heading>
                <flux:text class="mt-1">
                    @if ($confirmationType === 'delete-pegawai')
                        Data pegawai akan dihapus secara lunak dan tidak tampil dalam daftar.
                    @elseif ($confirmationType === 'delete-jabatan')
                        Jabatan hanya dapat dihapus jika belum pernah digunakan pegawai.
                    @else
                        Pegawai tidak lagi menerima role Pihak Desa jika tidak memiliki penugasan aktif lain.
                    @endif
                </flux:text>
                <flux:text class="mt-2 font-medium">{{ $confirmationLabel }}</flux:text>
            </div>
            <flux:error name="pegawai" />
            <flux:error name="jabatan" />
            <div class="flex justify-end gap-3">
                <flux:button type="button" variant="ghost" wire:click="clearConfirmation">Batal</flux:button>
                <flux:button variant="danger" icon="trash" wire:click="confirmAction" wire:loading.attr="disabled" wire:target="confirmAction">Konfirmasi</flux:button>
            </div>
        </div>
    </flux:modal>
</section>
