<x-layouts.app title="Invalid Voucher">
    <div class="flex h-full w-full flex-1 items-center justify-center p-4">
        <div class="w-full max-w-lg text-center">
            <!-- Error Icon -->
            <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-red-100 dark:bg-red-900/30 mb-5">
                <flux:icon.x-mark class="size-10 text-red-600 dark:text-red-400" />
            </div>

            <h1 class="text-3xl font-bold text-neutral-900 dark:text-white mb-2">Invalid Voucher</h1>
            <p class="text-neutral-600 dark:text-neutral-400 mb-6">{{ $message }}</p>

            @if(isset($loan))
            <div class="rounded-xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-zinc-900 p-6 mb-6">
                <div class="space-y-3">
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-neutral-600 dark:text-neutral-400">Loan Number</span>
                        <span class="font-mono font-medium text-neutral-900 dark:text-white">{{ $loan->loan_number }}</span>
                    </div>
                    <flux:separator />
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-neutral-600 dark:text-neutral-400">Status</span>
                        <flux:badge color="red" size="sm">{{ ucfirst($loan->status) }}</flux:badge>
                    </div>
                </div>
            </div>
            @endif

            <div class="rounded-xl border border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-900/20 p-4 mb-6">
                <p class="text-sm text-red-800 dark:text-red-300 flex items-center justify-center gap-2">
                    <flux:icon.exclamation-circle class="size-5 shrink-0" />
                    <span>This voucher cannot be used for fuel dispensing.</span>
                </p>
            </div>

            <div class="flex gap-3 justify-center">
                <flux:button variant="primary" href="{{ route('loans.index') }}" wire:navigate>
                    View All Loans
                </flux:button>
                <flux:button variant="ghost" href="{{ route('dashboard') }}" wire:navigate>
                    Dashboard
                </flux:button>
            </div>
        </div>
    </div>
</x-layouts.app>
