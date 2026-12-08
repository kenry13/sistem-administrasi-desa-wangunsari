@props([
    'paginator' => null,
    'card' => true,
])

@if ($card)
    <flux:card {{ $attributes->merge(['class' => 'overflow-hidden p-0']) }}>
@endif

    @isset($header)
        @if ($header->isNotEmpty())
            <div class="border-b border-zinc-200 p-4 dark:border-zinc-700">
                {{ $header }}
            </div>
        @endif
    @endisset

    <div class="min-w-0 overflow-x-auto [&_th]:px-4 [&_th]:py-3 [&_td]:px-4 [&_td]:py-3 [&_th:first-child]:!ps-4 [&_td:first-child]:!ps-4 [&_th:last-child]:!pe-4 [&_td:last-child]:!pe-4">
        {{ $slot }}
    </div>

    @if ($paginator !== null)
        <flux:pagination
            :paginator="$paginator"
            class="mt-3 border-t border-zinc-200 px-4 py-4 dark:border-zinc-700 sm:px-6"
        />
    @endif

@if ($card)
    </flux:card>
@endif
