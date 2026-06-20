<x-layouts.app title="Fuel Dispensed — Success">
    <div class="flex h-full w-full flex-1 items-center justify-center p-4">
        <div class="w-full max-w-2xl">
            <!-- Success Animation Header -->
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-24 h-24 rounded-full bg-gradient-to-br from-emerald-500 to-green-500 mb-4 shadow-2xl animate-bounce">
                    <flux:icon.check class="size-12 text-white" />
                </div>
                <h1 class="text-4xl font-bold text-neutral-900 dark:text-white mb-2">Success!</h1>
                <p class="text-lg text-neutral-600 dark:text-neutral-400">Fuel has been dispensed successfully</p>
            </div>

            <!-- Main Success Card -->
            <div class="rounded-2xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-zinc-900 overflow-hidden shadow-xl mb-6">
                <!-- Success Banner -->
                <div class="bg-gradient-to-r from-emerald-500 to-green-500 px-6 py-4">
                    <div class="flex items-center justify-center gap-2 text-white">
                        <flux:icon.check-circle class="size-6" />
                        <span class="font-semibold text-lg">Transaction Completed</span>
                    </div>
                </div>

                @if($loan)
                <div class="p-6 sm:p-8">
                    <!-- Transaction Summary -->
                    <div class="mb-6">
                        <p class="text-xs font-medium text-neutral-500 dark:text-neutral-400 uppercase tracking-wider mb-3">
                            Transaction Summary
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Rider -->
                            <div class="p-4 rounded-xl bg-neutral-50 dark:bg-zinc-800/50">
                                <p class="text-xs text-neutral-600 dark:text-neutral-400 mb-2 flex items-center gap-1.5">
                                    <flux:icon.user class="size-3.5" />
                                    Rider
                                </p>
                                <p class="font-semibold text-neutral-900 dark:text-white">
                                    {{ $loan->rider?->user?->name ?? 'N/A' }}
                                </p>
                            </div>

                            <!-- Loan Number -->
                            <div class="p-4 rounded-xl bg-neutral-50 dark:bg-zinc-800/50">
                                <p class="text-xs text-neutral-600 dark:text-neutral-400 mb-2 flex items-center gap-1.5">
                                    <flux:icon.hashtag class="size-3.5" />
                                    Loan Number
                                </p>
                                <p class="font-mono font-semibold text-neutral-900 dark:text-white">
                                    {{ $loan->loan_number }}
                                </p>
                            </div>

                            <!-- Amount -->
                            <div class="p-4 rounded-xl bg-gradient-to-br from-emerald-50 to-green-50 dark:from-emerald-900/20 dark:to-green-900/20 sm:col-span-2">
                                <p class="text-xs text-neutral-600 dark:text-neutral-400 mb-2 flex items-center gap-1.5">
                                    <flux:icon.banknotes class="size-3.5" />
                                    Amount Dispensed
                                </p>
                                <p class="text-3xl font-bold text-neutral-900 dark:text-white">
                                    {{ \App\Services\SettingsService::currency() }} {{ number_format($loan->amount, 0) }}
                                </p>
                            </div>

                            <!-- Station -->
                            <div class="p-4 rounded-xl bg-neutral-50 dark:bg-zinc-800/50">
                                <p class="text-xs text-neutral-600 dark:text-neutral-400 mb-2 flex items-center gap-1.5">
                                    <flux:icon.building-office-2 class="size-3.5" />
                                    Fuel Station
                                </p>
                                <p class="font-medium text-neutral-900 dark:text-white">
                                    {{ $loan->fuelStation?->name ?? 'N/A' }}
                                </p>
                            </div>

                            <!-- Timestamp -->
                            <div class="p-4 rounded-xl bg-neutral-50 dark:bg-zinc-800/50">
                                <p class="text-xs text-neutral-600 dark:text-neutral-400 mb-2 flex items-center gap-1.5">
                                    <flux:icon.clock class="size-3.5" />
                                    Dispensed At
                                </p>
                                <p class="font-medium text-neutral-900 dark:text-white">
                                    {{ $loan->fuelled_at?->format('M d, Y H:i') ?? now()->format('M d, Y H:i') }}
                                </p>
                            </div>
                        </div>
                    </div>

                    @if(session('payment_message'))
                    <flux:separator />

                    <!-- Payment Status -->
                    <div class="mt-6">
                        <p class="text-xs font-medium text-neutral-500 dark:text-neutral-400 uppercase tracking-wider mb-3">
                            Payment Status
                        </p>
                        <div class="rounded-xl border @if(session('payment_status') === 'success') border-emerald-200 dark:border-emerald-800 bg-gradient-to-br from-emerald-50 to-green-50 dark:from-emerald-900/20 dark:to-green-900/20 @else border-amber-200 dark:border-amber-800 bg-gradient-to-br from-amber-50 to-orange-50 dark:from-amber-900/20 dark:to-orange-900/20 @endif p-5">
                            <div class="flex items-start gap-4">
                                @if(session('payment_status') === 'success')
                                    <div class="flex-shrink-0 w-12 h-12 rounded-full bg-emerald-500 flex items-center justify-center shadow-lg">
                                        <flux:icon.check class="size-6 text-white" />
                                    </div>
                                @else
                                    <div class="flex-shrink-0 w-12 h-12 rounded-full bg-amber-500 flex items-center justify-center shadow-lg">
                                        <flux:icon.exclamation-triangle class="size-6 text-white" />
                                    </div>
                                @endif
                                <div class="flex-1">
                                    <h3 class="text-sm font-semibold @if(session('payment_status') === 'success') text-emerald-900 dark:text-emerald-300 @else text-amber-900 dark:text-amber-300 @endif mb-2">
                                        @if(session('payment_status') === 'success')
                                            Payment Successful
                                        @else
                                            Payment Issue
                                        @endif
                                    </h3>
                                    <p class="text-sm @if(session('payment_status') === 'success') text-emerald-800 dark:text-emerald-400 @else text-amber-800 dark:text-amber-400 @endif">
                                        {{ session('payment_message') }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
                @endif
            </div>

            <!-- Info Notice -->
            <div class="rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-900/20 p-5 mb-6">
                <div class="flex gap-3">
                    <flux:icon.information-circle class="size-6 text-emerald-600 dark:text-emerald-400 flex-shrink-0 mt-0.5" />
                    <div>
                        <p class="text-sm font-medium text-emerald-900 dark:text-emerald-300 mb-1">
                            Voucher Used
                        </p>
                        <p class="text-xs text-emerald-800 dark:text-emerald-400">
                            This voucher has been successfully used and is no longer valid. The loan status has been updated to "fuelled" in the system.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <flux:button variant="primary" href="{{ route('loans.index') }}" wire:navigate size="lg" class="w-full">
                    <flux:icon.credit-card class="size-5" />
                    View All Loans
                </flux:button>
                <flux:button variant="ghost" href="{{ route('dashboard') }}" wire:navigate size="lg" class="w-full">
                    <flux:icon.home class="size-5" />
                    Go to Dashboard
                </flux:button>
            </div>
        </div>
    </div>

    <style>
        @keyframes bounce {
            0%, 100% {
                transform: translateY(0);
            }
            50% {
                transform: translateY(-10px);
            }
        }
        .animate-bounce {
            animation: bounce 1s ease-in-out 2;
        }
    </style>
</x-layouts.app>
