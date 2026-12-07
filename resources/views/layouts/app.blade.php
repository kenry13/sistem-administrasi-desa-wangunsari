<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main :class="auth()->user()->hasRole('Penduduk') ? 'pb-20 lg:pb-8' : ''">
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
