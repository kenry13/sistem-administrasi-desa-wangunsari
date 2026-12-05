<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white text-zinc-900 antialiased dark:bg-zinc-950 dark:text-zinc-100">
        <div class="grid min-h-screen lg:grid-cols-2">
            <main class="flex min-h-screen items-center justify-center px-6 py-10 sm:px-10 lg:px-16">
                <div class="w-full max-w-md">
                    <div class="mb-8 text-center lg:hidden">
                        <p class="text-sm font-semibold tracking-[0.2em] text-emerald-700 dark:text-emerald-400">SID WANGUNSARI</p>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Sistem Informasi Desa Wangunsari</p>
                    </div>
                    {{ $slot }}
                </div>
            </main>

            <aside class="relative hidden min-h-screen flex-col justify-between overflow-hidden bg-emerald-700 px-12 py-14 text-white dark:bg-emerald-950 lg:flex">
                <div class="absolute -end-24 -top-24 size-96 rounded-full bg-emerald-500/30 blur-3xl"></div>
                <div class="relative flex size-14 items-center justify-center rounded-2xl border border-white/25 bg-white/10 text-lg font-bold tracking-wider">
                    SID
                </div>
                <div class="relative max-w-lg">
                    <p class="mb-4 text-sm font-semibold tracking-[0.2em] text-emerald-100">SISTEM INFORMASI DESA</p>
                    <h2 class="text-4xl font-semibold tracking-tight">SID Wangunsari</h2>
                    <p class="mt-4 text-lg leading-relaxed text-emerald-50">Sistem Informasi Desa Wangunsari</p>
                </div>
                <p class="relative text-sm text-emerald-100">Melayani warga dengan mudah dan transparan.</p>
            </aside>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
