<?php

use App\Models\Loan;
use App\Models\Rider;
use App\Models\FuelStation;
use App\Models\LoanType;
use App\Models\User;
use App\Services\SettingsService;
use App\Services\IotecPayService;
use Illuminate\Support\Str;
use function Livewire\Volt\{layout, state, title, computed, uses};

layout('components.layouts.app');
title(__('Loans'));

state([
    'showModal' => false,
    'editingLoan' => null,
    'search' => '',

    // Form fields
    'rider_id' => '',
    'loan_type_id' => '',
    'amount' => '',
    'interest_rate' => '',
    'reason_for_loan' => '',
    'fuel_station_id' => '',
    'fuel_station_user_id' => '',
    'voucher_code' => '',
    'loan_date' => '',
    'due_date' => '',
    'contract_photo_url' => null,
    'notes' => '',
    'status' => 'pending',

    // Status Filter
    'statusFilter' => 'all',
]);

$getLoans = computed(function () {
    $query = Loan::with(['rider', 'fuelStation', 'loanType', 'approvedBy'])->orderBy('created_at', 'desc');

    if ($this->search) {
        $query->where(function ($q) {
            $q->where('loan_number', 'like', '%' . $this->search . '%')
              ->orWhere('voucher_code', 'like', '%' . $this->search . '%')
              ->orWhereHas('rider', function ($mq) {
                $mq->where('full_name', 'like', '%' . $this->search . '%')
                   ->orWhere('phone_number', 'like', '%' . $this->search . '%');
            });
        });
    }

    if ($this->statusFilter !== 'all') {
        $query->where('status', $this->statusFilter);
    }

    return $query->get();
});

$getRiders = computed(function () {
    return Rider::with('user')
        ->orderBy('full_name')
        ->get();
});

$getLoanTypes = computed(function () {
    return LoanType::where('is_active', true)->orderBy('name')->get();
});

$getStations = computed(function () {
    return FuelStation::orderBy('name')->get();
});

$getStationContact = computed(function () {
    if (!$this->fuel_station_id) {
        return null;
    }
    $station = FuelStation::with('primaryMember')->find($this->fuel_station_id);
    return $station?->primaryMember;
});

$updatedFuelStationId = function () {
    // Auto-set the contact to the station's primary member
    $contact = $this->getStationContact;
    $this->fuel_station_user_id = $contact?->user_id ?? '';
};

$getApprovers = computed(function () {
    return User::where('status', 'active')
        ->get()
        ->sortBy(fn ($u) => $u->name ?? '')
        ->values();
});

$openModal = function () {
    $this->reset(['rider_id', 'loan_type_id', 'amount', 'interest_rate', 'reason_for_loan', 'fuel_station_id', 'fuel_station_user_id', 'voucher_code', 'due_date', 'contract_photo_url', 'notes', 'status', 'editingLoan']);
    $this->loan_date     = now()->format('Y-m-d');
    $this->due_date      = now()->addDays(SettingsService::loanDueDays())->format('Y-m-d');
    $this->interest_rate = SettingsService::defaultInterestRate() ?: '';
    $this->showModal = true;
};

$closeModal = function () {
    $this->showModal = false;
    $this->reset(['rider_id', 'loan_type_id', 'amount', 'interest_rate', 'reason_for_loan', 'fuel_station_id', 'fuel_station_user_id', 'voucher_code', 'loan_date', 'due_date', 'contract_photo_url', 'notes', 'status', 'editingLoan']);
};

$editLoan = function ($loanId) {
    $loan = Loan::find($loanId);
    if (!$loan) {
        return;
    }

    $this->editingLoan = $loanId;
    $this->rider_id = $loan->rider_id;
    $this->loan_type_id = $loan->loan_type_id;
    $this->amount = $loan->amount;
    $this->interest_rate = $loan->interest_rate;
    $this->reason_for_loan = $loan->reason_for_loan;
    $this->fuel_station_id = $loan->station_id;
    $this->fuel_station_user_id = $loan->fuel_station_user_id;
    $this->voucher_code = $loan->voucher_code;
    $this->loan_date = $loan->loan_date?->format('Y-m-d');
    $this->due_date = $loan->due_date?->format('Y-m-d');
    $this->notes = $loan->notes;
    $this->status = $loan->status;
    $this->showModal = true;
};

