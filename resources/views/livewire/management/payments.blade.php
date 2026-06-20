<?php

use App\Models\Payment;
use App\Models\Loan;
use App\Models\PaymentMethod;
use App\Services\IotecPayService;
use function Livewire\Volt\{layout, state, title, computed, uses};

layout('components.layouts.app');
title(__('Payments'));

state([
    'showModal' => false,
    'search' => '',

    // Form fields
    'loan_id' => '',
    'amount' => '',
    'payment_method' => 'Cash',
    'mobile_network' => '',   // MTN | Airtel
    'mobile_number' => '',    // phone number to collect from
    'transaction_id' => '',
    'payment_date' => '',
    'notes' => '',
    'status' => 'completed',
]);

$getPayments = computed(function () {
    $query = Payment::with(['loan.rider.user', 'loan', 'paymentMethod'])
        ->orderBy('payment_date', 'desc')
        ->orderBy('created_at', 'desc');

    if ($this->search) {
        $query->where(function ($q) {
            $q->where('payment_reference', 'like', '%' . $this->search . '%')
                ->orWhere('transaction_id', 'like', '%' . $this->search . '%')
                ->orWhereHas('loan.rider', function ($mq) {
                    $mq->where('full_name', 'like', '%' . $this->search . '%')
                       ->orWhere('phone_number', 'like', '%' . $this->search . '%');
                });
        });
    }

    return $query->get();
});

// Loans eligible for payment: active, overdue, or fuelled
$getActiveLoans = computed(function () {
    return Loan::with(['rider', 'fuelStation'])
        ->whereIn('status', ['active', 'overdue', 'fuelled'])
        ->orderBy('created_at', 'desc')
        ->get();
});

// Loans that have failed payment attempts — need attention
$getFailedPaymentLoans = computed(function () {
    $loanIds = Payment::where('status', 'failed')
        ->pluck('loan_id')
        ->unique();

    $pendingLoanIds = Payment::where('status', 'pending')
        ->pluck('loan_id')
        ->unique();

    return Loan::with(['rider', 'payments'])
        ->whereIn('status', ['active', 'overdue', 'fuelled'])
        ->whereIn('id', $loanIds)
        ->whereNotIn('id', $pendingLoanIds)
        ->get();
});

// The selected loan with full details
$getSelectedLoan = computed(function () {
    if (!$this->loan_id) {
        return null;
    }

    return Loan::with(['rider.user', 'fuelStation.primaryMember'])->find($this->loan_id);
});

$getPaymentMethods = computed(function () {
    return PaymentMethod::where('is_active', true)->orderBy('name')->get();
});

// When loan is selected, auto-fill amount and mobile number
$updatedLoanId = function ($value) {
    if ($value) {
        $loan = Loan::with('rider')->find($value);
        $this->amount        = $loan?->outstanding_balance ?? '';
        $this->mobile_number = $loan?->rider?->phone_number ?? '';
        // Auto-detect network
        if ($this->mobile_number) {
            $iotec = app(IotecPayService::class);
            $network = $iotec->detectNetwork($this->mobile_number);
            $this->mobile_network = in_array($network, ['MTN', 'Airtel']) ? $network : '';
        }
    } else {
        $this->amount        = '';
        $this->mobile_number = '';
        $this->mobile_network = '';
    }
};

$openModal = function () {
    $this->reset(['loan_id', 'amount', 'payment_method', 'mobile_network', 'mobile_number', 'transaction_id', 'notes']);
    $this->status = 'completed';
    $this->payment_date = date('Y-m-d');
    $this->showModal = true;
};

$closeModal = function () {
    $this->showModal = false;
    $this->reset(['loan_id', 'amount', 'payment_method', 'mobile_network', 'mobile_number', 'transaction_id', 'payment_date', 'notes']);
};

