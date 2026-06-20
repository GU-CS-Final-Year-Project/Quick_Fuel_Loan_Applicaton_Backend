@props(['title'])

<div class="space-y-3">
    <h3 class="text-xs font-semibold uppercase tracking-wider text-neutral-500 dark:text-neutral-400 border-b border-neutral-200 dark:border-neutral-700 pb-2">
        {{ $title }}
    </h3>
    {{ $slot }}
</div>
