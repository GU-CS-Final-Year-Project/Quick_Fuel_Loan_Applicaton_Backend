<x-layouts.app title="Fuel Voucher — Confirm Dispensing">
    <div class="flex h-full w-full flex-1 items-center justify-center p-4">
        <div class="w-full max-w-2xl">
            <!-- Header -->
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-20 h-20 rounded-2xl bg-gradient-to-br from-orange-500 to-amber-500 mb-4 shadow-lg">
                    <flux:icon.building-office-2 class="size-10 text-white" />
                </div>
                <h1 class="text-3xl font-bold text-neutral-900 dark:text-white mb-2">Fuel Voucher</h1>
                <p class="text-neutral-700 dark:text-neutral-300 font-medium">Review details and confirm fuel dispensing</p>
            </div>

            <!-- Voucher Card -->
            <div class="rounded-2xl border-2 border-neutral-300 dark:border-neutral-600 bg-white dark:bg-zinc-900 overflow-hidden shadow-2xl mb-6">
                <!-- Status Banner -->
                <div class="bg-gradient-to-r from-orange-500 to-amber-500 px-6 py-5">
                    <div class="flex items-center justify-between text-white">
                        <div class="flex items-center gap-2">
                            <flux:icon.clock class="size-6" />
                            <span class="font-bold text-lg">Awaiting Confirmation</span>
                        </div>
                        <flux:badge color="white" size="sm" class="bg-white/30 text-white border-white/50 font-semibold px-3 py-1">
                            Disbursed
                        </flux:badge>
                    </div>
                </div>

                <div class="p-6 sm:p-8">
                    <!-- Rider Info Section -->
                    <div class="mb-6">
                        <p class="text-sm font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider mb-3">
                            Rider Information
                        </p>
                        <div class="flex items-center gap-4 p-5 rounded-xl bg-gradient-to-br from-gray-100 to-gray-50 dark:from-zinc-800 dark:to-zinc-700 border-2 border-gray-300 dark:border-gray-600">
                            <div class="w-16 h-16 rounded-full bg-gradient-to-br from-orange-500 to-amber-500 flex items-center justify-center text-white font-bold text-2xl shrink-0 shadow-lg">
                                {{ strtoupper(substr($loan->rider?->user?->name ?? 'R', 0, 1)) }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="font-bold text-xl text-gray-900 dark:text-white truncate">
                                    {{ $loan->rider?->user?->name ?? 'Unknown Rider' }}
                                </p>
                                <p class="text-base text-gray-800 dark:text-gray-200 flex items-center gap-1.5 mt-1 font-semibold">
                                    <flux:icon.phone class="size-4" />
                                    {{ $loan->rider?->user?->phone_number ?? 'N/A' }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <flux:separator />

                    <!-- Loan Details Section -->
                    <div class="my-6">
                        <p class="text-sm font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider mb-3">
                            Loan Details
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Loan Number -->
                            <div class="p-5 rounded-xl bg-gray-100 dark:bg-zinc-800 border-2 border-gray-300 dark:border-gray-600">
                                <p class="text-xs font-bold text-gray-700 dark:text-gray-300 mb-2 flex items-center gap-1.5 uppercase tracking-wider">
                                    <flux:icon.hashtag class="size-4" />
                                    Loan Number
                                </p>
                                <p class="font-mono font-bold text-lg text-gray-900 dark:text-white">
                                    {{ $loan->loan_number }}
                                </p>
                            </div>

                            <!-- Amount -->
                            <div class="p-5 rounded-xl bg-gradient-to-br from-orange-100 to-amber-100 dark:from-orange-900/40 dark:to-amber-900/40 border-2 border-orange-300 dark:border-orange-600">
                                <p class="text-xs font-bold text-orange-900 dark:text-orange-200 mb-2 flex items-center gap-1.5 uppercase tracking-wider">
                                    <flux:icon.banknotes class="size-4" />
                                    Amount
                                </p>
                                <p class="text-3xl font-black text-orange-900 dark:text-orange-100">
                                    {{ \App\Services\SettingsService::currency() }} {{ number_format($loan->amount, 0) }}
                                </p>
                            </div>

                            @if($loan->fuelStation)
                            <!-- Station -->
                            <div class="p-5 rounded-xl bg-gray-100 dark:bg-zinc-800 border-2 border-gray-300 dark:border-gray-600">
                                <p class="text-xs font-bold text-gray-700 dark:text-gray-300 mb-2 flex items-center gap-1.5 uppercase tracking-wider">
                                    <flux:icon.building-office-2 class="size-4" />
                                    Fuel Station
                                </p>
                                <p class="font-bold text-base text-gray-900 dark:text-white">
                                    {{ $loan->fuelStation->name }}
                                </p>
                            </div>
                            @endif

                            <!-- Approved Date -->
                            <div class="p-5 rounded-xl bg-gray-100 dark:bg-zinc-800 border-2 border-gray-300 dark:border-gray-600">
                                <p class="text-xs font-bold text-gray-700 dark:text-gray-300 mb-2 flex items-center gap-1.5 uppercase tracking-wider">
                                    <flux:icon.calendar class="size-4" />
                                    Approved
                                </p>
                                <p class="font-bold text-base text-gray-900 dark:text-white">
                                    {{ $loan->approval_date?->format('M d, Y') ?? 'N/A' }}
                                </p>
                            </div>
                        </div>
                    </div>

                    @if($loan->reason_for_loan)
                    <flux:separator />
                    <div class="mt-6">
                        <p class="text-sm font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider mb-2">
                            Purpose
                        </p>
                        <div class="p-5 rounded-xl bg-blue-100 dark:bg-blue-900/30 border-2 border-blue-300 dark:border-blue-700">
                            <p class="text-base font-semibold text-blue-900 dark:text-blue-100">
                                {{ $loan->reason_for_loan }}
                            </p>
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            @if(session('error'))
            <!-- Error Message -->
            <div class="mb-6 rounded-xl border-2 border-red-400 dark:border-red-600 bg-red-100 dark:bg-red-900/30 p-5">
                <div class="flex gap-3">
                    <flux:icon.exclamation-circle class="size-6 text-red-800 dark:text-red-300 flex-shrink-0 mt-0.5" />
                    <div>
                        <p class="text-base font-bold text-red-900 dark:text-red-200 mb-1">Error</p>
                        <p class="text-sm font-semibold text-red-800 dark:text-red-300">{{ session('error') }}</p>
                    </div>
                </div>
            </div>
            @endif

            <!-- Action Section -->
            <div class="space-y-4">
                <!-- Confirm Button -->
                <form method="POST" action="{{ route('loan.qr.confirm', $token) }}">
                    @csrf
                    <button type="submit"
                        class="w-full bg-gradient-to-r from-emerald-600 to-green-600 hover:from-emerald-700 hover:to-green-700 text-white font-black text-xl py-5 px-8 rounded-2xl shadow-2xl transition-all transform hover:scale-[1.02] active:scale-[0.98] flex items-center justify-center gap-3"
                        onclick="this.disabled=true; this.innerHTML='<svg class=\'animate-spin h-6 w-6\' fill=\'none\' viewBox=\'0 0 24 24\'><circle class=\'opacity-25\' cx=\'12\' cy=\'12\' r=\'10\' stroke=\'currentColor\' stroke-width=\'4\'></circle><path class=\'opacity-75\' fill=\'currentColor\' d=\'M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z\'></path></svg> Processing...'; this.form.submit();">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Confirm Fuel Dispensed</span>
                    </button>
                </form>

                <!-- Warning Notice -->
                <div class="rounded-xl border-2 border-amber-400 dark:border-amber-600 bg-amber-100 dark:bg-amber-900/30 p-5">
                    <div class="flex gap-3">
                        <flux:icon.exclamation-triangle class="size-6 text-amber-800 dark:text-amber-300 flex-shrink-0 mt-0.5" />
                        <div>
                            <p class="text-base font-bold text-amber-900 dark:text-amber-200 mb-1">
                                Important
                            </p>
                            <p class="text-sm font-semibold text-amber-900 dark:text-amber-300">
                                Only confirm after fuel has been successfully dispensed to the rider. This action cannot be undone and will trigger payment to the fuel station.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
