<?php

use App\Actions\Pengguna\AktifkanPengguna;
use App\Actions\Pengguna\BuatPengguna;
use App\Actions\Pengguna\NonaktifkanPengguna;
use App\Actions\Pengguna\ResetKataSandi;
use App\Actions\Pengguna\UbahPengguna;
use App\Contracts\Pengguna\PenggunaRepositoryInterface;
use App\DataTransferObjects\Pengguna\BuatPenggunaResult;
use App\DataTransferObjects\Pengguna\PenggunaData;
use App\DataTransferObjects\Pengguna\PenggunaListFilter;
use App\Enums\RoleKode;
use App\Livewire\Forms\PenggunaForm;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Pengguna')] class extends Component {
    use WithPagination;

    public PenggunaForm $form;

    public string $search = '';

    public string $roleFilter = '';

    public string $statusFilter = 'all';

    public string $residentSearch = '';

    public ?string $selectedPendudukLabel = null;

    public ?int $editingUserId = null;

    public ?string $temporaryPassword = null;

    public ?int $deactivationUserId = null;

    public ?string $deactivationUserName = null;

    public bool $showForm = false;

    public bool $showTemporaryPassword = false;

    public bool $showDeactivationConfirmation = false;

    private PenggunaRepositoryInterface $pengguna;

    public function boot(PenggunaRepositoryInterface $pengguna): void
    {
        $this->pengguna = $pengguna;
    }

    public function mount(): void
    {
        $this->authorize('viewAny', User::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRoleFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function users(): LengthAwarePaginator
    {
        $isActive = match ($this->statusFilter) {
            'active' => true,
            'inactive' => false,
            default => null,
        };

        return $this->pengguna->paginateUsers(new PenggunaListFilter(
            search: trim($this->search),
            roleName: $this->roleFilter !== '' ? $this->roleFilter : null,
            isActive: $isActive,
        ));
    }

    /** @return Collection<int, \App\Models\Penduduk> */
    #[Computed]
    public function pendudukMatches(): Collection
    {
        if (trim($this->residentSearch) === '') {
            return collect();
        }

        return $this->pengguna->searchPenduduks(
            trim($this->residentSearch),
            $this->editingUserId,
            $this->form->pendudukId,
        );
    }

    /** @return list<RoleKode> */
    #[Computed]
    public function roleOptions(): array
    {
        return RoleKode::cases();
    }

    public function openCreate(): void
    {
        $this->authorize('create', User::class);
        $this->resetForm();
        $this->showForm = true;
    }

    public function editUser(int $userId): void
    {
        $user = $this->pengguna->findUser($userId);
        $this->authorize('update', $user);
        $this->resetForm();

        $this->editingUserId = $user->getKey();
        $this->form->fill([
            'name' => $user->name,
            'email' => $user->email,
            'nik' => $user->nik,
            'pendudukId' => $user->penduduk?->getKey(),
            'roleNames' => $user->getRoleNames()->all(),
        ]);
        $this->selectedPendudukLabel = $user->penduduk?->nama;
        $this->showForm = true;
    }

    public function selectPenduduk(int $pendudukId): void
    {
        $penduduk = $this->pengguna->searchPenduduks(
            '',
            $this->editingUserId,
            $pendudukId,
        )->firstWhere('id', $pendudukId);

        abort_unless($penduduk !== null, 404);

        $this->form->pendudukId = $penduduk->getKey();
        $this->form->nik = $penduduk->nik;
        $this->selectedPendudukLabel = $penduduk->nama;
        $this->residentSearch = '';
        unset($this->pendudukMatches);
    }

    public function unlinkPenduduk(): void
    {
        $this->form->pendudukId = null;
        $this->selectedPendudukLabel = null;
        unset($this->pendudukMatches);
    }

    public function save(BuatPengguna $buatPengguna, UbahPengguna $ubahPengguna): void
    {
        $this->authorize($this->editingUserId === null ? 'create' : 'update', $this->editingUserId === null
            ? User::class
            : $this->pengguna->findUser($this->editingUserId));

        $this->form->email = $this->form->email === null || trim($this->form->email) === ''
            ? null
            : Str::lower(trim($this->form->email));
        $this->form->nik = $this->form->nik === null || trim($this->form->nik) === ''
            ? null
            : trim($this->form->nik);
        $this->form->temporaryPassword = $this->form->temporaryPassword === null || $this->form->temporaryPassword === ''
            ? null
            : $this->form->temporaryPassword;

        $validated = $this->form->validate($this->form->rules($this->editingUserId));
        $data = new PenggunaData(
            name: trim($validated['name']),
            email: $validated['email'] ?? null,
            nik: $validated['nik'] ?? null,
            pendudukId: isset($validated['pendudukId']) ? (int) $validated['pendudukId'] : null,
            roleNames: array_values(array_unique($validated['roleNames'])),
            temporaryPassword: $this->editingUserId === null
                ? ($validated['temporaryPassword'] ?? null)
                : null,
        );

        if ($this->editingUserId === null) {
            $result = $buatPengguna->handle($this->actor(), $data);
            $this->temporaryPassword = $result->temporaryPassword;
            $this->showTemporaryPassword = $result->temporaryPassword !== null;
            Flux::toast(variant: 'success', text: 'Pengguna berhasil ditambahkan.');
        } else {
            $target = $this->pengguna->findUser($this->editingUserId);
            $ubahPengguna->handle($this->actor(), $target, $data);
            Flux::toast(variant: 'success', text: 'Data pengguna berhasil diperbarui.');
        }

        $this->showForm = false;
        $this->resetForm();
        $this->resetPage();
        unset($this->users);
    }

    public function toggleActive(
        int $userId,
        AktifkanPengguna $aktifkanPengguna,
        NonaktifkanPengguna $nonaktifkanPengguna,
    ): void {
        $target = $this->pengguna->findUser($userId);
        $this->authorize('toggleActive', $target);

        if ($target->is_active) {
            $nonaktifkanPengguna->handle($this->actor(), $target);
            Flux::toast(variant: 'success', text: 'Akun pengguna dinonaktifkan.');
        } else {
            $aktifkanPengguna->handle($this->actor(), $target);
            Flux::toast(variant: 'success', text: 'Akun pengguna diaktifkan.');
        }

        unset($this->users);
    }

    public function requestDeactivation(int $userId): void
    {
        $target = $this->pengguna->findUser($userId);
        $this->authorize('toggleActive', $target);
        abort_unless($target->is_active, 404);

        $this->deactivationUserId = $target->getKey();
        $this->deactivationUserName = $target->name;
        $this->showDeactivationConfirmation = true;
    }

    public function confirmDeactivation(NonaktifkanPengguna $nonaktifkanPengguna): void
    {
        abort_unless($this->deactivationUserId !== null, 404);

        $target = $this->pengguna->findUser($this->deactivationUserId);
        $this->authorize('toggleActive', $target);
        abort_unless($target->is_active, 404);

        $nonaktifkanPengguna->handle($this->actor(), $target);
        $this->clearDeactivationConfirmation();
        Flux::toast(variant: 'success', text: 'Akun pengguna dinonaktifkan.');

        unset($this->users);
    }

    public function clearDeactivationConfirmation(): void
    {
        $this->deactivationUserId = null;
        $this->deactivationUserName = null;
        $this->showDeactivationConfirmation = false;
    }

    public function resetPassword(int $userId, ResetKataSandi $resetKataSandi): void
    {
        $target = $this->pengguna->findUser($userId);
        $this->authorize('resetPassword', $target);

        $this->temporaryPassword = $resetKataSandi->handle($this->actor(), $target);
        $this->showTemporaryPassword = true;
    }

    public function clearTemporaryPassword(): void
    {
        $this->temporaryPassword = null;
        $this->showTemporaryPassword = false;
    }

    public function render(): View
    {
        return $this->view([
            'users' => $this->users,
            'roleOptions' => $this->roleOptions,
            'pendudukMatches' => $this->pendudukMatches,
        ]);
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->form->reset();
        $this->editingUserId = null;
        $this->residentSearch = '';
        $this->selectedPendudukLabel = null;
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
            <flux:heading id="page-title" level="1">Pengguna</flux:heading>
            <flux:text>Kelola akun, role, dan status akses pengguna desa.</flux:text>
        </div>

        <flux:button variant="primary" icon="plus" wire:click="openCreate">
            Tambah Pengguna
        </flux:button>
    </header>

    <flux:card class="space-y-4">
        <div class="grid gap-4 md:grid-cols-3">
            <flux:input
                wire:model.live.debounce.300ms="search"
                label="Pencarian"
                placeholder="Nama, email, atau NIK"
                icon="magnifying-glass"
            />

            <flux:select wire:model.live="roleFilter" label="Role">
                <flux:select.option value="">Semua role</flux:select.option>
                @foreach ($roleOptions as $role)
                    <flux:select.option value="{{ $role->label() }}">{{ $role->label() }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model.live="statusFilter" label="Status akun">
                <flux:select.option value="all">Semua status</flux:select.option>
                <flux:select.option value="active">Aktif</flux:select.option>
                <flux:select.option value="inactive">Nonaktif</flux:select.option>
            </flux:select>
        </div>
    </flux:card>

    <flux:card class="overflow-hidden p-0">
        @if ($users->isEmpty())
            <div class="flex min-h-64 flex-col items-center justify-center gap-3 px-6 py-10 text-center">
                <flux:icon icon="user-group" class="size-10 text-zinc-400 dark:text-zinc-500" />
                <div class="space-y-1">
                    <flux:heading level="2">Belum ada pengguna</flux:heading>
                    <flux:text>Ubah pencarian atau tambahkan akun pengguna baru.</flux:text>
                </div>
            </div>
        @else
            <flux:table
                :paginate="$users"
                container:class="max-h-[70vh] min-w-0 overflow-x-auto"
                pagination:class="mt-3 px-4 pb-4"
            >
                <flux:table.columns>
                    <flux:table.column class="min-w-40 px-4 py-3 first:ps-4 last:pe-4">Nama</flux:table.column>
                    <flux:table.column class="min-w-52 px-4 py-3 first:ps-4 last:pe-4">Email / NIK</flux:table.column>
                    <flux:table.column class="min-w-40 px-4 py-3 first:ps-4 last:pe-4">Role</flux:table.column>
                    <flux:table.column class="min-w-28 px-4 py-3 first:ps-4 last:pe-4">Status</flux:table.column>
                    <flux:table.column align="end" class="min-w-20 px-4 py-3 first:ps-4 last:pe-4">
                        Tindakan
                    </flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($users as $user)
                        <flux:table.row :key="$user->id">
                            <flux:table.cell variant="strong" class="px-4 py-4 first:ps-4 last:pe-4">
                                {{ $user->name }}
                            </flux:table.cell>
                            <flux:table.cell class="px-4 py-4 first:ps-4 last:pe-4">
                                <div class="grid gap-1">
                                    <span>{{ $user->email ?? 'Tanpa email' }}</span>
                                    <span class="text-xs text-zinc-500 dark:text-zinc-400">
                                        {{ $user->nik ? substr($user->nik, 0, 4).'••••••••'.substr($user->nik, -4) : 'Tanpa NIK' }}
                                    </span>
                                </div>
                            </flux:table.cell>
                            <flux:table.cell class="px-4 py-4 first:ps-4 last:pe-4">
                                <div class="flex max-w-64 flex-wrap gap-1">
                                    @foreach ($user->roles as $role)
                                        <flux:badge size="sm" color="zinc">{{ $role->name }}</flux:badge>
                                    @endforeach
                                </div>
                            </flux:table.cell>
                            <flux:table.cell class="px-4 py-4 first:ps-4 last:pe-4">
                                <flux:badge :color="$user->is_active ? 'green' : 'red'" size="sm">
                                    {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell align="end" class="px-4 py-4 first:ps-4 last:pe-4">
                                <flux:dropdown position="bottom" align="end">
                                    <flux:button
                                        size="sm"
                                        variant="ghost"
                                        icon="ellipsis-vertical"
                                        aria-label="Tindakan untuk {{ $user->name }}"
                                        class="min-h-11 min-w-11"
                                    />

                                    <flux:menu>
                                        <flux:menu.item
                                            icon="pencil-square"
                                            wire:click="editUser({{ $user->id }})"
                                        >
                                            Ubah
                                        </flux:menu.item>
                                        <flux:menu.item
                                            icon="key"
                                            wire:click="resetPassword({{ $user->id }})"
                                        >
                                            Reset kata sandi
                                        </flux:menu.item>
                                        @if ($user->is_active)
                                            <flux:menu.item
                                                variant="danger"
                                                icon="no-symbol"
                                                wire:click="requestDeactivation({{ $user->id }})"
                                            >
                                                Nonaktifkan
                                            </flux:menu.item>
                                        @else
                                            <flux:menu.item
                                                icon="check-circle"
                                                wire:click="toggleActive({{ $user->id }})"
                                            >
                                                Aktifkan
                                            </flux:menu.item>
                                        @endif
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @endif
    </flux:card>

    <flux:modal name="pengguna-form" wire:model.self="showForm" class="max-w-2xl">
        <form wire:submit="save" class="space-y-6">
            <div class="space-y-1">
                <flux:heading size="lg">{{ $editingUserId === null ? 'Tambah Pengguna' : 'Ubah Pengguna' }}</flux:heading>
                <flux:text>Isi email atau NIK sebagai identitas untuk masuk.</flux:text>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:field>
                    <flux:label>Nama</flux:label>
                    <flux:input wire:model="form.name" autocomplete="name" />
                    <flux:error name="form.name" />
                </flux:field>

                <flux:field>
                    <flux:label>Email (opsional)</flux:label>
                    <flux:input wire:model="form.email" type="email" autocomplete="email" />
                    <flux:error name="form.email" />
                </flux:field>
            </div>

            <flux:field>
                <flux:label>Tautkan ke Penduduk (opsional)</flux:label>
                <flux:input
                    wire:model.live.debounce.300ms="residentSearch"
                    placeholder="Cari nama atau NIK Penduduk"
                    icon="magnifying-glass"
                />
                <flux:error name="form.pendudukId" />
                @if ($selectedPendudukLabel !== null)
                    <div class="flex items-center justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm dark:border-emerald-900 dark:bg-emerald-950/40">
                        <span class="text-emerald-900 dark:text-emerald-100">
                            Tertaut: {{ $selectedPendudukLabel }}. NIK akun mengikuti NIK Penduduk.
                        </span>
                        <flux:button size="sm" variant="ghost" type="button" wire:click="unlinkPenduduk">
                            Lepas
                        </flux:button>
                    </div>
                @endif
                @if ($pendudukMatches->isNotEmpty())
                    <div class="max-h-48 overflow-y-auto rounded-lg border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                        @foreach ($pendudukMatches as $penduduk)
                            <button
                                type="button"
                                wire:key="penduduk-option-{{ $penduduk->id }}"
                                wire:click="selectPenduduk({{ $penduduk->id }})"
                                class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left text-sm hover:bg-emerald-50 focus-visible:outline-2 focus-visible:outline-emerald-600 dark:hover:bg-emerald-950/50"
                            >
                                <span>{{ $penduduk->nama }}</span>
                                <span class="text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ substr($penduduk->nik, 0, 4).'••••••••'.substr($penduduk->nik, -4) }}
                                </span>
                            </button>
                        @endforeach
                    </div>
                @elseif (trim($residentSearch) !== '' && $selectedPendudukLabel === null)
                    <flux:text class="text-sm">Penduduk tidak ditemukan atau sudah tertaut ke akun lain.</flux:text>
                @endif
            </flux:field>

            <flux:field>
                <flux:label>NIK (opsional, 16 digit)</flux:label>
                <flux:input wire:model="form.nik" inputmode="numeric" maxlength="16" :readonly="$form->pendudukId !== null" />
                <flux:error name="form.nik" />
            </flux:field>

            @if ($editingUserId === null)
                <flux:field>
                    <flux:label>Kata sandi sementara (opsional)</flux:label>
                    <flux:input wire:model="form.temporaryPassword" type="password" viewable autocomplete="new-password" />
                    <flux:description>Kosongkan untuk membuat kata sandi acak yang ditampilkan satu kali.</flux:description>
                    <flux:error name="form.temporaryPassword" />
                </flux:field>
            @endif

            <flux:field>
                <flux:label>Role</flux:label>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($roleOptions as $role)
                        <label
                            wire:key="role-option-{{ $role->value }}"
                            class="flex cursor-pointer items-center gap-3 rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700"
                        >
                            <input
                                type="checkbox"
                                wire:model="form.roleNames"
                                value="{{ $role->label() }}"
                                class="size-4 rounded border-zinc-300 text-emerald-700 focus:ring-emerald-600 dark:border-zinc-600 dark:bg-zinc-800"
                            />
                            <span>{{ $role->label() }}</span>
                        </label>
                    @endforeach
                </div>
                <flux:error name="form.roleNames" />
                <flux:error name="form.roleNames.*" />
            </flux:field>

            <div class="flex flex-col-reverse justify-end gap-3 sm:flex-row">
                <flux:modal.close>
                    <flux:button type="button" variant="ghost">Batal</flux:button>
                </flux:modal.close>
                <flux:button variant="primary" type="submit" wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.remove wire:target="save">Simpan</span>
                    <span wire:loading wire:target="save">Menyimpan...</span>
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal
        name="kata-sandi-sementara"
        wire:model.self="showTemporaryPassword"
        @close="clearTemporaryPassword"
        class="max-w-lg"
    >
        <div class="space-y-5">
            <div class="space-y-1">
                <flux:heading size="lg">Kata sandi sementara</flux:heading>
                <flux:text>Simpan sekarang. Kata sandi ini tidak dapat ditampilkan kembali setelah modal ditutup.</flux:text>
            </div>

            @if ($temporaryPassword !== null)
                <div class="select-all rounded-lg border border-emerald-200 bg-emerald-50 p-4 font-mono text-lg text-emerald-950 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-100">
                    {{ $temporaryPassword }}
                </div>
            @endif

            <div class="flex justify-end">
                <flux:modal.close>
                    <flux:button variant="primary" type="button">Selesai</flux:button>
                </flux:modal.close>
            </div>
        </div>
    </flux:modal>

    <flux:modal
        name="nonaktifkan-pengguna"
        wire:model.self="showDeactivationConfirmation"
        @close="clearDeactivationConfirmation"
        class="max-w-lg"
    >
        <div class="space-y-5">
            <div class="space-y-2">
                <flux:heading size="lg">Nonaktifkan akun?</flux:heading>
                <flux:text>
                    Akun {{ $deactivationUserName ?? 'pengguna ini' }} tidak dapat digunakan untuk masuk sampai diaktifkan kembali.
                </flux:text>
            </div>

            <div class="flex justify-end gap-3">
                <flux:modal.close>
                    <flux:button type="button" variant="ghost">Batal</flux:button>
                </flux:modal.close>
                <flux:button
                    variant="danger"
                    wire:click="confirmDeactivation"
                    wire:loading.attr="disabled"
                    wire:target="confirmDeactivation"
                >
                    <span wire:loading.remove wire:target="confirmDeactivation">Nonaktifkan</span>
                    <span wire:loading wire:target="confirmDeactivation">Memproses...</span>
                </flux:button>
            </div>
        </div>
    </flux:modal>
</section>
