<x-layouts.app title="Loan QR Code — {{ $loan->loan_number }}">
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <!-- Header -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-neutral-900 dark:text-white">Loan QR Code</h1>
                <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                    Scan this code at the fuel station to dispense fuel
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <flux:button variant="ghost" icon="arrow-left" href="{{ route('loans.index') }}" wire:navigate>
                    Back
                </flux:button>
                <flux:button variant="primary" icon="printer" onclick="window.print()">
                    Print
                </flux:button>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <!-- Left Column: QR Code Card -->
            <div class="xl:col-span-7">
                <div class="rounded-xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-zinc-900 overflow-hidden h-full">
                    <!-- Header Bar -->
                    <div class="bg-gradient-to-r from-orange-500 to-amber-500 px-6 py-4">
                        <div class="flex items-center justify-between text-white">
                            <div class="flex items-center gap-2">
                                <flux:icon.credit-card class="size-5" />
                                <span class="font-semibold">Fuel Loan Voucher</span>
                            </div>
                            <flux:badge color="white" size="sm" class="bg-white/20 text-white border-white/30">
                                {{ ucfirst($loan->status) }}
                            </flux:badge>
                        </div>
                    </div>

                    <!-- QR Code Display -->
                    <div class="p-8 lg:p-12 flex flex-col items-center justify-center bg-neutral-50 dark:bg-zinc-800/50">
                        <div class="bg-white p-6 rounded-2xl shadow-lg border-4 border-neutral-100 dark:border-neutral-700">
                            <img src="{{ route('loan.qr.image', $loan) }}" 
                                 alt="QR Code for {{ $loan->loan_number }}" 
                                 class="w-64 h-64 sm:w-72 sm:h-72 lg:w-80 lg:h-80"
                                 style="image-rendering: pixelated;">
                        </div>
                        
                        <!-- Loan Number Display -->
                        <div class="mt-6 text-center">
                            <p class="text-xs font-bold text-gray-900 dark:text-gray-100 uppercase tracking-wider mb-2">
                                Loan Number
                            </p>
                            <p class="font-mono font-bold text-2xl sm:text-3xl text-orange-600 dark:text-orange-400 tracking-tight">
                                {{ $loan->loan_number }}
                            </p>
                        </div>
                    </div>

                    <!-- Amount Display -->
                    <div class="px-6 py-5 bg-gradient-to-r from-orange-50 to-amber-50 dark:from-orange-900/20 dark:to-amber-900/20 border-t border-neutral-200 dark:border-neutral-700">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-bold text-gray-900 dark:text-gray-100 uppercase tracking-wider mb-1">
                                    Loan Amount
                                </p>
                                <p class="text-3xl font-black text-gray-900 dark:text-white">
                                    {{ \App\Services\SettingsService::currency() }} {{ number_format($loan->amount, 0) }}
                                </p>
                            </div>
                            <div class="hidden sm:flex items-center justify-center w-16 h-16 rounded-full bg-gradient-to-br from-orange-500 to-amber-500">
                                <flux:icon.banknotes class="size-8 text-white" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Details & Instructions -->
            <div class="xl:col-span-5 space-y-6">
                <!-- Loan Details Card -->
                <div class="rounded-xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-zinc-900 overflow-hidden">
                    <div class="px-6 py-4 border-b border-neutral-200 dark:border-neutral-700">
                        <h3 class="text-sm font-semibold text-neutral-900 dark:text-white uppercase tracking-wider">
                            Loan Details
                        </h3>
                    </div>
                    <div class="p-6 space-y-4">
                        <!-- Rider Info -->
                        <div class="flex items-start gap-3 p-4 rounded-lg bg-neutral-50 dark:bg-zinc-800/50">
                            <div class="flex-shrink-0 w-12 h-12 rounded-full bg-gradient-to-br from-orange-500 to-amber-500 flex items-center justify-center text-white font-bold text-lg">
                                {{ strtoupper(substr($loan->rider?->full_name ?? 'R', 0, 1)) }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-neutral-600 dark:text-neutral-400 mb-0.5">Rider</p>
                                <p class="font-semibold text-neutral-900 dark:text-white truncate">
                                    {{ $loan->rider?->full_name ?? 'N/A' }}
                                </p>
                                <p class="text-sm text-neutral-600 dark:text-neutral-400 mt-0.5">
                                    {{ $loan->rider?->phone_number ?? 'N/A' }}
                                </p>
                            </div>
                        </div>

                        <flux:separator />

                        <!-- Details Grid -->
                        <div class="space-y-3">
                            @if($loan->fuelStation)
                            <div class="flex justify-between items-start gap-4">
                                <span class="text-sm text-neutral-600 dark:text-neutral-400 flex items-center gap-2">
                                    <flux:icon.building-office-2 class="size-4" />
                                    Fuel Station
                                </span>
                                <span class="text-sm font-medium text-neutral-900 dark:text-white text-right">
                                    {{ $loan->fuelStation->name }}
                                </span>
                            </div>
                            @endif

                            <div class="flex justify-between items-start gap-4">
                                <span class="text-sm text-neutral-600 dark:text-neutral-400 flex items-center gap-2">
                                    <flux:icon.calendar class="size-4" />
                                    Approved Date
                                </span>
                                <span class="text-sm font-medium text-neutral-900 dark:text-white">
                                    {{ $loan->approval_date?->format('M d, Y') ?? 'N/A' }}
                                </span>
                            </div>

                            <div class="flex justify-between items-start gap-4">
                                <span class="text-sm text-neutral-600 dark:text-neutral-400 flex items-center gap-2">
                                    <flux:icon.calendar class="size-4" />
                                    Due Date
                                </span>
                                <span class="text-sm font-medium text-neutral-900 dark:text-white">
                                    {{ $loan->due_date?->format('M d, Y') ?? 'N/A' }}
                                </span>
                            </div>

                            <div class="flex justify-between items-start gap-4">
                                <span class="text-sm text-neutral-600 dark:text-neutral-400 flex items-center gap-2">
                                    <flux:icon.clock class="size-4" />
                                    Generated
                                </span>
                                <span class="text-sm font-medium text-neutral-900 dark:text-white">
                                    {{ now()->format('M d, Y H:i') }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Instructions Card -->
                <div class="rounded-xl border border-blue-200 dark:border-blue-800 bg-gradient-to-br from-blue-50 to-indigo-50 dark:from-blue-900/20 dark:to-indigo-900/20 overflow-hidden">
                    <div class="px-6 py-4 border-b border-blue-200 dark:border-blue-800">
                        <h3 class="text-sm font-semibold text-blue-900 dark:text-blue-300 flex items-center gap-2">
                            <flux:icon.information-circle class="size-5" />
                            How to Use This QR Code
                        </h3>
                    </div>
                    <div class="p-6">
                        <ol class="space-y-3">
                            <li class="flex gap-3">
                                <span class="flex-shrink-0 flex items-center justify-center w-6 h-6 rounded-full bg-blue-600 dark:bg-blue-500 text-white text-xs font-bold">
                                    1
                                </span>
                                <span class="text-sm text-blue-900 dark:text-blue-300 pt-0.5">
                                    Rider visits the designated fuel station
                                </span>
                            </li>
                            <li class="flex gap-3">
                                <span class="flex-shrink-0 flex items-center justify-center w-6 h-6 rounded-full bg-blue-600 dark:bg-blue-500 text-white text-xs font-bold">
                                    2
                                </span>
                                <span class="text-sm text-blue-900 dark:text-blue-300 pt-0.5">
                                    Shows this QR code to the fuel attendant
                                </span>
                            </li>
                            <li class="flex gap-3">
                                <span class="flex-shrink-0 flex items-center justify-center w-6 h-6 rounded-full bg-blue-600 dark:bg-blue-500 text-white text-xs font-bold">
                                    3
                                </span>
                                <span class="text-sm text-blue-900 dark:text-blue-300 pt-0.5">
                                    Attendant scans the code using the mobile app
                                </span>
                            </li>
                            <li class="flex gap-3">
                                <span class="flex-shrink-0 flex items-center justify-center w-6 h-6 rounded-full bg-blue-600 dark:bg-blue-500 text-white text-xs font-bold">
                                    4
                                </span>
                                <span class="text-sm text-blue-900 dark:text-blue-300 pt-0.5">
                                    Payment is automatically sent to the fuel station
                                </span>
                            </li>
                        </ol>
                    </div>
                </div>

                <!-- Warning Card -->
                <div class="rounded-xl border border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-900/20 p-4">
                    <div class="flex gap-3">
                        <flux:icon.exclamation-triangle class="size-5 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5" />
                        <div>
                            <p class="text-sm font-medium text-amber-900 dark:text-amber-300 mb-1">
                                Important Notice
                            </p>
                            <p class="text-xs text-amber-800 dark:text-amber-400">
                                This QR code is valid for one-time use only and will expire immediately after fuel is dispensed.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        @media print {
            /* Hide navigation and non-essential elements */
            flux\:sidebar, 
            flux\:header, 
            nav, 
            header, 
            footer,
            .no-print,
            button,
            [wire\:navigate] {
                display: none !important;
            }

            /* Reset backgrounds for print */
            body {
                background: white !important;
            }

            /* Ensure content is visible */
            .dark\:bg-zinc-900,
            .dark\:bg-zinc-800 {
                background: white !important;
                border: 1px solid #e5e5e5 !important;
            }

            .dark\:text-white {
                color: black !important;
            }

            /* Optimize layout for print */
            .xl\:col-span-7 {
                grid-column: span 12 !important;
            }

            .xl\:col-span-5 {
                grid-column: span 12 !important;
            }

            /* Page breaks */
            .rounded-xl {
                page-break-inside: avoid;
            }

            /* Ensure QR code is large enough */
            img[alt*="QR Code"] {
                width: 300px !important;
                height: 300px !important;
            }
        }
    </style>
</x-layouts.app>
