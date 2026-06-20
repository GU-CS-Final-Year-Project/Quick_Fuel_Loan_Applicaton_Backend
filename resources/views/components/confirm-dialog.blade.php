{{-- Custom confirm dialog. JS lives in app.js. Include once in the persistent layout shell. --}}
<div id="confirm-dialog"
    style="display:none;"
    class="fixed inset-0 z-[9999] flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true">

    {{-- Backdrop --}}
    <div class="absolute inset-0 bg-black/40 dark:bg-black/60 backdrop-blur-sm"
        onclick="window._confirmCancel()">
    </div>

    {{-- Panel --}}
    <div class="relative w-full max-w-sm rounded-2xl bg-white dark:bg-zinc-900 shadow-xl border border-neutral-200 dark:border-neutral-700 p-6">

        <div class="flex items-center gap-4 mb-4">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                </svg>
            </div>
            <div>
                <h3 class="text-base font-semibold text-neutral-900 dark:text-white">Are you sure?</h3>
                <p id="confirm-message" class="text-sm text-neutral-500 dark:text-neutral-400 mt-0.5"></p>
            </div>
        </div>

        <div class="flex justify-end gap-3 mt-6">
            <button type="button"
                onclick="window._confirmCancel()"
                class="px-4 py-2 text-sm font-medium rounded-lg border border-neutral-200 dark:border-neutral-700 text-neutral-700 dark:text-neutral-300 hover:bg-neutral-50 dark:hover:bg-zinc-800 transition-colors">
                Cancel
            </button>
            <button type="button"
                onclick="window._confirmOk()"
                class="px-4 py-2 text-sm font-medium rounded-lg bg-red-600 hover:bg-red-700 text-white transition-colors">
                Delete
            </button>
        </div>
    </div>
</div>
