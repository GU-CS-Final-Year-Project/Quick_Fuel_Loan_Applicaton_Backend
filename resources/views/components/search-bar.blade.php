@props([
    'model' => 'search',
    'placeholder' => 'Search...',
    'count' => null,
    'countLabel' => 'results',
])

<div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div class="relative max-w-sm flex-1">
        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
            <svg class="h-4 w-4 text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
        </div>
        <input
            type="text"
            wire:model.live.debounce.300ms="{{ $model }}"
            placeholder="{{ $placeholder }}"
            class="block w-full rounded-xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-zinc-900 py-2 pl-9 pr-4 text-sm text-neutral-900 dark:text-white placeholder-neutral-400 focus:border-orange-400 dark:focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-400/20 transition-colors"
        />
    </div>
    @if($count !== null)
        <p class="text-sm text-neutral-500 dark:text-neutral-400 shrink-0">
            <span class="font-semibold text-neutral-700 dark:text-neutral-300">{{ $count }}</span>
            {{ Str::plural($countLabel, $count) }} found
        </p>
    @endif
</div>
