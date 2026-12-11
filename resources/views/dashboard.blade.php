<x-layouts::app :title="__('Dashboard')">
    <section class="mx-auto w-full max-w-6xl space-y-8 px-4 py-8 sm:px-6 lg:px-8" data-test="dashboard">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-2">
                <flux:heading level="1">Dashboard</flux:heading>
                <flux:text>Ringkasan layanan dan kegiatan desa.</flux:text>
            </div>

            @if (auth()->user()->can('surat.ajukan'))
                <flux:button
                    variant="primary"
                    icon="document-plus"
                    :href="route('surat.pengajuan')"
                    wire:navigate
                >
                    Ajukan surat
                </flux:button>
            @endif
        </header>

        @if ($cards !== [])
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($cards as $card)
                    @if (isset($card['href']))
                        <a href="{{ $card['href'] }}" wire:navigate class="block rounded-xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                    @endif
                    <flux:card
                        class="flex items-start gap-4 {{ isset($card['href']) ? 'transition hover:border-emerald-400 hover:shadow-sm' : '' }}"
                        data-stat-key="{{ $card['key'] }}"
                        data-stat-value="{{ $card['value'] }}"
                    >
                        <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200">
                            <flux:icon :icon="$card['icon']" class="size-5" />
                        </div>
                        <div class="min-w-0">
                            <flux:text>{{ $card['label'] }}</flux:text>
                            <flux:heading level="2" class="mt-1 text-3xl font-semibold">
                                {{ number_format($card['value'], 0, ',', '.') }}
                            </flux:heading>
                        </div>
                    </flux:card>
                    @if (isset($card['href']))
                        </a>
                    @endif
                @endforeach
            </div>
        @endif

        @if ($lettersByStatus !== [])
            <section class="space-y-4" aria-labelledby="letter-status-heading">
                <flux:heading id="letter-status-heading" level="2">Surat menurut status</flux:heading>

                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($lettersByStatus as $status)
                        <div
                            class="flex items-center justify-between gap-4 rounded-xl border border-zinc-200 bg-white px-4 py-3 dark:border-zinc-700 dark:bg-zinc-900"
                            data-status-key="{{ $status['key'] }}"
                            data-status-count="{{ $status['value'] }}"
                        >
                            <span class="text-sm text-zinc-700 dark:text-zinc-300">{{ $status['label'] }}</span>
                            <span class="font-semibold tabular-nums text-zinc-950 dark:text-white">
                                {{ number_format($status['value'], 0, ',', '.') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </section>
</x-layouts::app>
