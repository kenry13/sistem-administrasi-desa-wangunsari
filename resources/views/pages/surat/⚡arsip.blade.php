<?php

declare(strict_types=1);

use App\Enums\JenisSurat;
use App\Enums\StatusSurat;
use App\Enums\RoleKode;
use App\Models\Surat\Surat;
use App\Models\User;
use App\Queries\Surat\DaftarArsipSuratQuery;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Arsip Surat')] class extends Component
{
    use WithPagination;

    #[Url]
    public string $pencarian = '';

    #[Url]
    public string $jenis = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $dari = '';

    #[Url]
    public string $sampai = '';

    private DaftarArsipSuratQuery $daftarArsipQuery;

    public function boot(DaftarArsipSuratQuery $daftarArsipQuery): void
    {
        $this->daftarArsipQuery = $daftarArsipQuery;
        Gate::authorize('viewAny', Surat::class);
    }

    #[Computed]
    public function daftarArsip(): Paginator
    {
        return $this->daftarArsipQuery->handle($this->aktor(), [
            'pencarian' => $this->pencarian,
            'jenis' => $this->jenis,
            'status' => $this->status,
            'dari' => $this->dari,
            'sampai' => $this->sampai,
        ]);
    }

    public function terapkanFilter(): void
    {
        $this->validate([
            'pencarian' => ['nullable', 'string', 'max:100'],
            'jenis' => ['nullable', Rule::in([
                '',
                ...array_map(fn (JenisSurat $jenisSurat): string => $jenisSurat->value, JenisSurat::cases()),
            ])],
            'status' => ['nullable', Rule::in([
                '',
                StatusSurat::Selesai->value,
                StatusSurat::Diserahkan->value,
            ])],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ]);

        $this->resetPage();
        unset($this->daftarArsip);
    }

    public function segarkan(): void
    {
        unset($this->daftarArsip);
    }

    public function resetFilter(): void
    {
        $this->reset(['pencarian', 'jenis', 'status', 'dari', 'sampai']);
        $this->resetPage();
        unset($this->daftarArsip);
    }

    private function aktor(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return $this->view([
            'daftarArsip' => $this->daftarArsip,
            'aktor' => $this->aktor(),
            'administrator' => $this->aktor()->hasRole(RoleKode::Administrator->label()),
        ]);
    }
};
?>

