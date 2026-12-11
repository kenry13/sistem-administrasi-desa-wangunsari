<?php

declare(strict_types=1);

use App\Enums\StatusSurat;
use App\Models\Penduduk;
use App\Models\Surat\Surat;
use App\Models\User;
use App\Queries\Surat\DaftarPelacakanSuratQuery;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Pelacakan Surat')] class extends Component
{
    use WithPagination;

    #[Url]
    public string $status = '';

    #[Url(as: 'resi')]
    public string $nomorResi = '';

    private DaftarPelacakanSuratQuery $daftarPelacakan;

    public function boot(DaftarPelacakanSuratQuery $daftarPelacakan): void
    {
        $this->daftarPelacakan = $daftarPelacakan;
    }

    public function mount(): void
    {
        abort_unless($this->aktor()->is_active && $this->aktor()->can('surat.lihat-sendiri'), 403);
        $this->penduduk();
    }

    #[Computed]
    public function suratSaya(): Paginator
    {
        return $this->daftarPelacakan->handle(
            $this->penduduk(),
            $this->status,
            $this->nomorResi,
        );
    }

    public function terapkanFilter(): void
    {
        $this->validate([
            'status' => ['nullable', Rule::in(['', ...array_map(
                fn (StatusSurat $status): string => $status->value,
                StatusSurat::cases(),
            )])],
            'nomorResi' => ['nullable', 'string', 'max:50'],
        ]);

        $this->resetPage();
        unset($this->suratSaya);
    }

    public function resetFilter(): void
    {
        $this->reset(['status', 'nomorResi']);
        $this->resetPage();
        unset($this->suratSaya);
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return $this->view([
            'suratSaya' => $this->suratSaya,
            'statusSurat' => StatusSurat::cases(),
        ]);
    }

    private function penduduk(): Penduduk
    {
        $penduduk = $this->aktor()->penduduk;
        abort_unless($penduduk instanceof Penduduk, 403);

        return $penduduk;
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
        <header class="space-y-2">
            <flux:breadcrumbs>
                <flux:breadcrumbs.item :href="route('dashboard')">Beranda</flux:breadcrumbs.item>
                <flux:breadcrumbs.item>Pelacakan Surat</flux:breadcrumbs.item>
            </flux:breadcrumbs>
            <flux:heading id="page-title" level="1">Pelacakan Surat</flux:heading>
            <flux:text>Lihat perkembangan surat yang Anda ajukan atau ditujukan untuk Anda.</flux:text>
        </header>

        <form wire:submit="terapkanFilter" class="grid gap-3 rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900 sm:grid-cols-2 lg:grid-cols-4">
            <flux:input
                wire:model="nomorResi"
                label="Nomor resi"
                placeholder="Cari nomor resi surat Anda"
                class="sm:col-span-2"
            />
            <flux:select wire:model="status" label="Status">
                <option value="">Semua status</option>
                @foreach ($statusSurat as $statusItem)
                    <option value="{{ $statusItem->value }}">{{ $statusItem->label() }}</option>
                @endforeach
            </flux:select>
            <div class="flex flex-wrap items-end gap-2">
                <flux:button type="submit" variant="primary" icon="magnifying-glass" class="min-h-11">Cari</flux:button>
                <flux:button type="button" variant="ghost" class="min-h-11" wire:click="resetFilter">Reset</flux:button>
            </div>
        </form>

        <x-table-card :paginator="$suratSaya">
            <x-slot:header>
                <flux:heading level="2">Surat saya</flux:heading>
            </x-slot:header>

            @if ($suratSaya->isEmpty())
                <div class="px-6 py-12 text-center">
                    <flux:icon icon="document-magnifying-glass" class="mx-auto size-10 text-zinc-400" />
                    <flux:heading level="3" class="mt-3">Belum ada surat</flux:heading>
                    <flux:text class="mt-1">Surat yang Anda ajukan atau menjadi tujuan akan muncul di sini.</flux:text>
                </div>
            @else
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column class="min-w-40">No. resi</flux:table.column>
                        <flux:table.column class="min-w-52">Jenis surat</flux:table.column>
                        <flux:table.column class="min-w-48">Untuk</flux:table.column>
                        <flux:table.column class="min-w-40">Tanggal diajukan</flux:table.column>
                        <flux:table.column class="min-w-44">Status</flux:table.column>
                        <flux:table.column align="end" class="min-w-32">Tindakan</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @foreach ($suratSaya as $surat)
                            <flux:table.row :key="$surat->id">
                                <flux:table.cell class="font-mono text-sm">{{ $surat->no_resi }}</flux:table.cell>
                                <flux:table.cell>{{ $surat->jenis->label() }}</flux:table.cell>
                                <flux:table.cell>{{ $surat->untuk_nama ?: $surat->pemohon_nama }}</flux:table.cell>
                                <flux:table.cell>{{ $surat->diajukan_at?->translatedFormat('d M Y') ?? '—' }}</flux:table.cell>
                                <flux:table.cell>
                                    <flux:badge size="sm" :color="$surat->status->warna()">{{ $surat->status->label() }}</flux:badge>
                                </flux:table.cell>
                                <flux:table.cell align="end">
                                    <flux:button
                                        size="sm"
                                        variant="ghost"
                                        icon="eye"
                                        :href="route('surat.show', $surat)"
                                        wire:navigate
                                    >Lihat</flux:button>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            @endif
        </x-table-card>
    </section>
</div>
