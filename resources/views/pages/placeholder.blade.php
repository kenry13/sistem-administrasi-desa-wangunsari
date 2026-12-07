<x-layouts::app :title="$title">
    <section class="mx-auto w-full max-w-5xl space-y-6 px-4 py-8 sm:px-6 lg:px-8" aria-labelledby="page-title">
        <header class="space-y-2">
            <flux:heading id="page-title" level="1">{{ $title }}</flux:heading>
            <flux:text>Informasi dan layanan desa tersedia dari menu ini.</flux:text>
        </header>

        <flux:card class="flex min-h-64 flex-col items-center justify-center gap-4 px-6 py-10 text-center">
            <flux:icon icon="wrench-screwdriver" class="size-10 text-emerald-700 dark:text-emerald-300" />
            <div class="space-y-2">
                <flux:heading level="2">Fitur ini sedang dikembangkan</flux:heading>
                <flux:text>Silakan kembali lagi nanti untuk menggunakan layanan ini.</flux:text>
            </div>
        </flux:card>
    </section>
</x-layouts::app>