<div>
    <section class="mx-auto w-full max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8" aria-labelledby="page-title">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="space-y-2">
                <flux:breadcrumbs>
                    <flux:breadcrumbs.item :href="route('dashboard')">Beranda</flux:breadcrumbs.item>
                    <flux:breadcrumbs.item>Arsip Surat</flux:breadcrumbs.item>
                </flux:breadcrumbs>
                <flux:heading id="page-title" level="1">Arsip Surat</flux:heading>
                <flux:text>Daftar surat yang telah selesai dan siap diambil atau sudah diserahkan.</flux:text>
            </div>
            <flux:button type="button" variant="ghost" icon="arrow-path" class="min-h-11" wire:click="segarkan" wire:loading.attr="disabled">
                Segarkan
            </flux:button>
        </header>

        <form wire:submit="terapkanFilter" class="grid gap-3 rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900 sm:grid-cols-2 lg:grid-cols-6">
            <flux:input
                wire:model="pencarian"
                label="Pencarian"
                placeholder="No. surat, resi, atau nama"
                class="sm:col-span-2"
            />
            <flux:select wire:model="jenis" label="Jenis surat">
                <option value="">Semua jenis</option>
                @foreach (JenisSurat::cases() as $jenisSurat)
                    <option value="{{ $jenisSurat->value }}">{{ $jenisSurat->label() }}</option>
                @endforeach
            </flux:select>
            <flux:select wire:model="status" label="Status">
                <option value="">Semua status</option>
                <option value="{{ StatusSurat::Selesai->value }}">{{ StatusSurat::Selesai->label() }}</option>
                <option value="{{ StatusSurat::Diserahkan->value }}">{{ StatusSurat::Diserahkan->label() }}</option>
            </flux:select>
            <flux:input wire:model="dari" type="date" label="Selesai dari" />
            <flux:input wire:model="sampai" type="date" label="Selesai sampai" />
            <div class="flex flex-wrap items-end gap-2 sm:col-span-2 lg:col-span-6">
                <flux:button type="submit" variant="primary" icon="magnifying-glass" class="min-h-11" wire:loading.attr="disabled">
                    Terapkan filter
                </flux:button>
                <flux:button type="button" variant="ghost" class="min-h-11" wire:click="resetFilter" wire:loading.attr="disabled">
                    Reset
                </flux:button>
            </div>
            @error('sampai')<flux:error name="sampai" />@enderror
        </form>

        <div wire:loading.flex class="items-center gap-2 rounded-lg border border-zinc-200 bg-white p-4 text-sm dark:border-zinc-700 dark:bg-zinc-900" aria-live="polite">
            <flux:icon icon="arrow-path" class="size-4 animate-spin" />
            <span>Memuat arsip surat...</span>
        </div>

        <div wire:loading.remove>
            <x-table-card :paginator="$daftarArsip">
                <x-slot:header>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <flux:heading level="2">Surat selesai</flux:heading>
                        <flux:text class="text-sm">Urutan: terbaru selesai</flux:text>
                    </div>
                </x-slot:header>

                @if ($daftarArsip->isEmpty())
                    <div class="px-6 py-12 text-center">
                        <flux:icon icon="archive-box" class="mx-auto size-10 text-zinc-400" />
                        <flux:heading level="3" class="mt-3">Belum ada surat di arsip</flux:heading>
                        <flux:text class="mt-1">Surat yang selesai diproses akan muncul di sini.</flux:text>
                    </div>
                @else
                    <flux:table>
                        <flux:table.columns>
                            <flux:table.column class="min-w-40">No. surat</flux:table.column>
                            <flux:table.column class="min-w-36">No. resi</flux:table.column>
                            <flux:table.column class="min-w-48">Jenis</flux:table.column>
                            <flux:table.column class="min-w-48">Nama pemohon</flux:table.column>
                            <flux:table.column class="min-w-36">Tanggal selesai</flux:table.column>
                            <flux:table.column class="min-w-32">Status</flux:table.column>
                            <flux:table.column align="end" class="min-w-48">Aksi</flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            @foreach ($daftarArsip as $surat)
                                @php($suratMilikPetugas = $aktor->penduduk_id !== null && ($surat->pemohon_id === $aktor->penduduk_id || $surat->untuk_penduduk_id === $aktor->penduduk_id))
                                <flux:table.row :key="$surat->id">
                                    <flux:table.cell class="font-mono text-sm">{{ $surat->no_surat ?? '—' }}</flux:table.cell>
                                    <flux:table.cell class="font-mono text-sm">{{ $surat->no_resi }}</flux:table.cell>
                                    <flux:table.cell>{{ $surat->jenis->label() }}</flux:table.cell>
                                    <flux:table.cell>{{ $surat->pemohon_nama }}</flux:table.cell>
                                    <flux:table.cell>{{ $surat->selesai_at?->translatedFormat('d M Y') ?? '—' }}</flux:table.cell>
                                    <flux:table.cell>
                                        <flux:badge size="sm" :color="$surat->status->warna()">{{ $surat->status->label() }}</flux:badge>
                                    </flux:table.cell>
                                    <flux:table.cell align="end">
                                        <div class="flex flex-wrap justify-end gap-2">
                                            <flux:button
                                                size="sm"
                                                variant="ghost"
                                                icon="eye"
                                                class="min-h-11"
                                                :href="route('surat.show', $surat->id)"
                                                wire:navigate
                                            >Detail</flux:button>
                                            @if ((! $suratMilikPetugas || $administrator) && $surat->no_surat !== null)
                                                <flux:button
                                                    size="sm"
                                                    variant="primary"
                                                    icon="arrow-down-tray"
                                                    class="min-h-11"
                                                    :href="route('surat.pdf', ['surat' => $surat->id, 'unduh' => 1])"
                                                >Unduh PDF</flux:button>
                                            @else
                                                <flux:button
                                                    size="sm"
                                                    variant="ghost"
                                                    icon="arrow-down-tray"
                                                    class="min-h-11"
                                                    disabled
                                                    title="{{ $suratMilikPetugas ? 'Petugas tidak dapat mengunduh surat milik atau yang ditujukan kepadanya.' : 'Nomor surat belum tersedia.' }}"
                                                >Unduh PDF</flux:button>
                                            @endif
                                        </div>
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                @endif
            </x-table-card>
        </div>
    </section>
</div>
