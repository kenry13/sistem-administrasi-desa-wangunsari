<!DOCTYPE html>
<html lang="id">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-50 text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100">
        <main class="grid min-h-screen place-items-center px-4 py-10">
            <section class="w-full max-w-lg space-y-6 text-center" aria-labelledby="error-title">
                <div class="mx-auto grid size-20 place-items-center rounded-2xl bg-emerald-100 text-2xl font-bold text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200">
                    403
                </div>

                <div class="space-y-3">
                    <flux:heading id="error-title" level="1">Akses ditolak</flux:heading>
                    <flux:text>
                        Maaf, Anda tidak memiliki izin untuk membuka halaman ini.
                    </flux:text>
                </div>

                <flux:button variant="primary" :href="route('dashboard')" wire:navigate>
                    Kembali ke beranda
                </flux:button>
            </section>
        </main>

        @fluxScripts
    </body>
</html>