$saveLoan = function () {
    $this->validate([
        'rider_id' => 'required|exists:riders,rider_id',
        'loan_type_id' => 'required|exists:loan_types,id',
        'amount' => 'required|numeric|min:1',
        'interest_rate' => 'nullable|numeric|min:0|max:100',
        'reason_for_loan' => 'required|string|max:500',
        'voucher_code' => 'nullable|string|max:50|unique:loans,voucher_code' . ($this->editingLoan ? ',' . $this->editingLoan : ''),
        'loan_date' => 'nullable|date',
        'due_date' => 'nullable|date',
        'fuel_station_id' => 'nullable|exists:fuel_stations,id',
        'fuel_station_user_id' => 'nullable|exists:users,user_id',
        'notes' => 'nullable|string|max:1000',
    ]);

    // Enforce max active loans per rider (skip when editing)
    if (!$this->editingLoan) {
        $maxLoans    = SettingsService::maxActiveLoans();
        $activeCount = Loan::where('rider_id', $this->rider_id)
            ->whereIn('status', ['active', 'approved', 'disbursed', 'fuelled'])
            ->count();
        if ($activeCount >= $maxLoans) {
            $this->addError('rider_id', "This rider already has {$activeCount} active loan(s). Maximum allowed is {$maxLoans}.");
            return;
        }
    }

    $loanType = LoanType::find($this->loan_type_id);
    $interestRate = ($this->interest_rate === '' || $this->interest_rate === null)
        ? ($loanType?->default_interest_rate ?? SettingsService::defaultInterestRate())
        : $this->interest_rate;
    
    $loanAmount = (float) $this->amount;
    $interestRate = (float) $interestRate;
    
    $interestAmount = round(($loanAmount * $interestRate) / 100, 2);
    $totalAmount = $loanAmount + $interestAmount;

    $data = [
        'rider_id' => $this->rider_id,
        'loan_type_id' => $this->loan_type_id,
        'amount' => $loanAmount,
        'interest_rate' => $interestRate,
        'outstanding_balance' => $totalAmount, // Total amount owed
        'reason_for_loan' => $this->reason_for_loan,
        'voucher_code' => $this->voucher_code ?: null,
        'station_id' => $this->fuel_station_id ?: null,
        'fuel_station_user_id' => $this->fuel_station_user_id ?: null,
        'loan_date' => $this->loan_date ?: now()->format('Y-m-d'),
        'due_date' => $this->due_date ?: now()->addDays(30)->format('Y-m-d'),
        'notes' => $this->notes ?: null,
        'status' => $this->editingLoan ? $this->status : 'pending',
        'created_by' => auth()->id(),
    ];

    if ($this->editingLoan) {
        $loan = Loan::find($this->editingLoan);
        $loan->update($data);
        session()->flash('message', 'Loan updated successfully.');
    } else {
        Loan::create($data);
        session()->flash('message', 'Loan request created successfully.');
    }

    $this->closeModal();
};

$approveLoan = function ($loanId) {
    $loan = Loan::find($loanId);
    if ($loan && $loan->status === 'pending') {
        $loan->update([
            'status' => 'approved',
            'approved_by_id' => auth()->id(), // Using ID
            'approval_date' => now(),
        ]);
        session()->flash('message', 'Loan approved successfully.');
    }
};

$disburseLoan = function ($loanId) {
    $loan = Loan::with('rider.user')->find($loanId);
    if (!$loan || $loan->status !== 'approved') return;

    // Generate QR token and set status to 'disbursed'
    $loan->generateQrToken();

    // Don't send money yet - wait for fuel attendant to confirm
    session()->flash('message', 'Loan disbursed. QR code generated. Rider can now visit fuel station.');
};