$savePayment = function () {
    $this->validate([
        'loan_id'        => 'required|exists:loans,id',
        'amount'         => 'required|numeric|min:1',
        'payment_method' => 'required|string',
        'transaction_id' => 'nullable|string',
        'payment_date'   => 'required|date',
    ]);

    $payment = Payment::create([
        'loan_id'           => $this->loan_id,
        'amount'            => $this->amount,
        'amount_applied'    => 0,
        'payment_method_id' => PaymentMethod::where('name', $this->payment_method)->value('id'),
        'transaction_id'    => $this->transaction_id,
        'payment_date'      => $this->payment_date,
        'status'            => $this->status,
        'notes'             => $this->notes,
        'payment_reference' => Payment::generatePaymentReference(),
        'processed_by_id'   => auth()->id(),
        'processed_at'      => now(),
    ]);

    if ($this->status === 'completed') {
        $payment->applyToLoan();
    }

    session()->flash('message', 'Payment recorded successfully.');
    $this->closeModal();
};

// Initiate a mobile money collection via ioTec Pay (MTN or Airtel)
$collectMobileMoney = function () {
    $this->validate([
        'loan_id'        => 'required|exists:loans,id',
        'amount'         => 'required|numeric|min:500',
        'mobile_network' => 'required|in:MTN,Airtel',
        'mobile_number'  => 'required|string|min:10',
    ]);

    $loan = Loan::with('rider')->find($this->loan_id);
    if (!$loan) {
        session()->flash('error', 'Loan not found.');
        return;
    }

    $phone = $this->mobile_number;

    try {
        $iotec     = app(IotecPayService::class);
        $reference = Payment::generatePaymentReference();

        $response = $iotec->collect(
            phone:      $phone,
            amount:     (float) $this->amount,
            externalId: $reference,
            payerName:  $loan->rider?->full_name ?? '',
            payerNote:  "Loan payment — {$loan->loan_number}",
            payeeNote:  "Rider: {$loan->rider?->full_name} | Loan: {$loan->loan_number}",
        );

        $methodId = PaymentMethod::where('name', 'like', '%mobile%')
                        ->orWhere('name', 'like', '%momo%')
                        ->orWhere('name', 'like', '%mtn%')
                        ->value('id');

        // If retrying a failed payment — reuse the same record, don't create a duplicate one
        $existingFailed = Payment::where('loan_id', $this->loan_id)
            ->where('status', 'failed')
            ->where('amount', $this->amount)
            ->latest()
            ->first();

        if ($existingFailed) {
            $existingFailed->update([
                'transaction_id'  => $reference,
                'status'          => 'pending',
                'payment_date'    => now()->format('Y-m-d'),
                'processed_by_id' => auth()->id(),
                'processed_at'    => now(),
                'notes'           => "Retried via ioTec {$this->mobile_network} to {$phone}. ioTec ID: " . ($response['id'] ?? 'N/A'),
            ]);
        } else {
            Payment::create([
                'loan_id'           => $this->loan_id,
                'amount'            => $this->amount,
                'amount_applied'    => 0,
                'payment_method_id' => $methodId,
                'transaction_id'    => $reference,
                'payment_date'      => now()->format('Y-m-d'),
                'status'            => 'pending',
                'notes'             => "ioTec {$this->mobile_network} collection from {$phone}. ioTec ID: " . ($response['id'] ?? 'N/A'),
                'payment_reference' => $reference,
                'processed_by_id'   => auth()->id(),
                'processed_at'      => now(),
            ]);
        }

        session()->flash('message', "{$this->mobile_network} payment prompt sent to {$phone}. Waiting for confirmation.");
        $this->closeModal();

    } catch (\Exception $e) {
        session()->flash('error', 'Mobile money request failed: ' . $e->getMessage());
    }
};

$deletePayment = function ($paymentId) {
    Payment::where('id', $paymentId)->delete();
    session()->flash('message', 'Payment deleted.');
};

$retryPayment = function ($paymentId) {
    $payment = Payment::with('loan.rider')->find($paymentId);
    if (!$payment || !$payment->loan) return;

    $this->loan_id        = $payment->loan_id;
    $this->amount         = $payment->amount;
    $this->payment_method = 'Mobile Money';
    $this->mobile_number  = $payment->loan->rider?->phone_number ?? '';

    if ($this->mobile_number) {
        $iotec   = app(IotecPayService::class);
        $network = $iotec->detectNetwork($this->mobile_number);
        $this->mobile_network = in_array($network, ['MTN', 'Airtel']) ? $network : '';
    }

    $this->showModal = true;
};

