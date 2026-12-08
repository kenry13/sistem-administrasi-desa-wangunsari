<?php

declare(strict_types=1);

use App\Actions\Mutasi\BuatMutasiKeluar;
use App\Enums\JenisMutasi;
use App\Enums\StatusPenduduk;
use App\Livewire\Forms\Penduduk\MutasiKeluarForm;
use App\Models\Penduduk;
use App\Models\User;
use App\Queries\Penduduk\DaftarMutasiQuery;
use App\Queries\Penduduk\DaftarPendudukQuery;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Mutasi Keluar')] class extends Component
{
    use WithPagination;

    public MutasiKeluarForm $form;

    public string $tanggalMulai = '';

    public string $tanggalAkhir = '';

    public string $pendudukSearch = '';

    public ?string $pendudukTerpilih = null;

    public bool $showForm = false;

    public bool $showConfirmation = false;

    private BuatMutasiKeluar $buatMutasiKeluar;

    private DaftarMutasiQuery $daftarMutasi;

    private DaftarPendudukQuery $daftarPenduduk;

    public function boot(
        BuatMutasiKeluar $buatMutasiKeluar,
        DaftarMutasiQuery $daftarMutasi,
        DaftarPendudukQuery $daftarPenduduk,
    ): void {
        $this->buatMutasiKeluar = $buatMutasiKeluar;
        $this->daftarMutasi = $daftarMutasi;
        $this->daftarPenduduk = $daftarPenduduk;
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

    public function updatedPendudukSearch(): void
    {
        unset($this->pendudukCocok);
    }

    #[Computed]
    public function mutasis(): LengthAwarePaginator
    {
        return $this->daftarMutasi->handle(JenisMutasi::Keluar, [
            'tanggalMulai' => $this->tanggalMulai !== '' ? $this->tanggalMulai : null,
            'tanggalAkhir' => $this->tanggalAkhir !== '' ? $this->tanggalAkhir : null,
        ]);
    }

    /** @return Collection<int, Penduduk> */
    #[Computed]
    public function pendudukCocok(): Collection
    {
        if (! $this->actor()->can('mutasi.kelola') || trim($this->pendudukSearch) === '') {
            return collect();
        }

        return $this->daftarPenduduk->handle([
            'search' => trim($this->pendudukSearch),
            'status' => StatusPenduduk::Aktif->value,
            'perPage' => 10,
        ])->getCollection();
    }

    /** @return array{has_account: bool, has_active_assignment: bool, has_open_surats: bool} */
    #[Computed]
    public function dampak(): array
    {
        if ($this->form->pendudukId === null) {
            return [
                'has_account' => false,
                'has_active_assignment' => false,
                'has_open_surats' => false,
            ];
        }

        return $this->buatMutasiKeluar->dampak($this->actor(), $this->form->pendudukId);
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
            ->where('status', StatusPenduduk::Aktif->value)
            ->firstOrFail();

        $this->form->pendudukId = $penduduk->getKey();
        $this->pendudukTerpilih = $penduduk->nama.' ('.$this->maskNik($penduduk->nik).')';
        $this->pendudukSearch = '';
        unset($this->pendudukCocok, $this->dampak);
    }

    public function clearPenduduk(): void
    {
        $this->form->pendudukId = null;
        $this->pendudukTerpilih = null;
        unset($this->dampak);
    }

    public function save(BuatMutasiKeluar $buatMutasiKeluar): void
    {
        $this->authorize('createMutasi', Penduduk::class);
        $this->form->validate($this->form->rules());

        if (in_array(true, $this->dampak, true)) {
            $this->showForm = false;
            $this->showConfirmation = true;

            return;
        }

        $this->recordDeparture($buatMutasiKeluar, false);
    }

    public function confirmDeparture(BuatMutasiKeluar $buatMutasiKeluar): void
    {
        $this->authorize('createMutasi', Penduduk::class);
        $this->form->validate($this->form->rules());
        $this->recordDeparture($buatMutasiKeluar, true);
    }

    public function cancelConfirmation(): void
    {
        $this->showConfirmation = false;
        $this->showForm = true;
    }

    public function render(): View
    {
        return $this->view([
            'mutasis' => $this->mutasis,
            'pendudukCocok' => $this->pendudukCocok,
            'dampak' => $this->dampak,
        ]);
    }

    public function maskNik(string $nik): string
    {
        return strlen($nik) === 16
            ? substr($nik, 0, 4).'••••••••'.substr($nik, -4)
            : '••••';
    }

    private function recordDeparture(BuatMutasiKeluar $buatMutasiKeluar, bool $confirmed): void
    {
        abort_unless($this->form->pendudukId !== null, 404);
        $buatMutasiKeluar->handle($this->actor(), $this->form->pendudukId, [
            'tanggal' => $this->form->tanggal,
            'tujuan' => $this->form->tujuan,
            'keterangan' => $this->form->keterangan,
        ], $confirmed);

        $this->showForm = false;
        $this->showConfirmation = false;
        $this->resetForm();
        $this->resetPage();
        unset($this->mutasis);
        Flux::toast(variant: 'success', text: 'Mutasi keluar berhasil dicatat.');
    }

    public function resetForm(): void
    {
        $this->resetValidation();
        $this->form->reset();
        $this->form->tanggal = now()->toDateString();
        $this->pendudukSearch = '';
        $this->pendudukTerpilih = null;
        $this->showConfirmation = false;
        unset($this->pendudukCocok, $this->dampak);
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
    <div wire:loading role="status" class="sr-only">Memuat data mutasi keluar...</div>
    <section class="mx-auto w-full max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8" aria-labelledby="page-title">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="space-y-2">
                <flux:breadcrumbs>
                    <flux:breadcrumbs.item :href="route('penduduk.index')">Penduduk</flux:breadcrumbs.item>
                    <flux:breadcrumbs.item>Mutasi keluar</flux:breadcrumbs.item>
                </flux:breadcrumbs>
                <flux:heading id="page-title" level="1">Mutasi Keluar</flux:heading>
                <flux:text>Catat perpindahan penduduk dari desa.</flux:text>
            </div>
            @can('createMutasi', App\Models\Penduduk::class)
                <flux:button variant="primary" icon="plus" wire:click="openCreate">Catat Mutasi Keluar</flux:button>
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
                    <flux:icon icon="arrow-up-right" class="size-10 text-zinc-400 dark:text-zinc-500" />
                    <flux:heading level="2">Belum ada mutasi keluar</flux:heading>
                    <flux:text>Catatan mutasi keluar akan tampil di sini.</flux:text>
                </div>
            @else
                <div class="overflow-x-auto">
                    <flux:table>
                        <flux:table.columns>
                            <flux:table.column class="min-w-36 px-4 py-3">Tanggal</flux:table.column>
                            <flux:table.column class="min-w-52 px-4 py-3">Nama</flux:table.column>
                            <flux:table.column class="min-w-56 px-4 py-3">Tujuan</flux:table.column>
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

    <flux:modal name="mutasi-keluar-form" wire:model.self="showForm" class="max-w-2xl">
        <form wire:submit="save" class="space-y-6">
            <div class="space-y-1">
                <flux:heading level="2">Catat mutasi keluar</flux:heading>
                <flux:text>Perubahan status menjadi pindah dan penutupan penugasan dilakukan dalam satu transaksi.</flux:text>
            </div>

            @if ($pendudukTerpilih)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-900 dark:bg-emerald-950">
                    <div><flux:text class="text-sm">Penduduk terpilih</flux:text><p class="font-medium">{{ $pendudukTerpilih }}</p></div>
                    <flux:button type="button" size="sm" variant="ghost" wire:click="clearPenduduk">Pilih ulang</flux:button>
                </div>
            @else
                <flux:input wire:model.live.debounce.300ms="pendudukSearch" label="Cari penduduk aktif" placeholder="Ketik nama atau NIK" icon="magnifying-glass" />
                @if (trim($pendudukSearch) !== '')
                    <div class="max-h-56 overflow-y-auto rounded-lg border border-zinc-200 dark:border-zinc-700">
                        @forelse ($pendudukCocok as $penduduk)
                            <button type="button" wire:key="penduduk-keluar-{{ $penduduk->id }}" wire:click="pilihPenduduk({{ $penduduk->id }})" class="flex w-full items-center justify-between gap-3 border-b border-zinc-100 px-4 py-3 text-left last:border-b-0 hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800">
                                <span><span class="block font-medium">{{ $penduduk->nama }}</span><span class="font-mono text-sm text-zinc-500">{{ $this->maskNik($penduduk->nik) }}</span></span>
                                <span class="text-sm text-zinc-500">{{ $penduduk->rt?->rw ? 'RW '.$penduduk->rt->rw->nomor.' / RT '.$penduduk->rt->nomor : 'Wilayah belum ditentukan' }}</span>
                            </button>
                        @empty
                            <p class="px-4 py-3 text-sm text-zinc-500">Tidak ada penduduk aktif yang cocok.</p>
                        @endforelse
                    </div>
                @endif
            @endif
            @error('form.pendudukId')<flux:error name="form.pendudukId" />@enderror

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="form.tanggal" type="date" label="Tanggal mutasi" />
                <flux:input wire:model="form.tujuan" label="Alamat/tujuan" />
            </div>
            <flux:textarea wire:model="form.keterangan" label="Keterangan (opsional)" rows="3" />

            <div class="flex flex-col-reverse justify-end gap-3 sm:flex-row">
                <flux:modal.close><flux:button type="button" variant="ghost" wire:click="resetForm">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled">Lanjutkan</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="mutasi-keluar-confirmation" wire:model.self="showConfirmation" class="max-w-xl">
        <div class="space-y-5">
            <div class="space-y-1">
                <flux:heading level="2">Konfirmasi dampak mutasi keluar</flux:heading>
                <flux:text>Status penduduk akan menjadi pindah. Penugasan aktif akan diakhiri dan akun akan dinonaktifkan bila ada. Surat berjalan tidak diubah otomatis.</flux:text>
            </div>
            <flux:callout variant="warning">
                <ul class="list-disc space-y-1 pl-5">
                    @if ($dampak['has_account'])
                        <li>Akun tertaut akan dinonaktifkan.</li>
                    @endif
                    @if ($dampak['has_active_assignment'])
                        <li>Jabatan ketua RT/RW atau pegawai aktif akan diakhiri dan role penugasannya disinkronkan.</li>
                    @endif
                    @if ($dampak['has_open_surats'])
                        <li>Ada surat berjalan. Surat tersebut tidak akan dibatalkan atau diubah.</li>
                    @endif
                </ul>
            </flux:callout>
            <div class="flex flex-col-reverse justify-end gap-3 sm:flex-row">
                <flux:button variant="ghost" wire:click="cancelConfirmation">Kembali</flux:button>
                <flux:button variant="danger" wire:click="confirmDeparture" wire:loading.attr="disabled">Konfirmasi mutasi keluar</flux:button>
            </div>
        </div>
    </flux:modal>
</div>