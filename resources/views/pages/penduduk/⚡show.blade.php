<?php

declare(strict_types=1);

use App\Actions\Penduduk\CatatAksesNikPenduduk;
use App\Models\Penduduk;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Detail Penduduk')] class extends Component
{
    #[Locked]
    public int $pendudukId;

    public string $tab = 'biodata';

    public function mount(Penduduk $penduduk, CatatAksesNikPenduduk $catatAksesNik): void
    {
        $this->authorize('view', $penduduk);
        $this->pendudukId = $penduduk->getKey();

        if ($this->actor()->can('penduduk.kelola')) {
            $catatAksesNik->handle($this->actor(), $penduduk);
        }
    }

    public function selectTab(string $tab): void
    {
        abort_unless(in_array($tab, ['biodata', 'keluarga', 'mutasi', 'surat'], true), 404);
        $this->tab = $tab;
    }

    public function render(): View
    {
        $penduduk = Penduduk::query()->findOrFail($this->pendudukId);
        $penduduk->load([
            'rt:id,rw_id,nomor,nama_daerah',
            'rt.rw:id,nomor',
            'keluarga:id,rt_id,nik,nama,hub_dgn_kk,hub_dgn_kk_urutan,status',
            'mutasis:id,penduduk_id,jenis,tanggal,nama,alamat,keterangan',
            'user:id,penduduk_id',
            'ketuaRts' => fn (HasMany $query): Builder => $query->getQuery()
                ->where('is_aktif', true)
                ->with('rt:id,nomor,rw_id'),
            'ketuaRws' => fn (HasMany $query): Builder => $query->getQuery()
                ->where('is_aktif', true)
                ->with('rw:id,nomor'),
            'pegawais' => fn (HasMany $query): Builder => $query->getQuery()
                ->where('is_aktif', true)
                ->with('jabatan:id,nama'),
            'surats' => fn (HasMany $query): Builder => $query->getQuery()
                ->select(['id', 'pemohon_id', 'jenis', 'status', 'no_resi', 'created_at'])
                ->latest()
                ->limit(10),
        ]);

        $this->authorize('view', $penduduk);
        $keluarga = $penduduk->keluarga;

        if ($penduduk->no_kk !== null) {
            $keluarga->push($penduduk);
            $keluarga = $keluarga->sortBy([
                ['hub_dgn_kk_urutan', 'asc'],
                ['id', 'asc'],
            ])->values();
        }

        return $this->view([
            'penduduk' => $penduduk,
            'keluarga' => $keluarga,
            'mutasis' => $penduduk->mutasis->sortByDesc('tanggal')->values(),
            'surats' => $penduduk->surats,
            'canViewFullNik' => $this->actor()->can('penduduk.kelola'),
        ]);
    }

    public function maskNik(string $nik): string
    {
        return strlen($nik) === 16
            ? substr($nik, 0, 4).'••••••••'.substr($nik, -4)
            : '••••';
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
    <div wire:loading role="status" class="sr-only">Memuat detail penduduk...</div>
    <section class="mx-auto w-full max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8" aria-labelledby="page-title">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="space-y-2">
                <flux:breadcrumbs>
                    <flux:breadcrumbs.item :href="route('penduduk.index')">Penduduk</flux:breadcrumbs.item>
                    <flux:breadcrumbs.item>Detail</flux:breadcrumbs.item>
                </flux:breadcrumbs>
                <flux:heading id="page-title" level="1">{{ $penduduk->nama }}</flux:heading>
                <flux:text>Detail biodata dan riwayat kependudukan.</flux:text>
            </div>
            <flux:button :href="route('penduduk.index')" wire:navigate icon="arrow-left">Kembali ke daftar</flux:button>
        </div>

        <flux:card class="space-y-5">
            <div class="flex flex-wrap gap-2 border-b border-zinc-200 pb-4 dark:border-zinc-700" role="tablist" aria-label="Informasi penduduk">
                <flux:button size="sm" :variant="$tab === 'biodata' ? 'primary' : 'ghost'" wire:click="selectTab('biodata')" role="tab" aria-selected="{{ $tab === 'biodata' ? 'true' : 'false' }}">Biodata</flux:button>
                <flux:button size="sm" :variant="$tab === 'keluarga' ? 'primary' : 'ghost'" wire:click="selectTab('keluarga')" role="tab" aria-selected="{{ $tab === 'keluarga' ? 'true' : 'false' }}">Keluarga</flux:button>
                <flux:button size="sm" :variant="$tab === 'mutasi' ? 'primary' : 'ghost'" wire:click="selectTab('mutasi')" role="tab" aria-selected="{{ $tab === 'mutasi' ? 'true' : 'false' }}">Riwayat Mutasi</flux:button>
                <flux:button size="sm" :variant="$tab === 'surat' ? 'primary' : 'ghost'" wire:click="selectTab('surat')" role="tab" aria-selected="{{ $tab === 'surat' ? 'true' : 'false' }}">Riwayat Surat</flux:button>
            </div>

            @if ($tab === 'biodata')
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div><flux:text class="text-sm">NIK</flux:text><p class="mt-1 font-mono">{{ $canViewFullNik ? $penduduk->nik : $this->maskNik($penduduk->nik) }}</p></div>
                    <div><flux:text class="text-sm">Nomor KK</flux:text><p class="mt-1 font-mono">{{ $penduduk->no_kk ? $this->maskNik($penduduk->no_kk) : '—' }}</p></div>
                    <div><flux:text class="text-sm">Jenis kelamin</flux:text><p class="mt-1">{{ $penduduk->jenis_kelamin->label() }}</p></div>
                    <div><flux:text class="text-sm">Tempat, tanggal lahir</flux:text><p class="mt-1">{{ $penduduk->tempat_lahir }}, {{ $penduduk->tanggal_lahir->translatedFormat('d F Y') }}</p></div>
                    <div><flux:text class="text-sm">Agama</flux:text><p class="mt-1">{{ $penduduk->agama ?: '—' }}</p></div>
                    <div><flux:text class="text-sm">Pendidikan</flux:text><p class="mt-1">{{ $penduduk->pendidikan ?: '—' }}</p></div>
                    <div><flux:text class="text-sm">Pekerjaan</flux:text><p class="mt-1">{{ $penduduk->pekerjaan ?: '—' }}</p></div>
                    <div><flux:text class="text-sm">Status kawin</flux:text><p class="mt-1">{{ $penduduk->status_kawin ?: '—' }}</p></div>
                    <div><flux:text class="text-sm">Hubungan dengan KK</flux:text><p class="mt-1">{{ $penduduk->hub_dgn_kk ?: '—' }}</p></div>
                    <div><flux:text class="text-sm">Warga negara</flux:text><p class="mt-1">{{ $penduduk->warga_negara === 'WNA' ? $penduduk->negara_nama : 'WNI' }}</p></div>
                    @if ($penduduk->warga_negara === 'WNA')
                        <div><flux:text class="text-sm">Nomor paspor</flux:text><p class="mt-1">{{ $penduduk->no_passport ?: '—' }}</p></div>
                        <div><flux:text class="text-sm">KITAS/KITAP</flux:text><p class="mt-1">{{ $penduduk->kitas_kitap ?: '—' }}</p></div>
                    @endif
                    <div><flux:text class="text-sm">Alamat</flux:text><p class="mt-1">{{ $penduduk->alamat }}</p></div>
                    <div><flux:text class="text-sm">Wilayah</flux:text><p class="mt-1">{{ $penduduk->rt?->rw ? 'RW '.$penduduk->rt->rw->nomor.' / RT '.$penduduk->rt->nomor : 'Belum ditentukan' }}</p></div>
                    <div><flux:text class="text-sm">Status</flux:text><p class="mt-1">{{ $penduduk->status->label() }}{{ $penduduk->tanggal_meninggal ? ' — '.$penduduk->tanggal_meninggal->translatedFormat('d F Y') : '' }}</p></div>
                </div>

                <flux:separator />
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <flux:badge :color="$penduduk->user ? 'green' : 'zinc'">{{ $penduduk->user ? 'Memiliki akun' : 'Belum memiliki akun' }}</flux:badge>
                    <flux:badge :color="$penduduk->ketuaRts->isNotEmpty() ? 'green' : 'zinc'">{{ $penduduk->ketuaRts->isNotEmpty() ? 'Ketua RT aktif' : 'Bukan ketua RT aktif' }}</flux:badge>
                    <flux:badge :color="$penduduk->ketuaRws->isNotEmpty() ? 'green' : 'zinc'">{{ $penduduk->ketuaRws->isNotEmpty() ? 'Ketua RW aktif' : 'Bukan ketua RW aktif' }}</flux:badge>
                    <flux:badge :color="$penduduk->pegawais->isNotEmpty() ? 'green' : 'zinc'">{{ $penduduk->pegawais->isNotEmpty() ? 'Pegawai aktif' : 'Bukan pegawai aktif' }}</flux:badge>
                </div>
                @if ($penduduk->ketuaRts->isNotEmpty() || $penduduk->ketuaRws->isNotEmpty() || $penduduk->pegawais->isNotEmpty())
                    <div class="flex flex-wrap gap-2">
                        @foreach ($penduduk->ketuaRts as $ketuaRt)
                            <flux:badge color="emerald">Ketua RT {{ $ketuaRt->rt->nomor }}</flux:badge>
                        @endforeach
                        @foreach ($penduduk->ketuaRws as $ketuaRw)
                            <flux:badge color="emerald">Ketua RW {{ $ketuaRw->rw->nomor }}</flux:badge>
                        @endforeach
                        @foreach ($penduduk->pegawais as $pegawai)
                            <flux:badge color="emerald">{{ $pegawai->jabatan->nama }}</flux:badge>
                        @endforeach
                    </div>
                @endif
            @elseif ($tab === 'keluarga')
                @if ($keluarga->isEmpty())
                    <div class="py-10 text-center"><flux:icon icon="home" class="mx-auto size-10 text-zinc-400" /><flux:heading class="mt-3" level="2">Data keluarga belum tersedia</flux:heading><flux:text>Penduduk belum memiliki nomor KK yang dapat digunakan untuk mengelompokkan keluarga.</flux:text></div>
                @else
                    <x-table-card :card="false">
                        <flux:table>
                            <flux:table.columns>
                                <flux:table.column class="min-w-52 px-4 py-3">Nama</flux:table.column>
                                <flux:table.column class="min-w-44 px-4 py-3">NIK</flux:table.column>
                                <flux:table.column class="min-w-40 px-4 py-3">Hubungan</flux:table.column>
                                <flux:table.column class="min-w-32 px-4 py-3">Status</flux:table.column>
                            </flux:table.columns>
                            <flux:table.rows>
                                @foreach ($keluarga as $anggota)
                                    <flux:table.row :key="$anggota->id">
                                        <flux:table.cell class="px-4 py-3">{{ $anggota->nama }}</flux:table.cell>
                                        <flux:table.cell class="px-4 py-3 font-mono">{{ $this->maskNik($anggota->nik) }}</flux:table.cell>
                                        <flux:table.cell class="px-4 py-3">{{ $anggota->hub_dgn_kk ?: '—' }}</flux:table.cell>
                                        <flux:table.cell class="px-4 py-3">{{ $anggota->status->label() }}</flux:table.cell>
                                    </flux:table.row>
                                @endforeach
                            </flux:table.rows>
                        </flux:table>
                    </x-table-card>
                @endif
            @elseif ($tab === 'mutasi')
                @if ($mutasis->isEmpty())
                    <div class="py-10 text-center"><flux:icon icon="arrows-right-left" class="mx-auto size-10 text-zinc-400" /><flux:heading class="mt-3" level="2">Belum ada riwayat mutasi</flux:heading></div>
                @else
                    <x-table-card :card="false">
                        <flux:table>
                            <flux:table.columns>
                                <flux:table.column class="min-w-32 px-4 py-3">Tanggal</flux:table.column>
                                <flux:table.column class="min-w-28 px-4 py-3">Jenis</flux:table.column>
                                <flux:table.column class="min-w-52 px-4 py-3">Alamat/tujuan</flux:table.column>
                                <flux:table.column class="min-w-56 px-4 py-3">Keterangan</flux:table.column>
                            </flux:table.columns>
                            <flux:table.rows>
                                @foreach ($mutasis as $mutasi)
                                    <flux:table.row :key="$mutasi->id">
                                        <flux:table.cell class="px-4 py-3">{{ $mutasi->tanggal->translatedFormat('d F Y') }}</flux:table.cell>
                                        <flux:table.cell class="px-4 py-3">{{ $mutasi->jenis->label() }}</flux:table.cell>
                                        <flux:table.cell class="px-4 py-3">{{ $mutasi->alamat }}</flux:table.cell>
                                        <flux:table.cell class="px-4 py-3">{{ $mutasi->keterangan ?: '—' }}</flux:table.cell>
                                    </flux:table.row>
                                @endforeach
                            </flux:table.rows>
                        </flux:table>
                    </x-table-card>
                @endif
            @else
                @if ($surats->isEmpty())
                    <div class="py-10 text-center"><flux:icon icon="document-text" class="mx-auto size-10 text-zinc-400" /><flux:heading class="mt-3" level="2">Belum ada riwayat surat</flux:heading><flux:text>Daftar surat sebagai pemohon akan muncul di sini.</flux:text></div>
                @else
                    <x-table-card :card="false">
                        <flux:table>
                            <flux:table.columns>
                                <flux:table.column class="min-w-40 px-4 py-3">Nomor resi</flux:table.column>
                                <flux:table.column class="min-w-40 px-4 py-3">Jenis surat</flux:table.column>
                                <flux:table.column class="min-w-40 px-4 py-3">Status</flux:table.column>
                                <flux:table.column class="min-w-36 px-4 py-3">Diajukan</flux:table.column>
                            </flux:table.columns>
                            <flux:table.rows>
                                @foreach ($surats as $surat)
                                    <flux:table.row :key="$surat->id">
                                        <flux:table.cell class="px-4 py-3 font-mono">{{ $surat->no_resi }}</flux:table.cell>
                                        <flux:table.cell class="px-4 py-3">{{ $surat->jenis->label() }}</flux:table.cell>
                                        <flux:table.cell class="px-4 py-3"><flux:badge size="sm" :color="$surat->status->warna()">{{ $surat->status->label() }}</flux:badge></flux:table.cell>
                                        <flux:table.cell class="px-4 py-3">{{ $surat->created_at?->translatedFormat('d F Y') ?: '—' }}</flux:table.cell>
                                    </flux:table.row>
                                @endforeach
                            </flux:table.rows>
                        </flux:table>
                    </x-table-card>
                @endif
            @endif
        </flux:card>
    </section>
</div>