$rejectLoan = function ($loanId) {
    $loan = Loan::find($loanId);
    if ($loan && in_array($loan->status, ['pending', 'approved'])) {
        $loan->update(['status' => 'rejected']);
        session()->flash('message', 'Loan rejected.');
    }
};

$deleteLoan = function ($loanId) {
    $loan = Loan::find($loanId);
    if ($loan) {
        $loan->delete();
        session()->flash('message', 'Loan deleted successfully.');
    }
};


// end

?>

<div class="flex h-full w-full flex-1 flex-col gap-6 rounded-xl">
    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white">{{ __('Loan Management') }}</h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">Track and manage rider loan requests</p>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="openModal">{{ __('New Loan Request') }}</flux:button>
    </div>

    <x-flash-message />

    <!-- Search & Filters -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <x-search-bar placeholder="Search loans by number, rider..." />
        <div class="w-full sm:w-48">
            <flux:select wire:model.live="statusFilter" placeholder="Filter by Status">
                <option value="all">All Statuses</option>
                <option value="pending">Pending</option>
                <option value="approved">Approved</option>
                <option value="disbursed">Disbursed (QR Issued)</option>
                <option value="fuelled">Fuelled</option>
                <option value="active">Active</option>
                <option value="paid">Paid</option>
                <option value="rejected">Rejected</option>
                <option value="overdue">Overdue</option>
            </flux:select>
        </div>
    </div>

    <!-- Loans Table -->
    <div
        class="overflow-x-auto rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-zinc-900">
        <table class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-700">
            <thead class="bg-neutral-50 dark:bg-zinc-800/50">
                <tr>
                    <th
                        class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Loan Info</th>
                    <th
                        class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Rider</th>
                    <th
                        class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Amount</th>
                    <th
                        class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Status</th>
                    <th
                        class="hidden sm:table-cell px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Date/Due</th>
                    <th
                        class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                @forelse($this->getLoans as $loan)
                    <tr class="transition-colors hover:bg-neutral-50 dark:hover:bg-zinc-800/30">
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="font-semibold text-neutral-900 dark:text-white">
                                {{ $loan->loan_number ?? 'N/A' }}</div>
                            <div class="text-xs text-neutral-500 dark:text-neutral-400">
                                {{ Str::limit($loan->reason_for_loan, 20) }}</div>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            @if ($loan->rider)
                                <div class="font-medium text-neutral-900 dark:text-white">{{ $loan->rider->full_name }}</div>
                                <div class="text-xs text-neutral-500 dark:text-neutral-400">
                                    {{ $loan->rider->phone_number }}</div>
                            @else
                                <span class="text-neutral-400">Unknown Rider</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="font-bold text-neutral-900 dark:text-white">{{ \App\Services\SettingsService::currency() }}
                                {{ number_format($loan->amount) }}</div>
                            @if ($loan->status === 'active' || $loan->status === 'paid' || $loan->status === 'overdue')
                                <div class="text-xs text-neutral-500 dark:text-neutral-400">Bal:
                                    {{ number_format($loan->outstanding_balance) }}</div>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold
                                @if ($loan->status === 'active') bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400
                                @elseif($loan->status === 'approved') bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400
                                @elseif($loan->status === 'pending') bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400
                                @elseif($loan->status === 'disbursed') bg-purple-50 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400
                                @elseif($loan->status === 'fuelled') bg-teal-50 text-teal-700 dark:bg-teal-900/30 dark:text-teal-400
                                @elseif($loan->status === 'paid') bg-green-50 text-green-700 dark:bg-green-900/30 dark:text-green-400
                                @elseif($loan->status === 'rejected') bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-400
                                @elseif($loan->status === 'overdue') bg-red-100 text-red-800 dark:bg-red-900/50 dark:text-red-300
                                @else bg-neutral-100 text-neutral-600 dark:bg-neutral-700 dark:text-neutral-300 @endif">
                                {{ ucfirst($loan->status) }}
                            </span>
                        </td>
                        <td class="hidden sm:table-cell whitespace-nowrap px-6 py-4">
                            <div class="text-sm text-neutral-900 dark:text-white">
                                {{ $loan->created_at->format('M d, Y') }}</div>
                            <div class="text-xs text-neutral-500 dark:text-neutral-400">
                                {{ $loan->created_at->format('h:i:s A') }}</div>
                            @if ($loan->due_date)
                                <div class="text-xs text-neutral-500 dark:text-neutral-400">Due:
                                    {{ $loan->due_date->format('M d, Y') }}</div>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-1">
                                @if ($loan->status === 'pending')
                                    <flux:button size="sm" variant="ghost" icon="pencil-square"
                                        class="text-blue-600 hover:bg-blue-50"
                                        wire:click="editLoan({{ $loan->id }})" title="Edit" />
                                    <flux:button size="sm" variant="ghost" icon="check"
                                        class="text-emerald-600 hover:bg-emerald-50"
                                        wire:click="approveLoan({{ $loan->id }})" title="Approve" />
                                    <flux:button size="sm" variant="ghost" icon="x-mark"
                                        class="text-red-500 hover:bg-red-50"
                                        wire:click="rejectLoan({{ $loan->id }})" title="Reject" />
                                @elseif($loan->status === 'approved')
                                    <flux:button size="sm" variant="ghost" icon="banknotes"
                                        class="text-blue-600 hover:bg-blue-50"
                                        wire:click="disburseLoan({{ $loan->id }})" title="Disburse & Generate QR" />
                                @elseif($loan->status === 'disbursed')
                                    <a href="{{ route('loan.qr.display', $loan) }}" target="_blank"
                                        class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-medium bg-purple-50 text-purple-700 hover:bg-purple-100 transition-colors"
                                        title="View QR Code">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                                        </svg>
                                        QR Code
                                    </a>
                                @else
                                    <flux:button size="sm" variant="ghost" icon="eye"
                                        class="text-neutral-500 hover:bg-neutral-100"
                                        wire:click="editLoan({{ $loan->id }})" title="View" />
                                @endif

                                <flux:button size="sm" variant="ghost" icon="trash"
                                    class="text-neutral-400 hover:text-red-600"
                                    @click.prevent="confirmAction('This loan record will be permanently deleted.', () => $wire.deleteLoan({{ $loan->id }}))" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-neutral-500 dark:text-neutral-400">
                            <flux:icon.credit-card class="mx-auto mb-4 h-12 w-12 text-neutral-400" />
                            <p>No loans found matching your criteria.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Create/Edit Loan Modal -->
    <flux:modal wire:model="showModal" variant="flyout" class="max-w-3xl">
        <div class="p-4">
            <h2 class="mb-4 text-xl font-bold text-neutral-900 dark:text-white">
                {{ $editingLoan ? __('Edit Loan') : __('Create New Loan Request') }}
            </h2>

            <form wire:submit="saveLoan" class="grid gap-6">

                <!-- Rider & Loan Information -->
                <x-form-section title="Borrower & Loan Type">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:select wire:model="rider_id" label="Rider" required searchable>
                            <option value="">-- Choose a Rider --</option>
                            @foreach ($this->getRiders as $rider)
                                <option value="{{ $rider->rider_id }}">{{ $rider->full_name ?: $rider->email ?: 'Rider #' . $rider->rider_id }}</option>
                            @endforeach
                        </flux:select>

                        <flux:select wire:model="loan_type_id" label="Loan Type" required>
                            <option value="">-- Select Type --</option>
                            @foreach ($this->getLoanTypes as $type)
                                <option value="{{ $type->id }}">{{ $type->name }} ({{ $type->default_interest_rate }}%)</option>
                            @endforeach
                        </flux:select>
                    </div>
                </x-form-section>

                <!-- Financial Details -->
                <x-form-section title="Financial Information">
                    <div class="grid gap-4 sm:grid-cols-3">
                        <flux:input wire:model="amount" type="number" step="0.01" :label="'Loan Amount (' . \App\Services\SettingsService::currency() . ')'" placeholder="e.g. 5000" required />
                        <flux:input wire:model="interest_rate" type="number" step="0.01" label="Interest Rate (%)" placeholder="Leave blank for default" />
                        <flux:input wire:model="voucher_code" type="text" label="Voucher Code (Optional)" placeholder="e.g. LOAN-001" />
                    </div>
                </x-form-section>

                <!-- Loan Dates -->
                <x-form-section title="Loan Dates">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input wire:model="loan_date" type="date" label="Loan Date" />
                        <flux:input wire:model="due_date" type="date" label="Due Date" />
                    </div>
                </x-form-section>

                <!-- Purpose & Details -->
                <x-form-section title="Loan Purpose">
                    <flux:textarea wire:model="reason_for_loan" label="Reason/Purpose" rows="2" placeholder="e.g. Fuel purchase, Bike maintenance" required />
                </x-form-section>

                <!-- Fuel Station Information -->
                <x-form-section title="Fuel Station Details (Optional)">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:select wire:model.live="fuel_station_id" label="Fuel Station">
                            <option value="">-- None --</option>
                            @foreach ($this->getStations as $station)
                                <option value="{{ $station->id }}">{{ $station->name }}</option>
                            @endforeach
                        </flux:select>

                        <div>
                            <flux:label>Station Contact</flux:label>
                            @if($this->getStationContact)
                                <div class="mt-1 flex items-center gap-3 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-neutral-50 dark:bg-zinc-800 px-3 py-2.5">
                                    <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 text-xs font-bold">
                                        {{ strtoupper(substr($this->getStationContact->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-neutral-900 dark:text-white">{{ $this->getStationContact->name }}</p>
                                        @if($this->getStationContact->phone_number)
                                            <p class="text-xs text-neutral-500 dark:text-neutral-400">{{ $this->getStationContact->phone_number }}</p>
                                        @endif
                                    </div>
                                </div>
                            @else
                                <div class="mt-1 flex items-center gap-2 rounded-lg border border-dashed border-neutral-200 dark:border-neutral-700 px-3 py-2.5 text-sm text-neutral-400 dark:text-neutral-500">
                                    <flux:icon.user class="h-4 w-4" />
                                    {{ $this->fuel_station_id ? 'No contact assigned to this station' : 'Select a station first' }}
                                </div>
                            @endif
                        </div>
                    </div>
                </x-form-section>

                <!-- Additional Notes -->
                <x-form-section title="Additional Information">
                    <flux:textarea wire:model="notes" label="Notes" rows="2" placeholder="Any additional information about this loan..." />
                </x-form-section>

                <!-- Status (for editing) -->
                @if($editingLoan)
                    <x-form-section title="Status">
                        <flux:select wire:model="status" label="Loan Status">
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="disbursed">Disbursed (QR Issued)</option>
                            <option value="fuelled">Fuelled</option>
                            <option value="active">Active</option>
                            <option value="overdue">Overdue</option>
                            <option value="paid">Paid</option>
                            <option value="rejected">Rejected</option>
                        </flux:select>
                    </x-form-section>
                @endif

                <!-- Form Actions -->
                <div class="flex justify-end gap-3 pt-4 border-t border-neutral-200 dark:border-neutral-700">
                    <flux:button type="button" variant="ghost" wire:click="closeModal">{{ __('Cancel') }}</flux:button>
                    <flux:button type="submit" variant="primary">
                        {{ $editingLoan ? __('Update Loan') : __('Create Loan') }}
                    </flux:button>
                </div>
            </form>
        </div>
    </flux:modal>
</div>