// end

?>

<div class="flex h-full w-full flex-1 flex-col gap-6 rounded-xl">
    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white">{{ __('Payments') }}</h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">Track and record payments</p>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="openModal">{{ __('Record Payment') }}</flux:button>
        <flux:button variant="ghost" icon="arrow-path"
            onclick="
                this.disabled = true;
                this.querySelector('span') && (this.querySelector('span').textContent = 'Syncing...');
                fetch('/payments/sync-pending', {
                    method: 'POST',
                    headers: {'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content}
                })
                .then(r => r.json())
                .then(d => {
                    this.disabled = false;
                    window._showToast('Sync complete — ' + d.updated + ' of ' + d.checked + ' payments updated.', 'success');
                    if (d.updated > 0) setTimeout(() => window.location.reload(), 1500);
                })
                .catch(() => {
                    this.disabled = false;
                    window._showToast('Sync failed. Please try again.', 'error');
                });
            ">
            Sync Pending
        </flux:button>
    </div>

    <x-flash-message />

    {{-- Failed Payment Alerts --}}
    @if($this->getFailedPaymentLoans->count() > 0)
        <div class="rounded-2xl border border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-900/20 p-4">
            <div class="flex items-center gap-3 mb-3">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-red-100 dark:bg-red-800">
                    <svg class="h-4 w-4 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-semibold text-red-800 dark:text-red-300">
                        {{ $this->getFailedPaymentLoans->count() }} loan(s) have failed payment attempts — outstanding balance still owed
                    </p>
                    <p class="text-xs text-red-600 dark:text-red-400">These loans are still active. Use the Retry button to collect payment again.</p>
                </div>
            </div>
            <div class="space-y-2">
                @foreach($this->getFailedPaymentLoans as $failedLoan)
                    @php $lastFailed = $failedLoan->payments->first(); @endphp
                    <div class="flex items-center justify-between rounded-xl bg-white dark:bg-zinc-900 border border-red-200 dark:border-red-800 px-4 py-3">
                        <div class="flex items-center gap-3">
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 text-xs font-bold">
                                {{ strtoupper(substr($failedLoan->rider?->full_name ?? 'R', 0, 1)) }}
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-neutral-900 dark:text-white">
                                    {{ $failedLoan->rider?->full_name ?? 'Unknown' }}
                                </p>
                                <p class="text-xs text-neutral-500 dark:text-neutral-400">
                                    {{ $failedLoan->loan_number }} ·
                                    Outstanding: {{ \App\Services\SettingsService::currency() }} {{ number_format($failedLoan->outstanding_balance) }} ·
                                    Failed: {{ $lastFailed?->created_at?->diffForHumans() }}
                                </p>
                            </div>
                        </div>
                        <span
                            class="inline-flex items-center gap-1.5 rounded-lg bg-neutral-200 dark:bg-neutral-700 px-3 py-1.5 text-xs font-semibold text-neutral-600 dark:text-neutral-300">
                            Retry unavailable
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Search -->
    <x-search-bar placeholder="Search by reference, transaction ID..." />

    <!-- Payments Table -->
    <div
        class="overflow-x-auto rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-zinc-900">
        <table class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-700">
            <thead class="bg-neutral-50 dark:bg-zinc-800/50">
                <tr>
                    <th
                        class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Reference</th>
                    <th
                        class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Rider / Loan</th>
                    <th
                        class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Amount</th>
                    <th
                        class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Date</th>
                    <th
                        class="hidden sm:table-cell px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Method</th>
                    <th
                        class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Status</th>
                    <th
                        class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                @forelse($this->getPayments as $payment)
                    <tr class="transition-colors hover:bg-neutral-50 dark:hover:bg-zinc-800/30">
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="font-medium text-neutral-900 dark:text-white">{{ $payment->payment_reference }}
                            </div>
                            <div class="text-xs text-neutral-500 dark:text-neutral-400">
                                {{ $payment->transaction_id ?? 'No Tx ID' }}</div>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="font-medium text-neutral-900 dark:text-white">{{ $payment->loan->rider->full_name ?? 'Unknown Rider' }}</div>

                            @if ($payment->loan)
                                <div class="text-xs text-blue-600 dark:text-blue-400">Loan:
                                    {{ $payment->loan->loan_number }}</div>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="font-bold text-emerald-600 dark:text-emerald-400">
                                + {{ \App\Services\SettingsService::currency() }} {{ number_format($payment->amount) }}
                            </div>
                            @if($payment->amount_applied > 0 && $payment->amount_applied < $payment->amount)
                                <div class="text-xs text-amber-600 dark:text-amber-400">
                                    Applied: {{ number_format($payment->amount_applied) }}
                                </div>
                            @endif
                            @if($payment->loan && $payment->status === 'completed')
                                <div class="text-xs text-neutral-400">
                                    Loan bal: {{ number_format($payment->loan->outstanding_balance) }}
                                </div>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="text-sm text-neutral-900 dark:text-white">
                                {{ $payment->payment_date ? $payment->payment_date->format('M d, Y') : '-' }}</div>
                            <div class="text-xs text-neutral-500 dark:text-neutral-400">
                                {{ $payment->created_at ? $payment->created_at->format('h:i:s A') : '' }}</div>
                        </td>
                        <td class="hidden sm:table-cell whitespace-nowrap px-6 py-4">
                            <span
                                class="inline-flex rounded-lg bg-neutral-100 px-2 py-1 text-xs font-medium text-neutral-600 dark:bg-neutral-700 dark:text-neutral-300">
                                {{ $payment->payment_method }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold
                                @if ($payment->status === 'completed') bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400
                                @elseif($payment->status === 'pending') bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400
                                @elseif($payment->status === 'failed') bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-400
                                @else bg-neutral-100 text-neutral-600 dark:bg-neutral-700 dark:text-neutral-300 @endif">
                                {{ ucfirst($payment->status) }}
                            </span>
                        </td>
                        {{-- Actions --}}
                        <td class="whitespace-nowrap px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-1">
                                {{-- Retry: only for failed payments that have a loan --}}
                                @if($payment->status === 'failed' && $payment->loan_id)
                                    <flux:button size="sm" variant="ghost" icon="arrow-path"
                                        class="text-amber-500 hover:text-amber-600"
                                        wire:click="retryPayment({{ $payment->id }})"
                                        title="Retry this payment" />
                                @endif
                                {{-- Delete --}}
                                <flux:button size="sm" variant="ghost" icon="trash"
                                    class="text-red-500 hover:text-red-600"
                                    @click.prevent="confirmAction('This payment record will be permanently deleted.', () => $wire.deletePayment({{ $payment->id }}))"
                                    title="Delete payment" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-neutral-500 dark:text-neutral-400">
                            <flux:icon.banknotes class="mx-auto mb-4 h-12 w-12 text-neutral-400" />
                            <p>No payments found.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Record Payment Modal -->
    <flux:modal wire:model="showModal" variant="flyout" class="max-w-xl">
        <div class="p-2">
            <h2 class="mb-4 text-xl font-bold text-neutral-900 dark:text-white">{{ __('Record New Payment') }}</h2>

            <form wire:submit="savePayment" class="space-y-5">

                <!-- Step 1: Pick the Loan -->
                <x-form-section title="Select Loan">
                    <flux:select wire:model.live="loan_id" label="Loan" required searchable>
                        <option value="">-- Choose a Loan --</option>
                        @foreach ($this->getActiveLoans as $loan)
                            <option value="{{ $loan->id }}">
                                {{ $loan->loan_number }} — {{ $loan->rider?->full_name ?? 'Unknown' }}
                                (Bal: {{ \App\Services\SettingsService::currency() }} {{ number_format($loan->outstanding_balance) }})
                            </option>
                        @endforeach
                    </flux:select>
                </x-form-section>

                <!-- Step 2: Auto-populated loan details -->
                @if($this->getSelectedLoan)
                    @php $selected = $this->getSelectedLoan; @endphp
                    <div class="rounded-xl border border-neutral-200 dark:border-neutral-700 bg-neutral-50 dark:bg-zinc-800 divide-y divide-neutral-200 dark:divide-neutral-700">

                        <!-- Rider -->
                        <div class="flex items-center gap-3 px-4 py-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 font-bold text-sm">
                                {{ strtoupper(substr($selected->rider?->full_name ?? 'R', 0, 1)) }}
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-neutral-900 dark:text-white">{{ $selected->rider?->full_name ?? 'Unknown Rider' }}</p>
                                <p class="text-xs text-neutral-500 dark:text-neutral-400">{{ $selected->rider?->phone_number ?? '' }}</p>
                            </div>
                            <span class="ml-auto inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold
                                {{ $selected->status === 'overdue' ? 'bg-red-100 text-red-700' : 'bg-blue-50 text-blue-700' }}">
                                {{ ucfirst($selected->status) }}
                            </span>
                        </div>

                        <!-- Loan Financials -->
                        <div class="grid grid-cols-3 divide-x divide-neutral-200 dark:divide-neutral-700">
                            <div class="px-4 py-3 text-center">
                                <p class="text-xs text-neutral-500 dark:text-neutral-400">Loan Amount</p>
                                <p class="text-sm font-bold text-neutral-900 dark:text-white">{{ \App\Services\SettingsService::currency() }} {{ number_format($selected->amount) }}</p>
                            </div>
                            <div class="px-4 py-3 text-center">
                                <p class="text-xs text-neutral-500 dark:text-neutral-400">Outstanding</p>
                                <p class="text-sm font-bold text-red-600 dark:text-red-400">{{ \App\Services\SettingsService::currency() }} {{ number_format($selected->outstanding_balance) }}</p>
                            </div>
                            <div class="px-4 py-3 text-center">
                                <p class="text-xs text-neutral-500 dark:text-neutral-400">Due Date</p>
                                <p class="text-sm font-medium text-neutral-900 dark:text-white">{{ $selected->due_date?->format('M d, Y') ?? 'N/A' }}</p>
                            </div>
                        </div>

                        <!-- Fuel Station -->
                        @if($selected->fuelStation)
                        <div class="flex items-center gap-2 px-4 py-3 text-sm text-neutral-600 dark:text-neutral-400">
                            <flux:icon.home class="h-4 w-4 shrink-0" />
                            <span>{{ $selected->fuelStation->name }}</span>
                            @if($selected->fuelStation->primaryMember)
                                <span class="text-neutral-400">·</span>
                                <span>{{ $selected->fuelStation->primaryMember->name }}</span>
                                @if($selected->fuelStation->primaryMember->phone_number)
                                    <span class="text-neutral-400">·</span>
                                    <span>{{ $selected->fuelStation->primaryMember->phone_number }}</span>
                                @endif
                            @endif
                        </div>
                        @endif
                    </div>
                @endif

                <!-- Payment Details -->
                <x-form-section title="Payment Details">
                    <flux:input wire:model.live.debounce.300ms="amount" type="number" step="0.01" :label="'Amount (' . \App\Services\SettingsService::currency() . ')'" placeholder="e.g. 10000" required />

                    {{-- Live balance preview --}}
                    @if($this->getSelectedLoan && $amount !== '' && (float)$amount > 0)
                        @php
                            $outstanding  = (float) $this->getSelectedLoan->outstanding_balance;
                            $paying       = (float) $amount;
                            $remaining    = max(0, $outstanding - $paying);
                            $isPartial    = $paying < $outstanding;
                            $isOverpay    = $paying > $outstanding;
                            $currency     = \App\Services\SettingsService::currency();
                        @endphp
                        <div class="rounded-xl border {{ $isOverpay ? 'border-red-200 bg-red-50 dark:border-red-800 dark:bg-red-900/20' : ($isPartial ? 'border-amber-200 bg-amber-50 dark:border-amber-800 dark:bg-amber-900/20' : 'border-emerald-200 bg-emerald-50 dark:border-emerald-800 dark:bg-emerald-900/20') }} p-3 space-y-2">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-neutral-500 dark:text-neutral-400">Outstanding balance</span>
                                <span class="font-semibold text-neutral-900 dark:text-white">{{ $currency }} {{ number_format($outstanding, 2) }}</span>
                            </div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-neutral-500 dark:text-neutral-400">Amount paying</span>
                                <span class="font-semibold {{ $isOverpay ? 'text-red-600' : 'text-neutral-900 dark:text-white' }}">
                                    − {{ $currency }} {{ number_format($paying, 2) }}
                                </span>
                            </div>
                            <div class="border-t border-neutral-200 dark:border-neutral-700 pt-2 flex items-center justify-between text-xs">
                                @if($isOverpay)
                                    <span class="font-semibold text-red-600">⚠ Amount exceeds balance by {{ $currency }} {{ number_format($paying - $outstanding, 2) }}</span>
                                @elseif($isPartial)
                                    <span class="text-amber-700 dark:text-amber-400 font-medium">Remaining after payment</span>
                                    <span class="font-bold text-amber-700 dark:text-amber-400">{{ $currency }} {{ number_format($remaining, 2) }}</span>
                                @else
                                    <span class="text-emerald-700 dark:text-emerald-400 font-semibold">✓ Full payment — loan will be marked paid</span>
                                @endif
                            </div>
                        </div>
                    @endif

                    <div class="grid grid-cols-2 gap-4">
                        <flux:select wire:model.live="payment_method" label="Payment Method">
                            @forelse($this->getPaymentMethods as $method)
                                <option value="{{ $method->name }}">{{ $method->name }}</option>
                            @empty
                                <option value="Cash">Cash</option>
                                <option value="Mobile Money">Mobile Money</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                            @endforelse
                        </flux:select>
                        <flux:input wire:model="payment_date" type="date" label="Date Paid" required />
                    </div>

                    {{-- Mobile Money options — shown when Mobile Money is selected --}}
                    @if(str_contains(strtolower($payment_method), 'mobile') || str_contains(strtolower($payment_method), 'momo') || str_contains(strtolower($payment_method), 'mtn') || str_contains(strtolower($payment_method), 'airtel'))
                        <div class="rounded-xl border border-blue-200 dark:border-blue-800 bg-blue-50 dark:bg-blue-900/20 p-4 space-y-3">
                            <p class="text-xs font-semibold text-blue-700 dark:text-blue-400 uppercase tracking-wider">Select Mobile Network</p>

                            {{-- Network selection --}}
                            <div class="grid grid-cols-2 gap-3">
                                <button type="button"
                                    wire:click="$set('mobile_network', 'MTN')"
                                    class="relative flex flex-col items-center justify-center gap-1.5 rounded-xl border-2 py-2.5 px-3 transition-all duration-200
                                        {{ $mobile_network === 'MTN'
                                            ? 'border-yellow-400 bg-yellow-400 shadow-md shadow-yellow-200 dark:shadow-yellow-900/30 scale-[1.02]'
                                            : 'border-neutral-200 dark:border-neutral-700 bg-white dark:bg-zinc-800 hover:border-yellow-300 hover:shadow-sm' }}">
                                    <img src="/images/mtn-momo.png" alt="MTN MoMo" class="h-8 w-8 object-contain rounded-md">
                                    <span class="text-xs font-bold {{ $mobile_network === 'MTN' ? 'text-yellow-900' : 'text-neutral-600 dark:text-neutral-300' }}">MTN MoMo</span>
                                    @if($mobile_network === 'MTN')
                                        <span class="absolute top-1.5 right-1.5 flex h-3.5 w-3.5 items-center justify-center rounded-full bg-yellow-600">
                                            <svg class="h-2 w-2 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                            </svg>
                                        </span>
                                    @endif
                                </button>

                                <button type="button"
                                    wire:click="$set('mobile_network', 'Airtel')"
                                    class="relative flex flex-col items-center justify-center gap-1.5 rounded-xl border-2 py-2.5 px-3 transition-all duration-200
                                        {{ $mobile_network === 'Airtel'
                                            ? 'border-red-500 bg-red-500 shadow-md shadow-red-200 dark:shadow-red-900/30 scale-[1.02]'
                                            : 'border-neutral-200 dark:border-neutral-700 bg-white dark:bg-zinc-800 hover:border-red-300 hover:shadow-sm' }}">
                                    <img src="/images/airtel-money.jpg" alt="Airtel Money" class="h-8 w-8 object-contain rounded-md">
                                    <span class="text-xs font-bold {{ $mobile_network === 'Airtel' ? 'text-white' : 'text-neutral-600 dark:text-neutral-300' }}">Airtel Money</span>
                                    @if($mobile_network === 'Airtel')
                                        <span class="absolute top-1.5 right-1.5 flex h-3.5 w-3.5 items-center justify-center rounded-full bg-red-700">
                                            <svg class="h-2 w-2 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                            </svg>
                                        </span>
                                    @endif
                                </button>
                            </div>

                            {{-- Phone number --}}
                            @if($mobile_network)
                                <div class="space-y-1">
                                    <flux:label>{{ $mobile_network }} Number to Collect From</flux:label>
                                    <div class="flex gap-2">
                                        <flux:input
                                            wire:model="mobile_number"
                                            placeholder="e.g. 0771234567"
                                            icon="phone"
                                            class="flex-1" />
                                        @if($this->getSelectedLoan?->rider?->phone_number && $this->getSelectedLoan->rider->phone_number !== $mobile_number)
                                            <button type="button"
                                                wire:click="$set('mobile_number', '{{ $this->getSelectedLoan->rider->phone_number }}')"
                                                class="shrink-0 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-zinc-800 px-3 py-2 text-xs font-medium text-neutral-600 dark:text-neutral-400 hover:border-orange-400 hover:text-orange-600 transition-colors">
                                                Use rider's<br>{{ $this->getSelectedLoan->rider->phone_number }}
                                            </button>
                                        @endif
                                    </div>
                                    @if($mobile_number && !preg_match('/^(0[7][0-9]{8}|256[7][0-9]{8})$/', preg_replace('/\D/','',$mobile_number)))
                                        <p class="text-xs text-red-500">⚠ Invalid Uganda number. Use format: 07XXXXXXXX (e.g. 0771234567)</p>
                                    @else
                                        <p class="text-xs text-neutral-400">
                                            The payer will receive a prompt on their {{ $mobile_network }} phone to confirm.
                                        </p>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endif

                    <flux:input wire:model="transaction_id" label="Transaction ID (Optional)" placeholder="e.g. QXJ...123" />
                    <flux:textarea wire:model="notes" label="Notes" placeholder="Optional notes..." rows="2" />
                </x-form-section>

                <div class="flex justify-end gap-3 pt-4 border-t border-neutral-200 dark:border-neutral-700">
                    <flux:button type="button" variant="ghost" wire:click="closeModal">{{ __('Cancel') }}</flux:button>

                    {{-- Mobile Money via ioTec Pay --}}
                    @if($loan_id && $amount && $mobile_network && $mobile_number)
                        <button type="button"
                            wire:click="collectMobileMoney"
                            wire:loading.attr="disabled"
                            class="flex items-center gap-2 rounded-lg px-4 py-2 font-semibold text-sm transition-colors
                                {{ $mobile_network === 'MTN' ? 'bg-yellow-400 hover:bg-yellow-500 text-yellow-900' : 'bg-red-600 hover:bg-red-700 text-white' }}">
                            <img src="/images/{{ $mobile_network === 'MTN' ? 'mtn-momo.png' : 'airtel-money.jpg' }}"
                                alt="{{ $mobile_network }}" class="h-5 w-auto">
                            <span wire:loading.remove wire:target="collectMobileMoney">
                                Collect via {{ $mobile_network }}
                            </span>
                            <span wire:loading wire:target="collectMobileMoney">Sending...</span>
                        </button>
                    @endif

                    <flux:button type="submit" variant="primary">{{ __('Record Manually') }}</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>
</div>
