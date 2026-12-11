<?php

declare(strict_types=1);

use App\Enums\JenisSurat;
use App\Enums\RoleKode;
use App\Enums\StatusSurat;
use App\Models\Pegawai;
use App\Models\User;
use App\Queries\Surat\DaftarAntreanSuratQuery;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Antrean Surat')] class extends Component
{
    use WithPagination;

    #[Url]
    public string $tahap = 'semua';

    #[Url]
    public string $pencarian = '';

    #[Url]
    public string $jenis = '';

    #[Url]
    public string $dari = '';

    #[Url]
    public string $sampai = '';

    #[Url]
    public string $status = '';

    #[Locked]
    public ?int $pegawaiId = null;

    private DaftarAntreanSuratQuery $daftarAntreanQuery;

    public function boot(
        DaftarAntreanSuratQuery $daftarAntreanQuery,
    ): void
    {
        $this->daftarAntreanQuery = $daftarAntreanQuery;

        $user = Auth::user();

        if ($user instanceof User && $user->penduduk_id !== null) {
            $this->pegawaiId = Pegawai::query()
                ->where('penduduk_id', $user->penduduk_id)
                ->where('is_aktif', true)
                ->value('id');
        }
    }

    public function mount(): void
    {
        abort_unless($this->aktor()->is_active, 403);
        abort_if($this->tahap !== 'semua' && ! array_key_exists($this->tahap, $this->tahapTersedia()), 404);
    }

    #[Computed]
    public function daftarAntrean(): Paginator
    {
        return $this->daftarAntreanQuery->handle($this->aktor(), [
            'tahap' => $this->tahap,
            'pencarian' => $this->pencarian,
            'jenis' => $this->jenis,
            'dari' => $this->dari,
            'sampai' => $this->sampai,
            'status' => $this->status,
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function tahapTersedia(): array
    {
        $aktor = $this->aktor();
        $tahap = [];

        if ($aktor->hasRole(RoleKode::RukunTetangga->label()) && $aktor->can('surat.proses-rt')) {
            $tahap['rt'] = 'RT';
        }

        if ($aktor->hasRole(RoleKode::RukunWarga->label()) && $aktor->can('surat.proses-rw')) {
            $tahap['rw'] = 'RW';
        }

        if ($aktor->hasRole(RoleKode::PihakDesa->label()) && $aktor->can('surat.proses-desa')) {
            $tahap['desa'] = 'Desa';
        }

        return $tahap;
    }

    public function terapkanFilter(): void
    {
        $this->validate([
            'tahap' => ['required', Rule::in(['semua', ...array_keys($this->tahapTersedia())])],
            'pencarian' => ['nullable', 'string', 'max:100'],
            'jenis' => ['nullable', Rule::in([
                '',
                ...array_map(fn (JenisSurat $jenisSurat): string => $jenisSurat->value, JenisSurat::cases()),
            ])],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
            'status' => ['nullable', Rule::in(['', StatusSurat::MenungguDesa->value, StatusSurat::DiprosesDesa->value])],
        ]);

        $this->resetPage();
        unset($this->daftarAntrean);
    }

    public function pilihTahap(string $tahap): void
    {
        abort_unless($tahap === 'semua' || array_key_exists($tahap, $this->tahapTersedia()), 403);
        $this->tahap = $tahap;

        if ($tahap !== 'desa' && $tahap !== 'semua') {
            $this->status = '';
        }

        $this->resetPage();
        unset($this->daftarAntrean);
    }

    public function segarkan(): void
    {
        unset($this->daftarAntrean);
    }

    public function resetFilter(): void
    {
        $this->reset(['pencarian', 'jenis', 'dari', 'sampai', 'status']);
        $this->tahap = 'semua';
        $this->resetPage();
        unset($this->daftarAntrean);
    }

    public function maskNik(string $nik): string
    {
        return strlen($nik) === 16
            ? substr($nik, 0, 4).'••••••••'.substr($nik, -4)
            : '••••';
    }

    public function hariKerjaMenunggu(?string $mulai): int
    {
        if ($mulai === null) {
            return 0;
        }

        $tanggal = CarbonImmutable::parse($mulai, 'Asia/Jakarta')->startOfDay()->addDay();
        $hariIni = now('Asia/Jakarta')->startOfDay();
        $hariKerja = 0;

        while ($tanggal->lessThanOrEqualTo($hariIni)) {
            if ($tanggal->isWeekday()) {
                $hariKerja++;
            }

            $tanggal = $tanggal->addDay();
        }

        return $hariKerja;
    }

    public function terlambat(?string $mulai): bool
    {
        return $this->hariKerjaMenunggu($mulai) > (int) config('surat.sla_hari_kerja', 2);
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return $this->view([
            'daftarAntrean' => $this->daftarAntrean,
            'tahapTersedia' => $this->tahapTersedia(),
            'statusDesa' => [
                StatusSurat::MenungguDesa->value => StatusSurat::MenungguDesa->label(),
                StatusSurat::DiprosesDesa->value => StatusSurat::DiprosesDesa->label(),
            ],
        ]);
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
                    <flux:breadcrumbs.item>Antrean Surat</flux:breadcrumbs.item>
                </flux:breadcrumbs>
                <flux:heading id="page-title" level="1">Antrean Surat</flux:heading>
                <flux:text>Surat yang menunggu pemeriksaan pada tahap Anda.</flux:text>
            </div>
            <flux:button type="button" variant="ghost" icon="arrow-path" class="min-h-11" wire:click="segarkan" wire:loading.attr="disabled">
                Segarkan
            </flux:button>
        </header>

        @if (count($tahapTersedia) > 1)
            <nav class="flex flex-wrap gap-2" aria-label="Pilih tahap antrean">
                <flux:button
                    type="button"
                    size="sm"
                    :variant="$tahap === 'semua' ? 'primary' : 'ghost'"
                    wire:click="pilihTahap('semua')"
                    wire:loading.attr="disabled"
                >Semua tahap</flux:button>
                @foreach ($tahapTersedia as $kode => $nama)
                    <flux:button
                        :key="$kode"
                        type="button"
                        size="sm"
                        :variant="$tahap === $kode ? 'primary' : 'ghost'"
                        wire:click="pilihTahap('{{ $kode }}')"
                        wire:loading.attr="disabled"
                    >{{ $nama }}</flux:button>
                @endforeach
            </nav>
        @endif

        <form wire:submit="terapkanFilter" class="grid gap-3 rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900 sm:grid-cols-2 lg:grid-cols-6">
            <flux:input
                wire:model="pencarian"
                label="Pencarian"
                placeholder="No. resi atau nama"
                class="sm:col-span-2"
            />
            <flux:select wire:model="jenis" label="Jenis surat">
                <option value="">Semua jenis</option>
                @foreach (JenisSurat::cases() as $jenisSurat)
                    <option value="{{ $jenisSurat->value }}">{{ $jenisSurat->label() }}</option>
                @endforeach
            </flux:select>
            <flux:input wire:model="dari" type="date" label="Diajukan dari" />
            <flux:input wire:model="sampai" type="date" label="Diajukan sampai" />
            @if ($tahap === 'desa' || ($tahap === 'semua' && isset($tahapTersedia['desa'])))
                <flux:select wire:model="status" label="Status Desa">
                    <option value="">Semua status Desa</option>
                    @foreach ($statusDesa as $kode => $label)
                        <option value="{{ $kode }}">{{ $label }}</option>
                    @endforeach
                </flux:select>
            @endif
            <div class="flex flex-wrap items-end gap-2 sm:col-span-2 lg:col-span-6">
                <flux:button type="submit" variant="primary" icon="magnifying-glass" class="min-h-11" wire:loading.attr="disabled">
                    Terapkan filter
                </flux:button>
                <flux:button type="button" variant="ghost" class="min-h-11" wire:click="resetFilter">
                    Reset
                </flux:button>
            </div>
            @error('sampai')<flux:error name="sampai" />@enderror
        </form>

        <x-table-card :paginator="$daftarAntrean">
            <x-slot:header>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <flux:heading level="2">Surat menunggu</flux:heading>
                    <flux:text class="text-sm">Urutan: paling lama menunggu</flux:text>
                </div>
            </x-slot:header>

            @if ($daftarAntrean->isEmpty())
                <div class="px-6 py-12 text-center">
                    <flux:icon icon="inbox" class="mx-auto size-10 text-zinc-400" />
                    <flux:heading level="3" class="mt-3">Tidak ada surat menunggu</flux:heading>
                    <flux:text class="mt-1">Surat yang sesuai tahap dan wilayah Anda akan muncul di sini.</flux:text>
                </div>
            @else
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column class="min-w-40">No. resi</flux:table.column>
                        <flux:table.column class="min-w-48">Jenis</flux:table.column>
                        <flux:table.column class="min-w-52">Pemohon / untuk</flux:table.column>
                        <flux:table.column class="min-w-32">NIK</flux:table.column>
                        <flux:table.column class="min-w-28">RT / RW</flux:table.column>
                        <flux:table.column class="min-w-36">Diajukan</flux:table.column>
                        <flux:table.column class="min-w-36">Menunggu</flux:table.column>
                        <flux:table.column class="min-w-40">Status</flux:table.column>
                        <flux:table.column align="end" class="min-w-24">Aksi</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @foreach ($daftarAntrean as $surat)
                            @php($mulaiTahap = $surat->mulai_tahap_at ?? $surat->diajukan_at?->toDateTimeString())
                            <flux:table.row :key="$surat->id">
                                <flux:table.cell class="font-mono text-sm">{{ $surat->no_resi }}</flux:table.cell>
                                <flux:table.cell>{{ $surat->jenis->label() }}</flux:table.cell>
                                <flux:table.cell>
                                    <span class="block font-medium">{{ $surat->pemohon_nama }}</span>
                                    @if ($surat->untuk_nama && $surat->untuk_nama !== $surat->pemohon_nama)
                                        <span class="block text-sm text-zinc-500 dark:text-zinc-400">Untuk: {{ $surat->untuk_nama }}</span>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell class="font-mono text-sm">{{ $this->maskNik($surat->pemohon_nik) }}</flux:table.cell>
                                <flux:table.cell>RT {{ $surat->rt?->nomor ?? '—' }} / RW {{ $surat->rw?->nomor ?? '—' }}</flux:table.cell>
                                <flux:table.cell>{{ $surat->diajukan_at?->translatedFormat('d M Y') ?? '—' }}</flux:table.cell>
                                <flux:table.cell>
                                    <span class="block">{{ $this->hariKerjaMenunggu($mulaiTahap) }} hari kerja</span>
                                    @if ($this->terlambat($mulaiTahap))
                                        <flux:badge size="sm" color="amber" class="mt-1">TERLAMBAT</flux:badge>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell>
                                    <flux:badge size="sm" :color="$surat->status->warna()">{{ $surat->status->label() }}</flux:badge>
                                    @if ($surat->trackings->first()?->ke_pegawai_id === $pegawaiId)
                                        <span class="mt-1 block text-xs font-medium text-emerald-700 dark:text-emerald-300">Ditugaskan ke Anda</span>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell align="end">
                                    <flux:dropdown position="bottom" align="end">
                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="ellipsis-vertical"
                                            aria-label="Tindakan surat {{ $surat->no_resi }}"
                                            class="min-h-11 min-w-11"
                                        />
                                        <flux:menu>
                                            <flux:menu.item
                                                icon="eye"
                                                :href="route('surat.show', $surat)"
                                                wire:navigate
                                            >Lihat detail dan proses</flux:menu.item>
                                        </flux:menu>
                                    </flux:dropdown>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            @endif
        </x-table-card>
    </section>
</div>
