<?php

use App\Actions\Akses\SinkronIzin;
use App\Contracts\Akses\AksesRepositoryInterface;
use App\Enums\RoleKode;
use App\Livewire\Forms\AksesForm;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

new #[Title('Akses Pengguna')] class extends Component {
    private const MENU_ITEMS = [
        ['group' => 'Utama', 'label' => 'Dashboard', 'permissions' => ['dashboard.lihat']],
        ['group' => 'Layanan Surat', 'label' => 'Pengajuan Surat', 'permissions' => ['surat.ajukan']],
        ['group' => 'Layanan Surat', 'label' => 'Pelacakan Surat', 'permissions' => ['surat.lihat-sendiri']],
        ['group' => 'Layanan Surat', 'label' => 'Antrean Surat', 'permissions' => ['surat.proses-rt', 'surat.proses-rw', 'surat.proses-desa']],
        ['group' => 'Layanan Surat', 'label' => 'Arsip Surat', 'permissions' => ['surat.arsip']],
        ['group' => 'Data Kependudukan', 'label' => 'Penduduk', 'permissions' => ['penduduk.lihat']],
        ['group' => 'Data Kependudukan', 'label' => 'Penduduk Masuk', 'permissions' => ['mutasi.lihat']],
        ['group' => 'Data Kependudukan', 'label' => 'Penduduk Keluar', 'permissions' => ['mutasi.lihat']],
        ['group' => 'Administrasi', 'label' => 'Kepegawaian', 'permissions' => ['pegawai.kelola']],
        ['group' => 'Administrasi', 'label' => 'RT/RW', 'permissions' => ['wilayah.kelola']],
        ['group' => 'Administrasi', 'label' => 'Pengaturan', 'permissions' => ['pengaturan.kelola']],
        ['group' => 'Administrasi', 'label' => 'Laporan', 'permissions' => ['laporan.lihat']],
        ['group' => 'Peralatan', 'label' => 'Pengguna', 'permissions' => ['pengguna.kelola']],
        ['group' => 'Peralatan', 'label' => 'Akses Pengguna', 'permissions' => ['akses.kelola']],
    ];

    public AksesForm $form;

    public string $selectedRole = 'Administrator';

    private AksesRepositoryInterface $akses;

    public function boot(AksesRepositoryInterface $akses): void
    {
        $this->akses = $akses;
    }

    public function mount(): void
    {
        $this->authorize('manageAccess', User::class);
        $this->form->roleName = $this->selectedRole;
    }

    public function updatedSelectedRole(): void
    {
        $this->form->roleName = $this->selectedRole;
        unset($this->selectedRoleModel, $this->permissionGroups, $this->menuPreview);
    }

    /** @return array{roles: Collection<string, Role>, permissions: Collection<int, Permission>} */
    #[Computed]
    public function matrix(): array
    {
        return $this->akses->permissionMatrix();
    }

    #[Computed]
    public function selectedRoleModel(): ?Role
    {
        return $this->matrix['roles']->get($this->selectedRole);
    }

    /** @return Collection<string, Collection<int, Permission>> */
    #[Computed]
    public function permissionGroups(): Collection
    {
        return $this->matrix['permissions']->groupBy(
            fn (Permission $permission): string => Str::before($permission->name, '.'),
        );
    }

    /**
     * @return array<string, list<array{label: string, permissions: list<string>}>>
     */
    #[Computed]
    public function menuPreview(): array
    {
        $role = $this->selectedRoleModel;

        if ($role === null) {
            return [];
        }

        $rolePermissions = $role->permissions->pluck('name')->all();
        $preview = [];

        foreach (self::MENU_ITEMS as $menuItem) {
            if (array_intersect($menuItem['permissions'], $rolePermissions) === []) {
                continue;
            }

            $preview[$menuItem['group']][] = [
                'label' => $menuItem['label'],
                'permissions' => $menuItem['permissions'],
            ];
        }

        return $preview;
    }

    public function togglePermission(string $roleName, string $permissionName, SinkronIzin $sinkronIzin): void
    {
        $this->authorize('manageAccess', User::class);

        $this->form->roleName = $roleName;
        $this->form->permissionName = $permissionName;
        $validated = $this->form->validate();

        $role = $this->matrix['roles']->get($validated['roleName']);
        $permission = $this->matrix['permissions']->firstWhere('name', $validated['permissionName']);

        abort_unless($role instanceof Role && $permission instanceof Permission, 404);
        $this->authorize('managePermission', [User::class, $role, $permission]);

        $granted = ! $role->hasPermissionTo($permission->name, 'web');
        $changed = $sinkronIzin->handle($this->actor(), $role->name, $permission->name, $granted);

        unset($this->matrix, $this->selectedRoleModel, $this->permissionGroups, $this->menuPreview);

        if ($changed) {
            Flux::toast(variant: 'success', text: 'Izin role berhasil diperbarui.');
        }
    }

    public function permissionLabel(Permission $permission): string
    {
        return match ($permission->name) {
            'dashboard.lihat' => 'Lihat dashboard',
            'pengguna.kelola' => 'Kelola pengguna',
            'akses.kelola' => 'Kelola akses',
            'penduduk.lihat' => 'Lihat data',
            'penduduk.kelola' => 'Kelola data',
            'mutasi.lihat' => 'Lihat mutasi',
            'mutasi.kelola' => 'Kelola mutasi',
            'wilayah.kelola' => 'Kelola wilayah',
            'pegawai.kelola' => 'Kelola pegawai',
            'surat.ajukan' => 'Ajukan surat',
            'surat.lihat-sendiri' => 'Lihat surat sendiri',
            'surat.proses-rt' => 'Proses tingkat RT',
            'surat.proses-rw' => 'Proses tingkat RW',
            'surat.proses-desa' => 'Proses tingkat desa',
            'surat.beri-nomor' => 'Beri nomor surat',
            'surat.arsip' => 'Arsip surat',
            'laporan.lihat' => 'Lihat laporan',
            'pengaturan.kelola' => 'Kelola pengaturan',
            default => $permission->name,
        };
    }

    public function moduleLabel(string $module): string
    {
        return match ($module) {
            'akses' => 'Akses',
            'dashboard' => 'Dashboard',
            'laporan' => 'Laporan',
            'mutasi' => 'Mutasi',
            'pegawai' => 'Kepegawaian',
            'penduduk' => 'Kependudukan',
            'pengaturan' => 'Pengaturan',
            'pengguna' => 'Pengguna',
            'surat' => 'Surat',
            'wilayah' => 'Wilayah',
            default => Str::headline($module),
        };
    }

    public function isLocked(Role $role, Permission $permission): bool
    {
        return $role->name === RoleKode::Administrator->label()
            && str_starts_with($permission->name, 'surat.proses-');
    }

    private function actor(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    public function render(): View
    {
        return $this->view([
            'roleOptions' => RoleKode::cases(),
            'matrix' => $this->matrix,
            'permissionGroups' => $this->permissionGroups,
            'selectedRoleModel' => $this->selectedRoleModel,
            'menuPreview' => $this->menuPreview,
        ]);
    }
}; ?>

