<?php

declare(strict_types=1);

use App\Actions\Wilayah\AkhiriKetuaRt;
use App\Actions\Wilayah\AkhiriKetuaRw;
use App\Actions\Wilayah\BuatRt;
use App\Actions\Wilayah\BuatRw;
use App\Actions\Wilayah\HapusRt;
use App\Actions\Wilayah\HapusRw;
use App\Actions\Wilayah\TetapkanKetuaRt;
use App\Actions\Wilayah\TetapkanKetuaRw;
use App\Actions\Wilayah\UbahRt;
use App\Actions\Wilayah\UbahRw;
use App\Contracts\Wilayah\WilayahRepositoryInterface;
use App\DataTransferObjects\Wilayah\KetuaData;
use App\DataTransferObjects\Wilayah\RtData;
use App\DataTransferObjects\Wilayah\WilayahListFilter;
use App\Livewire\Forms\Wilayah\KetuaForm;
use App\Livewire\Forms\Wilayah\RtForm;
use App\Livewire\Forms\Wilayah\RwForm;
use App\Models\KetuaRt;
use App\Models\KetuaRw;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\User;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Wilayah')] class extends Component {
    use WithPagination;

    public RwForm $rwForm;

    public RtForm $rtForm;

    public KetuaForm $ketuaRwForm;

    public KetuaForm $ketuaRtForm;

    public string $rwSearch = '';

    public string $rtSearch = '';

    public string $rwLeaderSearch = '';

    public string $rtLeaderSearch = '';

    public ?int $selectedRwId = null;

    public ?int $selectedRwNumber = null;

    public ?int $selectedRtId = null;

    public ?int $selectedRtNumber = null;

    public ?int $editingRwId = null;

    public ?int $editingRtId = null;

    public ?int $endingKetuaId = null;

    public string $endingType = '';

    public string $deletionType = '';

    public ?int $deletionId = null;

    public ?string $deletionLabel = null;

    public ?string $selectedRwLeaderLabel = null;

    public ?string $selectedRtLeaderLabel = null;

    public bool $selectedRwLeaderHasAccount = false;

    public bool $selectedRtLeaderHasAccount = false;

    public string $rwLeaderAccountNote = '';

    public string $rtLeaderAccountNote = '';

    public bool $showRwForm = false;

    public bool $showRtForm = false;

    public bool $showEndConfirmation = false;

    public bool $showDeleteConfirmation = false;

    private WilayahRepositoryInterface $wilayah;

    public function boot(WilayahRepositoryInterface $wilayah): void
    {
        $this->wilayah = $wilayah;
    }

    public function mount(): void
    {
        $this->authorize('manageWilayah', User::class);
    }

    #[Computed]
    public function rwRows(): LengthAwarePaginator
    {
        return $this->wilayah->paginateRws(new WilayahListFilter(search: trim($this->rwSearch)));
    }

    #[Computed]
    public function rtRows(): ?LengthAwarePaginator
    {
        if ($this->selectedRwId === null) {
            return null;
        }

        return $this->wilayah->paginateRts(
            $this->selectedRwId,
            new WilayahListFilter(search: trim($this->rtSearch)),
        );
    }

    #[Computed]
    public function ketuaRwRows(): ?LengthAwarePaginator
    {
        return $this->selectedRwId === null
            ? null
            : $this->wilayah->paginateKetuaRwHistory($this->selectedRwId, 5);
    }

    #[Computed]
    public function ketuaRtRows(): ?LengthAwarePaginator
    {
        return $this->selectedRtId === null
            ? null
            : $this->wilayah->paginateKetuaRtHistory($this->selectedRtId, 5);
    }

    /** @return Collection<int, \App\Models\Penduduk> */
    #[Computed]
    public function rwLeaderMatches(): Collection
    {
        if ($this->selectedRwId === null || trim($this->rwLeaderSearch) === '') {
            return collect();
        }

        return $this->wilayah->searchPendudukKetua(
            rtId: null,
            rwId: $this->selectedRwId,
            search: trim($this->rwLeaderSearch),
        );
    }

    /** @return Collection<int, \App\Models\Penduduk> */
    #[Computed]
    public function rtLeaderMatches(): Collection
    {
        if ($this->selectedRtId === null || trim($this->rtLeaderSearch) === '') {
            return collect();
        }

        return $this->wilayah->searchPendudukKetua(
            rtId: $this->selectedRtId,
            rwId: null,
            search: trim($this->rtLeaderSearch),
        );
    }

    public function updatedRwSearch(): void
    {
        $this->resetPage('rwPage');
    }

    public function updatedRtSearch(): void
    {
        $this->resetPage('rtPage');
    }

    public function selectRw(int $rwId): void
    {
        $rw = $this->rwRows->getCollection()->firstWhere('id', $rwId);
        abort_unless($rw instanceof Rw, 404);

        $this->selectedRwId = $rw->getKey();
        $this->selectedRwNumber = $rw->nomor;
        $this->selectedRtId = null;
        $this->selectedRtNumber = null;
        $this->rtSearch = '';
        $this->rwLeaderAccountNote = '';
        $this->resetPage('rtPage');
        $this->resetPage('ketuaRwPage');
        $this->resetPage('ketuaRtPage');
        unset($this->rtRows, $this->ketuaRwRows, $this->ketuaRtRows);
    }

    public function selectRt(int $rtId): void
    {
        $rt = $this->rtRows?->getCollection()->firstWhere('id', $rtId);
        abort_unless($rt instanceof Rt, 404);

        $this->selectedRtId = $rt->getKey();
        $this->selectedRtNumber = $rt->nomor;
        $this->rtLeaderAccountNote = '';
        $this->resetPage('ketuaRtPage');
        unset($this->ketuaRtRows);
    }

    public function openCreateRw(): void
    {
        $this->authorize('manageWilayah', User::class);
        $this->resetRwForm();
        $this->showRwForm = true;
    }

    public function editRw(int $rwId): void
    {
        $rw = $this->rwRows->getCollection()->firstWhere('id', $rwId);
        abort_unless($rw instanceof Rw, 404);

        $this->authorize('manageWilayah', User::class);
        $this->resetRwForm();
        $this->editingRwId = $rw->getKey();
        $this->rwForm->fill(['nomor' => (string) $rw->nomor]);
        $this->showRwForm = true;
    }

    public function saveRw(BuatRw $buatRw, UbahRw $ubahRw): void
    {
        $this->authorize('manageWilayah', User::class);
        $validated = $this->rwForm->validate(
            $this->rwForm->rules($this->editingRwId),
            ['nomor.unique' => 'Nomor RW tersebut sudah digunakan.'],
            ['nomor' => 'nomor RW'],
        );

        if ($this->editingRwId === null) {
            $rw = $buatRw->handle($this->actor(), (int) $validated['nomor']);
            Flux::toast(variant: 'success', text: 'RW berhasil ditambahkan.');
        } else {
            $rw = $ubahRw->handle($this->actor(), $this->editingRwId, (int) $validated['nomor']);
            Flux::toast(variant: 'success', text: 'Data RW berhasil diperbarui.');
        }

        if ($this->selectedRwId === $rw->getKey()) {
            $this->selectedRwNumber = $rw->nomor;
        }

        $this->showRwForm = false;
        $this->resetRwForm();
        unset($this->rwRows);
    }

    public function openCreateRt(): void
    {
        $this->authorize('manageWilayah', User::class);
        abort_unless($this->selectedRwId !== null, 404);

        $this->resetRtForm();
        $this->rtForm->rwId = (string) $this->selectedRwId;
        $this->showRtForm = true;
    }

    public function editRt(int $rtId): void
    {
        $rt = $this->rtRows?->getCollection()->firstWhere('id', $rtId);
        abort_unless($rt instanceof Rt, 404);

        $this->authorize('manageWilayah', User::class);
        $this->resetRtForm();
        $this->editingRtId = $rt->getKey();
        $this->rtForm->fill([
            'rwId' => (string) $rt->rw_id,
            'nomor' => (string) $rt->nomor,
            'namaDaerah' => $rt->nama_daerah,
        ]);
        $this->showRtForm = true;
    }

    public function saveRt(BuatRt $buatRt, UbahRt $ubahRt): void
    {
        $this->authorize('manageWilayah', User::class);
        $validated = $this->rtForm->validate(
            $this->rtForm->rules($this->editingRtId),
            ['nomor.unique' => 'Nomor RT tersebut sudah digunakan di RW ini.'],
            ['nomor' => 'nomor RT', 'rwId' => 'RW'],
        );

        $data = new RtData(
            rwId: (int) $validated['rwId'],
            nomor: (int) $validated['nomor'],
            namaDaerah: isset($validated['namaDaerah']) && trim($validated['namaDaerah']) !== ''
                ? trim($validated['namaDaerah'])
                : null,
        );

        if ($this->editingRtId === null) {
            $buatRt->handle($this->actor(), $data);
            Flux::toast(variant: 'success', text: 'RT berhasil ditambahkan.');
        } else {
            $ubahRt->handle($this->actor(), $this->editingRtId, $data);
            Flux::toast(variant: 'success', text: 'Data RT berhasil diperbarui.');
        }

        $this->showRtForm = false;
        $this->resetRtForm();
        unset($this->rtRows, $this->ketuaRwRows);
    }

    public function selectRwLeaderPenduduk(int $pendudukId): void
    {
        $penduduk = $this->rwLeaderMatches->firstWhere('id', $pendudukId);
        abort_unless($penduduk !== null, 404);

        $this->ketuaRwForm->pendudukId = (string) $penduduk->getKey();
        $this->selectedRwLeaderLabel = $penduduk->nama;
        $this->selectedRwLeaderHasAccount = (bool) $penduduk->user_exists;
        $this->rwLeaderSearch = '';
        unset($this->rwLeaderMatches);
    }

    public function selectRtLeaderPenduduk(int $pendudukId): void
    {
        $penduduk = $this->rtLeaderMatches->firstWhere('id', $pendudukId);
        abort_unless($penduduk !== null, 404);

        $this->ketuaRtForm->pendudukId = (string) $penduduk->getKey();
        $this->selectedRtLeaderLabel = $penduduk->nama;
        $this->selectedRtLeaderHasAccount = (bool) $penduduk->user_exists;
        $this->rtLeaderSearch = '';
        unset($this->rtLeaderMatches);
    }

    public function assignRwLeader(TetapkanKetuaRw $tetapkan): void
    {
        $this->authorize('manageWilayah', User::class);
        abort_unless($this->selectedRwId !== null, 404);
        $validated = $this->ketuaRwForm->validate($this->ketuaRwForm->assignmentRules());

        $hasAccount = $tetapkan->handle($this->actor(), new KetuaData(
            unitId: $this->selectedRwId,
            pendudukId: (int) $validated['pendudukId'],
            mulai: CarbonImmutable::parse($validated['mulai']),
        ));

        $this->rwLeaderAccountNote = $hasAccount ? '' : 'Penduduk ini belum punya akun, buat di menu Pengguna.';
        $this->resetRwLeaderForm(clearNote: false);
        Flux::toast(variant: 'success', text: 'Ketua RW berhasil ditetapkan.');
        unset($this->rwRows, $this->ketuaRwRows);
    }

    public function assignRtLeader(TetapkanKetuaRt $tetapkan): void
    {
        $this->authorize('manageWilayah', User::class);
        abort_unless($this->selectedRtId !== null, 404);
        $validated = $this->ketuaRtForm->validate($this->ketuaRtForm->assignmentRules());

        $hasAccount = $tetapkan->handle($this->actor(), new KetuaData(
            unitId: $this->selectedRtId,
            pendudukId: (int) $validated['pendudukId'],
            mulai: CarbonImmutable::parse($validated['mulai']),
        ));

        $this->rtLeaderAccountNote = $hasAccount ? '' : 'Penduduk ini belum punya akun, buat di menu Pengguna.';
        $this->resetRtLeaderForm(clearNote: false);
        Flux::toast(variant: 'success', text: 'Ketua RT berhasil ditetapkan.');
        unset($this->rtRows, $this->ketuaRtRows);
    }

    public function requestEndKetuaRw(int $ketuaId): void
    {
        $ketua = $this->ketuaRwRows?->getCollection()->firstWhere('id', $ketuaId);
        abort_unless($ketua instanceof KetuaRw && $ketua->is_aktif, 404);

        $this->authorize('manageWilayah', User::class);
        $this->endingType = 'rw';
        $this->endingKetuaId = $ketua->getKey();
        $this->ketuaRwForm->selesai = today()->toDateString();
        $this->showEndConfirmation = true;
    }

    public function requestEndKetuaRt(int $ketuaId): void
    {
        $ketua = $this->ketuaRtRows?->getCollection()->firstWhere('id', $ketuaId);
        abort_unless($ketua instanceof KetuaRt && $ketua->is_aktif, 404);

        $this->authorize('manageWilayah', User::class);
        $this->endingType = 'rt';
        $this->endingKetuaId = $ketua->getKey();
        $this->ketuaRtForm->selesai = today()->toDateString();
        $this->showEndConfirmation = true;
    }

    public function confirmEndKetua(AkhiriKetuaRw $akhiriRw, AkhiriKetuaRt $akhiriRt): void
    {
        $this->authorize('manageWilayah', User::class);
        abort_unless($this->endingKetuaId !== null, 404);

        if ($this->endingType === 'rw') {
            $validated = $this->ketuaRwForm->validate($this->ketuaRwForm->endingRules());
            $akhiriRw->handle($this->actor(), $this->endingKetuaId, CarbonImmutable::parse($validated['selesai']));
            unset($this->ketuaRwRows);
        } elseif ($this->endingType === 'rt') {
            $validated = $this->ketuaRtForm->validate($this->ketuaRtForm->endingRules());
            $akhiriRt->handle($this->actor(), $this->endingKetuaId, CarbonImmutable::parse($validated['selesai']));
            unset($this->ketuaRtRows);
        } else {
            abort(404);
        }

        $this->clearEndConfirmation();
        Flux::toast(variant: 'success', text: 'Masa jabatan ketua berhasil diakhiri.');
    }

    public function requestDeleteRw(int $rwId): void
    {
        $rw = $this->rwRows->getCollection()->firstWhere('id', $rwId);
        abort_unless($rw instanceof Rw, 404);

        $this->authorize('manageWilayah', User::class);
        $this->deletionType = 'rw';
        $this->deletionId = $rw->getKey();
        $this->deletionLabel = 'RW '.$rw->nomor;
        $this->showDeleteConfirmation = true;
    }

    public function requestDeleteRt(int $rtId): void
    {
        $rt = $this->rtRows?->getCollection()->firstWhere('id', $rtId);
        abort_unless($rt instanceof Rt, 404);

        $this->authorize('manageWilayah', User::class);
        $this->deletionType = 'rt';
        $this->deletionId = $rt->getKey();
        $this->deletionLabel = 'RT '.$rt->nomor.' / RW '.$rt->rw_id;
        $this->showDeleteConfirmation = true;
    }

    public function confirmDeletion(HapusRw $hapusRw, HapusRt $hapusRt): void
    {
        $this->authorize('manageWilayah', User::class);
        abort_unless($this->deletionId !== null, 404);

        if ($this->deletionType === 'rw') {
            $hapusRw->handle($this->actor(), $this->deletionId);

            if ($this->selectedRwId === $this->deletionId) {
                $this->selectedRwId = null;
                $this->selectedRwNumber = null;
                $this->selectedRtId = null;
                $this->selectedRtNumber = null;
            }
        } elseif ($this->deletionType === 'rt') {
            $hapusRt->handle($this->actor(), $this->deletionId);

            if ($this->selectedRtId === $this->deletionId) {
                $this->selectedRtId = null;
                $this->selectedRtNumber = null;
            }
        } else {
            abort(404);
        }

        $this->clearDeleteConfirmation();
        Flux::toast(variant: 'success', text: 'Wilayah berhasil dihapus.');
        unset($this->rwRows, $this->rtRows, $this->ketuaRwRows, $this->ketuaRtRows);
    }

    public function clearEndConfirmation(): void
    {
        $this->endingKetuaId = null;
        $this->endingType = '';
        $this->showEndConfirmation = false;
        $this->ketuaRwForm->selesai = '';
        $this->ketuaRtForm->selesai = '';
    }

    public function clearDeleteConfirmation(): void
    {
        $this->deletionType = '';
        $this->deletionId = null;
        $this->deletionLabel = null;
        $this->showDeleteConfirmation = false;
    }

    public function render(): View
    {
        return $this->view([
            'rwRows' => $this->rwRows,
            'rtRows' => $this->rtRows,
            'ketuaRwRows' => $this->ketuaRwRows,
            'ketuaRtRows' => $this->ketuaRtRows,
            'rwLeaderMatches' => $this->rwLeaderMatches,
            'rtLeaderMatches' => $this->rtLeaderMatches,
        ]);
    }

    private function resetRwForm(): void
    {
        $this->resetValidation();
        $this->rwForm->reset();
        $this->editingRwId = null;
    }

    private function resetRtForm(): void
    {
        $this->resetValidation();
        $this->rtForm->reset();
        $this->editingRtId = null;
    }

    private function resetRwLeaderForm(bool $clearNote = true): void
    {
        $this->resetValidation();
        $this->ketuaRwForm->reset();
        $this->rwLeaderSearch = '';
        $this->selectedRwLeaderLabel = null;
        $this->selectedRwLeaderHasAccount = false;

        if ($clearNote) {
            $this->rwLeaderAccountNote = '';
        }
    }

    private function resetRtLeaderForm(bool $clearNote = true): void
    {
        $this->resetValidation();
        $this->ketuaRtForm->reset();
        $this->rtLeaderSearch = '';
        $this->selectedRtLeaderLabel = null;
        $this->selectedRtLeaderHasAccount = false;

        if ($clearNote) {
            $this->rtLeaderAccountNote = '';
        }
    }

    private function actor(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}; ?>

