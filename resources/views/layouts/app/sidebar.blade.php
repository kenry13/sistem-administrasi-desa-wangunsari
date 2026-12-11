<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                @can('dashboard.lihat')
                    <flux:sidebar.item
                        icon="home"
                        data-menu-route="dashboard"
                        :href="route('dashboard')"
                        :current="request()->routeIs('dashboard')"
                        wire:navigate
                    >
                        Dashboard
                    </flux:sidebar.item>
                @endcan

                @canany([
                    'surat.ajukan',
                    'surat.lihat-sendiri',
                    'surat.proses-rt',
                    'surat.proses-rw',
                    'surat.proses-desa',
                    'surat.arsip',
                ])
                    <flux:sidebar.group
                        heading="Layanan Surat"
                        class="mt-4 [&>div:first-child]:px-3 [&>div:first-child]:py-2 [&>div:first-child]:text-xs [&>div:first-child]:font-semibold [&>div:first-child]:uppercase [&>div:first-child]:tracking-wider [&>div:first-child]:text-zinc-500 dark:[&>div:first-child]:text-zinc-400"
                    >
                        @can('surat.ajukan')
                            <flux:sidebar.item
                                icon="document-plus"
                                data-menu-route="surat.pengajuan"
                                :href="route('surat.pengajuan')"
                                :current="request()->routeIs('surat.pengajuan')"
                                wire:navigate
                            >
                                Pengajuan Surat
                            </flux:sidebar.item>
                        @endcan

                        @can('surat.lihat-sendiri')
                            <flux:sidebar.item
                                icon="magnifying-glass"
                                data-menu-route="surat.pelacakan"
                                :href="route('surat.pelacakan')"
                                :current="request()->routeIs('surat.pelacakan')"
                                wire:navigate
                            >
                                Pelacakan Surat
                            </flux:sidebar.item>
                        @endcan

                        @canany(['surat.proses-rt', 'surat.proses-rw', 'surat.proses-desa'])
                            <flux:sidebar.item
                                icon="inbox"
                                data-menu-route="surat.antrean"
                                :href="route('surat.antrean')"
                                :current="request()->routeIs('surat.antrean')"
                                wire:navigate
                            >
                                Antrean Surat
                            </flux:sidebar.item>
                        @endcanany

                        @can('viewAny', \App\Models\Surat\Surat::class)
                            <flux:sidebar.item
                                icon="archive-box"
                                data-menu-route="surat.arsip"
                                :href="route('surat.arsip')"
                                :current="request()->routeIs('surat.arsip')"
                                wire:navigate
                            >
                                Arsip Surat
                            </flux:sidebar.item>
                        @endcan
                    </flux:sidebar.group>
                @endcanany

                @canany(['penduduk.lihat', 'mutasi.lihat'])
                    <flux:sidebar.group
                        heading="Data Kependudukan"
                        class="mt-4 [&>div:first-child]:px-3 [&>div:first-child]:py-2 [&>div:first-child]:text-xs [&>div:first-child]:font-semibold [&>div:first-child]:uppercase [&>div:first-child]:tracking-wider [&>div:first-child]:text-zinc-500 dark:[&>div:first-child]:text-zinc-400"
                    >
                        @can('penduduk.lihat')
                            <flux:sidebar.item
                                icon="users"
                                data-menu-route="penduduk.index"
                                :href="route('penduduk.index')"
                                :current="request()->routeIs('penduduk.index')"
                                wire:navigate
                            >
                                Penduduk
                            </flux:sidebar.item>
                        @endcan

                        @can('mutasi.lihat')
                            <flux:sidebar.item
                                icon="arrow-down-tray"
                                data-menu-route="mutasi.masuk"
                                :href="route('mutasi.masuk')"
                                :current="request()->routeIs('mutasi.masuk')"
                                wire:navigate
                            >
                                Penduduk Masuk
                            </flux:sidebar.item>

                            <flux:sidebar.item
                                icon="arrow-up-tray"
                                data-menu-route="mutasi.keluar"
                                :href="route('mutasi.keluar')"
                                :current="request()->routeIs('mutasi.keluar')"
                                wire:navigate
                            >
                                Penduduk Keluar
                            </flux:sidebar.item>
                        @endcan
                    </flux:sidebar.group>
                @endcanany

                @canany(['pegawai.kelola', 'wilayah.kelola', 'pengaturan.kelola', 'laporan.lihat'])
                    <flux:sidebar.group
                        heading="Administrasi"
                        class="mt-4 [&>div:first-child]:px-3 [&>div:first-child]:py-2 [&>div:first-child]:text-xs [&>div:first-child]:font-semibold [&>div:first-child]:uppercase [&>div:first-child]:tracking-wider [&>div:first-child]:text-zinc-500 dark:[&>div:first-child]:text-zinc-400"
                    >
                        @can('pegawai.kelola')
                            <flux:sidebar.item
                                icon="briefcase"
                                data-menu-route="pegawai.index"
                                :href="route('pegawai.index')"
                                :current="request()->routeIs('pegawai.index')"
                                wire:navigate
                            >
                                Kepegawaian
                            </flux:sidebar.item>
                        @endcan

                        @can('wilayah.kelola')
                            <flux:sidebar.item
                                icon="map"
                                data-menu-route="wilayah.index"
                                :href="route('wilayah.index')"
                                :current="request()->routeIs('wilayah.index')"
                                wire:navigate
                            >
                                RT/RW
                            </flux:sidebar.item>
                        @endcan

                        @can('pengaturan.kelola')
                            <flux:sidebar.item
                                icon="cog-6-tooth"
                                data-menu-route="pengaturan.index"
                                :href="route('pengaturan.index')"
                                :current="request()->routeIs('pengaturan.index')"
                                wire:navigate
                            >
                                Pengaturan
                            </flux:sidebar.item>
                        @endcan

                        @can('laporan.lihat')
                            <flux:sidebar.item
                                icon="chart-bar"
                                data-menu-route="laporan.index"
                                :href="route('laporan.index')"
                                :current="request()->routeIs('laporan.index')"
                                wire:navigate
                            >
                                Laporan
                            </flux:sidebar.item>
                        @endcan
                    </flux:sidebar.group>
                @endcanany

                @canany(['pengguna.kelola', 'akses.kelola'])
                    <flux:sidebar.group
                        heading="Peralatan"
                        class="mt-4 [&>div:first-child]:px-3 [&>div:first-child]:py-2 [&>div:first-child]:text-xs [&>div:first-child]:font-semibold [&>div:first-child]:uppercase [&>div:first-child]:tracking-wider [&>div:first-child]:text-zinc-500 dark:[&>div:first-child]:text-zinc-400"
                    >
                        @can('pengguna.kelola')
                            <flux:sidebar.item
                                icon="user-group"
                                data-menu-route="pengguna.index"
                                :href="route('pengguna.index')"
                                :current="request()->routeIs('pengguna.index')"
                                wire:navigate
                            >
                                Pengguna
                            </flux:sidebar.item>
                        @endcan

                        @can('akses.kelola')
                            <flux:sidebar.item
                                icon="key"
                                data-menu-route="akses.index"
                                :href="route('akses.index')"
                                :current="request()->routeIs('akses.index')"
                                wire:navigate
                            >
                                Akses Pengguna
                            </flux:sidebar.item>
                        @endcan
                    </flux:sidebar.group>
                @endcanany

                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf
                    <button
                        type="submit"
                        class="flex min-h-11 w-full items-center gap-3 rounded-lg px-3 py-2 text-start text-sm text-zinc-700 transition hover:bg-zinc-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:text-zinc-300 dark:hover:bg-zinc-800"
                        data-test="sidebar-logout-button"
                    >
                        <flux:icon icon="arrow-right-start-on-rectangle" class="size-4" />
                        Keluar
                    </button>
                </form>
            </flux:sidebar.nav>

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <flux:header container class="border-b border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 lg:hidden">
            <flux:sidebar.toggle icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="user-circle" wire:navigate>
                            Pengaturan Akun
                        </flux:menu.item>
                        <flux:menu.item :href="route('password.change')" icon="lock-closed" wire:navigate>
                            Ganti Kata Sandi
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            Keluar
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        @if (auth()->user()->hasRole('Penduduk'))
            {{ $slot }}

            <nav
                aria-label="Navigasi bawah"
                class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-4 border-t border-zinc-200 bg-white/95 pb-[env(safe-area-inset-bottom)] shadow-lg backdrop-blur dark:border-zinc-700 dark:bg-zinc-900/95 lg:hidden"
                data-test="resident-bottom-navigation"
            >
                @foreach ([
                    ['label' => 'Beranda', 'route' => 'dashboard', 'icon' => 'home'],
                    ['label' => 'Ajukan', 'route' => 'surat.pengajuan', 'icon' => 'document-plus'],
                    ['label' => 'Lacak', 'route' => 'surat.pelacakan', 'icon' => 'magnifying-glass'],
                    ['label' => 'Akun', 'route' => 'profile.edit', 'icon' => 'user-circle'],
                ] as $item)
                    <a
                        href="{{ route($item['route']) }}"
                        aria-current="{{ request()->routeIs($item['route']) ? 'page' : 'false' }}"
                        class="{{ request()->routeIs($item['route']) ? 'text-emerald-700 dark:text-emerald-300' : 'text-zinc-600 dark:text-zinc-300' }} flex min-h-16 flex-col items-center justify-center gap-1 px-2 text-xs font-medium focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-emerald-600"
                        wire:navigate
                    >
                        <flux:icon :icon="$item['icon']" class="size-5" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>
        @else
            {{ $slot }}
        @endif

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
