@props([
    'title',
    'description' => null,
    'buttonLabel' => null,
    'buttonIcon' => 'plus',
    'buttonAction' => null,
])

<div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold text-neutral-900 dark:text-white">{{ $title }}</h1>
        @if($description)
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ $description }}</p>
        @endif
    </div>
    @if($buttonLabel && $buttonAction)
        <flux:button variant="primary" icon="{{ $buttonIcon }}" wire:click="{{ $buttonAction }}">
            {{ $buttonLabel }}
        </flux:button>
    @endif
</div>