<section class="mx-auto w-full max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8" aria-labelledby="page-title">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="space-y-2">
            <flux:heading id="page-title" level="1">Wilayah RT/RW</flux:heading>
            <flux:text>Kelola wilayah, ketua, dan riwayat masa jabatan.</flux:text>
        </div>

        <flux:button variant="primary" icon="plus" wire:click="openCreateRw">
            Tambah RW
        </flux:button>
    </header>

    <div class="grid gap-6 xl:grid-cols-2">
        <x-table-card :paginator="$rwRows">
            <x-slot:header>
                <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <flux:heading level="2">Daftar RW</flux:heading>
                    <flux:text class="mt-1">Pilih RW untuk melihat RT dan ketuanya.</flux:text>
                </div>
                <flux:input
                    wire:model.live.debounce.300ms="rwSearch"
                    label="Cari nomor RW"
                    placeholder="Nomor RW"
                    icon="magnifying-glass"
                    class="sm:max-w-56"
                />
                </div>
            </x-slot:header>

            @if ($rwRows->isEmpty())
                <div class="flex min-h-56 flex-col items-center justify-center gap-3 px-6 py-10 text-center">
                    <flux:icon icon="map" class="size-10 text-zinc-400 dark:text-zinc-500" />
                    <div class="space-y-1">
                        <flux:heading level="3">Belum ada data RW</flux:heading>
                        <flux:text>Tambahkan RW untuk mulai mengelola wilayah.</flux:text>
                    </div>
                </div>
            @else
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column class="min-w-20 px-4 py-3">RW</flux:table.column>
                        <flux:table.column class="min-w-24 px-4 py-3">Jumlah RT</flux:table.column>
                        <flux:table.column class="min-w-36 px-4 py-3">Penduduk</flux:table.column>
                        <flux:table.column class="min-w-40 px-4 py-3">Ketua aktif</flux:table.column>
                        <flux:table.column align="end" class="min-w-20 px-4 py-3">Tindakan</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @foreach ($rwRows as $rw)
                            <flux:table.row :key="$rw->id" class="{{ $selectedRwId === $rw->id ? 'bg-emerald-50 dark:bg-emerald-950/30' : '' }}">
                                <flux:table.cell variant="strong" class="px-4 py-4">
                                    <button type="button" class="text-emerald-700 hover:underline dark:text-emerald-300" wire:click="selectRw({{ $rw->id }})">
                                        RW {{ $rw->nomor }}
                                    </button>
                                </flux:table.cell>
                                <flux:table.cell class="px-4 py-4">{{ $rw->rts_count }}</flux:table.cell>
                                <flux:table.cell class="px-4 py-4">{{ $rw->penduduks_count ?? 0 }}</flux:table.cell>
                                <flux:table.cell class="px-4 py-4">
                                    @php($ketuaRwNama = $rw->ketuaRws->first()?->penduduk?->nama ?? 'Belum ditetapkan')
                                    <span class="block max-w-48 truncate" title="{{ $ketuaRwNama }}">{{ $ketuaRwNama }}</span>
                                </flux:table.cell>
                                <flux:table.cell align="end" class="px-4 py-4">
                                    <flux:dropdown position="bottom" align="end">
                                        <flux:button size="sm" variant="ghost" icon="ellipsis-vertical" aria-label="Tindakan RW {{ $rw->nomor }}" class="min-h-11 min-w-11" />
                                        <flux:menu>
                                            <flux:menu.item icon="eye" wire:click="selectRw({{ $rw->id }})">Lihat RT</flux:menu.item>
                                            <flux:menu.item icon="pencil-square" wire:click="editRw({{ $rw->id }})">Ubah</flux:menu.item>
                                            <flux:menu.item variant="danger" icon="trash" wire:click="requestDeleteRw({{ $rw->id }})">Hapus</flux:menu.item>
                                        </flux:menu>
                                    </flux:dropdown>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            @endif
        </x-table-card>

        <div class="space-y-6">
            @if ($selectedRwId === null)
                <flux:card class="flex min-h-64 flex-col items-center justify-center gap-3 text-center">
                    <flux:icon icon="cursor-arrow-rays" class="size-10 text-zinc-400 dark:text-zinc-500" />
                    <div class="space-y-1">
                        <flux:heading level="2">Pilih RW</flux:heading>
                        <flux:text>Daftar RT dan riwayat ketua akan tampil di sini.</flux:text>
                    </div>
                </flux:card>
            @else
                <x-table-card :paginator="$rtRows">
                    <x-slot:header>
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <flux:heading level="2">RT di RW {{ $selectedRwNumber }}</flux:heading>
                            <flux:text class="mt-1">RW tidak dapat diubah saat mengedit RT.</flux:text>
                        </div>
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                            <flux:input wire:model.live.debounce.300ms="rtSearch" label="Cari RT" placeholder="Nomor atau daerah" icon="magnifying-glass" />
                            <flux:button variant="primary" icon="plus" wire:click="openCreateRt">Tambah RT</flux:button>
                        </div>
                        </div>
                    </x-slot:header>

                    @if ($rtRows === null || $rtRows->isEmpty())
                        <div class="flex min-h-48 flex-col items-center justify-center gap-3 px-6 py-8 text-center">
                            <flux:icon icon="map-pin" class="size-9 text-zinc-400 dark:text-zinc-500" />
                            <div class="space-y-1">
                                <flux:heading level="3">Belum ada RT di RW ini</flux:heading>
                                <flux:text>Tambahkan RT atau ubah pencarian.</flux:text>
                            </div>
                        </div>
                    @else
                        <flux:table>
                            <flux:table.columns>
                                <flux:table.column class="min-w-20 px-4 py-3">RT</flux:table.column>
                                <flux:table.column class="min-w-36 px-4 py-3">Nama daerah</flux:table.column>
                                <flux:table.column class="min-w-28 px-4 py-3">Penduduk</flux:table.column>
                                <flux:table.column class="min-w-40 px-4 py-3">Ketua aktif</flux:table.column>
                                <flux:table.column align="end" class="min-w-20 px-4 py-3">Tindakan</flux:table.column>
                            </flux:table.columns>
                            <flux:table.rows>
                                @foreach ($rtRows as $rt)
                                    <flux:table.row :key="$rt->id" class="{{ $selectedRtId === $rt->id ? 'bg-emerald-50 dark:bg-emerald-950/30' : '' }}">
                                        <flux:table.cell variant="strong" class="px-4 py-4">
                                            RT {{ $rt->nomor }}
                                        </flux:table.cell>
                                        <flux:table.cell class="px-4 py-4">{{ $rt->nama_daerah ?? '—' }}</flux:table.cell>
                                        <flux:table.cell class="px-4 py-4">{{ $rt->penduduks_count }}</flux:table.cell>
                                        <flux:table.cell class="px-4 py-4">
                                            @php($ketuaRtNama = $rt->ketuaRts->first()?->penduduk?->nama ?? 'Belum ditetapkan')
                                            <span class="block max-w-48 truncate" title="{{ $ketuaRtNama }}">{{ $ketuaRtNama }}</span>
                                        </flux:table.cell>
                                        <flux:table.cell align="end" class="px-4 py-4">
                                            <flux:dropdown position="bottom" align="end">
                                                <flux:button size="sm" variant="ghost" icon="ellipsis-vertical" aria-label="Tindakan RT {{ $rt->nomor }}" class="min-h-11 min-w-11" />
                                                <flux:menu>
                                                    <flux:menu.item icon="user-group" wire:click="selectRt({{ $rt->id }})">Kelola ketua</flux:menu.item>
                                                    <flux:menu.item icon="pencil-square" wire:click="editRt({{ $rt->id }})">Ubah</flux:menu.item>
                                                    <flux:menu.item variant="danger" icon="trash" wire:click="requestDeleteRt({{ $rt->id }})">Hapus</flux:menu.item>
                                                </flux:menu>
                                            </flux:dropdown>
                                        </flux:table.cell>
                                    </flux:table.row>
                                @endforeach
                            </flux:table.rows>
                        </flux:table>
                    @endif
                </x-table-card>

                <flux:card class="space-y-5">
                    <div>
                        <flux:heading level="2">Ketua RW {{ $selectedRwNumber }}</flux:heading>
                        <flux:text class="mt-1">Calon ketua harus Penduduk aktif di wilayah RW ini.</flux:text>
                    </div>

                    @if ($rwLeaderAccountNote !== '')
                        <flux:callout variant="warning" icon="information-circle">{{ $rwLeaderAccountNote }}</flux:callout>
                    @endif
                    @if ($selectedRwLeaderLabel !== null && ! $selectedRwLeaderHasAccount)
                        <flux:text class="text-amber-700 dark:text-amber-300">Penduduk ini belum punya akun, buat di menu Pengguna.</flux:text>
                    @endif

                    <form wire:submit="assignRwLeader" class="grid gap-4 sm:grid-cols-2">
                        <flux:field class="sm:col-span-2">
                            <flux:label>Cari Penduduk (nama/NIK)</flux:label>
                            <flux:input wire:model.live.debounce.300ms="rwLeaderSearch" placeholder="Ketik nama atau NIK" icon="magnifying-glass" />
                            <flux:error name="ketuaRwForm.pendudukId" />
                            @if ($rwLeaderMatches->isNotEmpty())
                                <div class="max-h-48 overflow-y-auto rounded-lg border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                                    @foreach ($rwLeaderMatches as $penduduk)
                                        <button type="button" wire:key="rw-leader-{{ $penduduk->id }}" wire:click="selectRwLeaderPenduduk({{ $penduduk->id }})" class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left text-sm hover:bg-emerald-50 dark:hover:bg-emerald-950/50">
                                            <span>{{ $penduduk->nama }}</span>
                                            <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ substr($penduduk->nik, 0, 4).'••••••••'.substr($penduduk->nik, -4) }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                            @if ($selectedRwLeaderLabel !== null)
                                <flux:text class="text-sm">Terpilih: {{ $selectedRwLeaderLabel }}</flux:text>
                            @endif
                        </flux:field>
                        <flux:field>
                            <flux:label>Tanggal mulai</flux:label>
                            <flux:input wire:model="ketuaRwForm.mulai" type="date" />
                            <flux:error name="ketuaRwForm.mulai" />
                        </flux:field>
                        <div class="flex items-end">
                            <flux:button type="submit" variant="primary" icon="user-plus" class="w-full" wire:loading.attr="disabled" wire:target="assignRwLeader">
                                Tetapkan Ketua RW
                            </flux:button>
                        </div>
                    </form>

                    <div class="space-y-3">
                        <flux:heading level="3">Riwayat Ketua RW</flux:heading>
                        @if ($ketuaRwRows === null || $ketuaRwRows->isEmpty())
                            <flux:text>Belum ada riwayat ketua.</flux:text>
                        @else
                            <x-table-card :card="false" :paginator="$ketuaRwRows">
                                <flux:table>
                                <flux:table.columns>
                                    <flux:table.column class="min-w-40 px-4 py-3">Nama</flux:table.column>
                                    <flux:table.column class="min-w-28 px-4 py-3">Mulai</flux:table.column>
                                    <flux:table.column class="min-w-28 px-4 py-3">Selesai</flux:table.column>
                                    <flux:table.column class="min-w-24 px-4 py-3">Status</flux:table.column>
                                    <flux:table.column align="end" class="min-w-20 px-4 py-3">Tindakan</flux:table.column>
                                </flux:table.columns>
                                <flux:table.rows>
                                    @foreach ($ketuaRwRows as $ketua)
                                        <flux:table.row :key="$ketua->id">
                                            <flux:table.cell class="px-4 py-4">{{ $ketua->penduduk->nama }}</flux:table.cell>
                                            <flux:table.cell class="px-4 py-4">{{ $ketua->mulai?->format('d-m-Y') ?? '—' }}</flux:table.cell>
                                            <flux:table.cell class="px-4 py-4">{{ $ketua->selesai?->format('d-m-Y') ?? '—' }}</flux:table.cell>
                                            <flux:table.cell class="px-4 py-4">
                                                <flux:badge :color="$ketua->is_aktif ? 'green' : 'zinc'" size="sm">{{ $ketua->is_aktif ? 'Aktif' : 'Selesai' }}</flux:badge>
                                            </flux:table.cell>
                                            <flux:table.cell align="end" class="px-4 py-4">
                                                @if ($ketua->is_aktif)
                                                    <flux:button size="sm" variant="ghost" icon="calendar-days" wire:click="requestEndKetuaRw({{ $ketua->id }})">Akhiri</flux:button>
                                                @endif
                                            </flux:table.cell>
                                        </flux:table.row>
                                    @endforeach
                                </flux:table.rows>
                                </flux:table>
                            </x-table-card>
                        @endif
                    </div>
                </flux:card>
            @endif

            @if ($selectedRtId !== null)
                <flux:card class="space-y-5">
                    <div>
                        <flux:heading level="2">Ketua RT {{ $selectedRtNumber }} / RW {{ $selectedRwNumber }}</flux:heading>
                        <flux:text class="mt-1">Calon ketua harus Penduduk aktif yang tinggal di RT ini.</flux:text>
                    </div>

                    @if ($rtLeaderAccountNote !== '')
                        <flux:callout variant="warning" icon="information-circle">{{ $rtLeaderAccountNote }}</flux:callout>
                    @endif
                    @if ($selectedRtLeaderLabel !== null && ! $selectedRtLeaderHasAccount)
                        <flux:text class="text-amber-700 dark:text-amber-300">Penduduk ini belum punya akun, buat di menu Pengguna.</flux:text>
                    @endif

                    <form wire:submit="assignRtLeader" class="grid gap-4 sm:grid-cols-2">
                        <flux:field class="sm:col-span-2">
                            <flux:label>Cari Penduduk (nama/NIK)</flux:label>
                            <flux:input wire:model.live.debounce.300ms="rtLeaderSearch" placeholder="Ketik nama atau NIK" icon="magnifying-glass" />
                            <flux:error name="ketuaRtForm.pendudukId" />
                            @if ($rtLeaderMatches->isNotEmpty())
                                <div class="max-h-48 overflow-y-auto rounded-lg border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                                    @foreach ($rtLeaderMatches as $penduduk)
                                        <button type="button" wire:key="rt-leader-{{ $penduduk->id }}" wire:click="selectRtLeaderPenduduk({{ $penduduk->id }})" class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left text-sm hover:bg-emerald-50 dark:hover:bg-emerald-950/50">
                                            <span>{{ $penduduk->nama }}</span>
                                            <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ substr($penduduk->nik, 0, 4).'••••••••'.substr($penduduk->nik, -4) }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                            @if ($selectedRtLeaderLabel !== null)
                                <flux:text class="text-sm">Terpilih: {{ $selectedRtLeaderLabel }}</flux:text>
                            @endif
                        </flux:field>
                        <flux:field>
                            <flux:label>Tanggal mulai</flux:label>
                            <flux:input wire:model="ketuaRtForm.mulai" type="date" />
                            <flux:error name="ketuaRtForm.mulai" />
                        </flux:field>
                        <div class="flex items-end">
                            <flux:button type="submit" variant="primary" icon="user-plus" class="w-full" wire:loading.attr="disabled" wire:target="assignRtLeader">
                                Tetapkan Ketua RT
                            </flux:button>
                        </div>
                    </form>

                    <div class="space-y-3">
                        <flux:heading level="3">Riwayat Ketua RT</flux:heading>
                        @if ($ketuaRtRows === null || $ketuaRtRows->isEmpty())
                            <flux:text>Belum ada riwayat ketua.</flux:text>
                        @else
                            <x-table-card :card="false" :paginator="$ketuaRtRows">
                                <flux:table>
                                <flux:table.columns>
                                    <flux:table.column class="min-w-40 px-4 py-3">Nama</flux:table.column>
                                    <flux:table.column class="min-w-28 px-4 py-3">Mulai</flux:table.column>
                                    <flux:table.column class="min-w-28 px-4 py-3">Selesai</flux:table.column>
                                    <flux:table.column class="min-w-24 px-4 py-3">Status</flux:table.column>
                                    <flux:table.column align="end" class="min-w-20 px-4 py-3">Tindakan</flux:table.column>
                                </flux:table.columns>
                                <flux:table.rows>
                                    @foreach ($ketuaRtRows as $ketua)
                                        <flux:table.row :key="$ketua->id">
                                            <flux:table.cell class="px-4 py-4">{{ $ketua->penduduk->nama }}</flux:table.cell>
                                            <flux:table.cell class="px-4 py-4">{{ $ketua->mulai?->format('d-m-Y') ?? '—' }}</flux:table.cell>
                                            <flux:table.cell class="px-4 py-4">{{ $ketua->selesai?->format('d-m-Y') ?? '—' }}</flux:table.cell>
                                            <flux:table.cell class="px-4 py-4">
                                                <flux:badge :color="$ketua->is_aktif ? 'green' : 'zinc'" size="sm">{{ $ketua->is_aktif ? 'Aktif' : 'Selesai' }}</flux:badge>
                                            </flux:table.cell>
                                            <flux:table.cell align="end" class="px-4 py-4">
                                                @if ($ketua->is_aktif)
                                                    <flux:button size="sm" variant="ghost" icon="calendar-days" wire:click="requestEndKetuaRt({{ $ketua->id }})">Akhiri</flux:button>
                                                @endif
                                            </flux:table.cell>
                                        </flux:table.row>
                                    @endforeach
                                </flux:table.rows>
                                </flux:table>
                            </x-table-card>
                        @endif
                    </div>
                </flux:card>
            @endif
        </div>
    </div>

    <flux:modal name="rw-form" wire:model.self="showRwForm" class="max-w-lg">
        <form wire:submit="saveRw" class="space-y-5">
            <div>
                <flux:heading size="lg">{{ $editingRwId === null ? 'Tambah RW' : 'Ubah RW' }}</flux:heading>
                <flux:text class="mt-1">Nomor RW harus unik.</flux:text>
            </div>
            <flux:field>
                <flux:label>Nomor RW</flux:label>
                <flux:input wire:model="rwForm.nomor" type="number" min="1" max="32767" />
                <flux:error name="rwForm.nomor" />
            </flux:field>
            <div class="flex justify-end gap-3">
                <flux:button type="button" variant="ghost" wire:click="$set('showRwForm', false)">Batal</flux:button>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveRw">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="rt-form" wire:model.self="showRtForm" class="max-w-lg">
        <form wire:submit="saveRt" class="space-y-5">
            <div>
                <flux:heading size="lg">{{ $editingRtId === null ? 'Tambah RT' : 'Ubah RT' }}</flux:heading>
                <flux:text class="mt-1">Nomor RT unik di dalam RW. RW tidak dapat diubah setelah RT dibuat.</flux:text>
            </div>
            <flux:field>
                <flux:label>RW</flux:label>
                <flux:input :value="'RW '.$selectedRwNumber" readonly />
            </flux:field>
            <flux:field>
                <flux:label>Nomor RT</flux:label>
                <flux:input wire:model="rtForm.nomor" type="number" min="1" max="32767" />
                <flux:error name="rtForm.nomor" />
            </flux:field>
            <flux:field>
                <flux:label>Nama daerah (opsional)</flux:label>
                <flux:input wire:model="rtForm.namaDaerah" maxlength="255" />
                <flux:error name="rtForm.namaDaerah" />
            </flux:field>
            <div class="flex justify-end gap-3">
                <flux:button type="button" variant="ghost" wire:click="$set('showRtForm', false)">Batal</flux:button>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveRt">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="end-leadership" wire:model.self="showEndConfirmation" class="max-w-lg">
        <form wire:submit="confirmEndKetua" class="space-y-5">
            <div>
                <flux:heading size="lg">Akhiri masa jabatan?</flux:heading>
                <flux:text class="mt-1">Role ketua akan dicabut jika tidak ada penugasan aktif lain.</flux:text>
            </div>
            @if ($endingType === 'rw')
                <flux:field>
                    <flux:label>Tanggal selesai</flux:label>
                    <flux:input wire:model="ketuaRwForm.selesai" type="date" />
                    <flux:error name="ketuaRwForm.selesai" />
                </flux:field>
            @else
                <flux:field>
                    <flux:label>Tanggal selesai</flux:label>
                    <flux:input wire:model="ketuaRtForm.selesai" type="date" />
                    <flux:error name="ketuaRtForm.selesai" />
                </flux:field>
            @endif
            <div class="flex justify-end gap-3">
                <flux:button type="button" variant="ghost" wire:click="clearEndConfirmation">Batal</flux:button>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="confirmEndKetua">Akhiri masa jabatan</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="delete-area" wire:model.self="showDeleteConfirmation" class="max-w-lg">
        <div class="space-y-5">
            <div>
                <flux:heading size="lg">Hapus wilayah?</flux:heading>
                <flux:text class="mt-1">Wilayah hanya dapat dihapus jika tidak memiliki RT, Penduduk, surat, atau riwayat ketua.</flux:text>
                <flux:text class="mt-2 font-medium">{{ $deletionLabel }}</flux:text>
            </div>
            <flux:error name="rw" />
            <flux:error name="rt" />
            <div class="flex justify-end gap-3">
                <flux:button type="button" variant="ghost" wire:click="clearDeleteConfirmation">Batal</flux:button>
                <flux:button variant="danger" icon="trash" wire:click="confirmDeletion" wire:loading.attr="disabled" wire:target="confirmDeletion">Hapus</flux:button>
            </div>
        </div>
    </flux:modal>
</section>