<section class="mx-auto w-full max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8" aria-labelledby="page-title">
    <header class="space-y-2">
        <flux:heading id="page-title" level="1">Akses Pengguna</flux:heading>
        <flux:text>Atur izin berdasarkan role. Perubahan izin langsung berlaku setelah disimpan.</flux:text>
    </header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <flux:card class="min-w-0 space-y-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div class="max-w-sm">
                    <flux:select wire:model.live="selectedRole" label="Pratinjau menu untuk role">
                        @foreach ($roleOptions as $role)
                            <flux:select.option value="{{ $role->label() }}">{{ $role->label() }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
                <flux:text class="text-sm">Izin memproses surat untuk role Administrator selalu terkunci; izin arsip dapat diatur.</flux:text>
            </div>

            <div class="overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700">
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column
                            sticky
                            class="min-w-[14rem] bg-zinc-50 px-4 py-3 first:ps-4 dark:bg-zinc-900"
                        >
                            Permission
                        </flux:table.column>
                        @foreach ($roleOptions as $role)
                            <flux:table.column align="center" class="min-w-[10rem] px-4 py-3 whitespace-nowrap">
                                <span class="block min-w-[10rem] whitespace-nowrap text-center">
                                    {{ $role->label() }}
                                </span>
                            </flux:table.column>
                        @endforeach
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach ($permissionGroups as $module => $permissions)
                            <flux:table.row wire:key="permission-module-{{ $module }}">
                            <flux:table.cell
                                colspan="6"
                                class="bg-zinc-50 px-4 py-3 font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200"
                            >
                                    {{ $this->moduleLabel($module) }}
                                </flux:table.cell>
                            </flux:table.row>

                            @foreach ($permissions as $permission)
                                <flux:table.row wire:key="permission-{{ $permission->id }}">
                                    <flux:table.cell
                                        sticky
                                        class="min-w-[14rem] bg-white px-4 py-3 first:ps-4 dark:bg-zinc-900"
                                    >
                                        <div class="grid gap-0.5">
                                            <span class="font-medium">{{ $this->permissionLabel($permission) }}</span>
                                            <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ $permission->name }}</span>
                                        </div>
                                    </flux:table.cell>

                                    @foreach ($roleOptions as $roleOption)
                                        @php($role = $matrix['roles']->get($roleOption->label()))
                                        @php($locked = $role instanceof \Spatie\Permission\Models\Role && $this->isLocked($role, $permission))
                                        @php($granted = $role instanceof \Spatie\Permission\Models\Role && $role->hasPermissionTo($permission->name, 'web'))
                                        <flux:table.cell
                                            align="center"
                                            class="min-w-[10rem] px-4 py-3 text-center"
                                        >
                                            @if ($role instanceof \Spatie\Permission\Models\Role)
                                                <div class="flex min-h-10 flex-col items-center justify-center">
                                                    <button
                                                        type="button"
                                                        role="switch"
                                                        aria-label="{{ $roleOption->label() }}: {{ $permission->name }}"
                                                        aria-checked="{{ $granted ? 'true' : 'false' }}"
                                                        @disabled($locked)
                                                        @class([
                                                            'relative inline-flex h-6 w-11 items-center rounded-full transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600',
                                                            'bg-emerald-600' => $granted && ! $locked,
                                                            'bg-zinc-300 dark:bg-zinc-600' => ! $granted || $locked,
                                                            'cursor-not-allowed opacity-60' => $locked,
                                                        ])
                                                        wire:click="togglePermission(@js($roleOption->label()), @js($permission->name))"
                                                    >
                                                        <span
                                                            @class([
                                                                'inline-block size-4 rounded-full bg-white shadow transition',
                                                                'translate-x-6' => $granted,
                                                                'translate-x-1' => ! $granted,
                                                            ])
                                                        ></span>
                                                    </button>
                                                    @if ($locked)
                                                        <span class="mt-1 block text-xs text-zinc-500 dark:text-zinc-400">
                                                            Terkunci
                                                        </span>
                                                    @endif
                                                </div>
                                            @endif
                                        </flux:table.cell>
                                    @endforeach
                                </flux:table.row>
                            @endforeach
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            </div>
        </flux:card>

        <flux:card class="space-y-4 self-start">
            <div class="space-y-1">
                <flux:heading level="2">Pratinjau menu</flux:heading>
                <flux:text>{{ $selectedRoleModel?->name ?? 'Role tidak ditemukan' }}</flux:text>
            </div>

            @forelse ($menuPreview as $group => $items)
                <div class="space-y-2">
                    <flux:heading level="3" size="sm">{{ $group }}</flux:heading>
                    <ul class="space-y-1 text-sm text-zinc-700 dark:text-zinc-300">
                        @foreach ($items as $item)
                            <li
                                wire:key="preview-{{ $loop->parent->index }}-{{ $loop->index }}"
                                data-menu-preview-item="{{ $item['label'] }}"
                                class="flex items-center gap-2"
                            >
                                <flux:icon icon="check-circle" class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                <span>{{ $item['label'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @empty
                <div class="flex min-h-32 flex-col items-center justify-center gap-2 rounded-lg border border-dashed border-zinc-300 px-4 py-6 text-center dark:border-zinc-700">
                    <flux:icon icon="rectangle-stack" class="size-8 text-zinc-400 dark:text-zinc-500" />
                    <flux:text class="text-sm">Role ini belum memiliki menu yang dapat ditampilkan.</flux:text>
                </div>
            @endforelse
        </flux:card>
    </div>
</section>
