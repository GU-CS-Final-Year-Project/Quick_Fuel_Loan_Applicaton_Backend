<?php

use App\Models\LoanType;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('components.layouts.app')] #[Title('Loan Types')] class extends Component {
    public bool $showModal = false;
    public $editingId = null;
    public string $name = '';
    public string $label = '';
    public string $description = '';
    public $default_interest_rate = 0;
    public bool $is_active = true;

    #[Computed]
    public function loanTypes()
    {
        return LoanType::orderBy('name')->get();
    }

    public function openModal(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'name', 'label', 'description', 'default_interest_rate', 'is_active']);
    }

    public function editLoanType($id): void
    {
        $type = LoanType::findOrFail($id);
        $this->editingId = $type->id;
        $this->name = $type->name;
        $this->label = $type->label ?? '';
        $this->description = $type->description ?? '';
        $this->default_interest_rate = $type->default_interest_rate;
        $this->is_active = $type->is_active;
        $this->showModal = true;
    }

    public function saveLoanType(): void
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'label' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'default_interest_rate' => 'required|numeric|min:0|max:100',
            'is_active' => 'boolean',
        ]);

        $data = [
            'name' => $this->name,
            'label' => $this->label,
            'description' => $this->description,
            'default_interest_rate' => $this->default_interest_rate,
            'is_active' => $this->is_active,
        ];

        if ($this->editingId) {
            LoanType::where('id', $this->editingId)->update($data);
            session()->flash('message', 'Loan type updated successfully.');
        } else {
            LoanType::create($data);
            session()->flash('message', 'Loan type created successfully.');
        }

        $this->closeModal();
    }

    public function deleteLoanType($id): void
    {
        LoanType::destroy($id);
        session()->flash('message', 'Loan type deleted successfully.');
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6 rounded-xl">
    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white">{{ __('Loan Types') }}</h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">Configure financial loan products</p>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="openModal">{{ __('Add Loan Type') }}</flux:button>
    </div>

    <x-flash-message />

    <!-- Data Table -->
    <div class="overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-zinc-900">
        <table class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-700">
            <thead class="bg-neutral-50 dark:bg-zinc-800/50">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Type</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Interest Rate</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Status</th>
                    <th class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                @forelse($this->loanTypes as $type)
                    <tr class="transition-colors hover:bg-neutral-50 dark:hover:bg-zinc-800/30">
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="font-medium text-neutral-900 dark:text-white">{{ $type->name }}</div>
                            <div class="text-xs text-neutral-500 dark:text-neutral-400">{{ Str::limit($type->description, 50) }}</div>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="text-sm font-semibold text-neutral-900 dark:text-white">{{ number_format($type->default_interest_rate, 2) }}%</div>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $type->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-neutral-100 text-neutral-600 dark:bg-neutral-700 dark:text-neutral-300' }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $type->is_active ? 'bg-emerald-500' : 'bg-neutral-400' }}"></span>
                                {{ $type->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="editLoanType({{ $type->id }})" />
                                <flux:button size="sm" variant="ghost" icon="trash" class="text-red-500 hover:text-red-600" @click.prevent="confirmAction('This loan type will be permanently deleted.', () => $wire.deleteLoanType({{ $type->id }}))" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-12 text-center text-neutral-500 dark:text-neutral-400">
                            <flux:icon.banknotes class="mx-auto mb-4 h-12 w-12 text-neutral-400" />
                            <p>No loan types configured.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Flyout Modal -->
    <flux:modal wire:model="showModal" variant="flyout" class="max-w-xl">
        <div class="p-4">
            <h2 class="mb-4 text-xl font-bold text-neutral-900 dark:text-white">
                {{ $editingId ? __('Edit Loan Type') : __('Add Loan Type') }}
            </h2>

            <form wire:submit="saveLoanType" class="grid gap-6">
                <flux:input wire:model="name" label="Type Name" placeholder="e.g. Asset Financing, Cash Loan" required />
                <flux:input wire:model="label" label="Display Label" placeholder="e.g. Logbook Loan" />
                <flux:textarea wire:model="description" label="Description" placeholder="Optional conditions or details..." />
                <flux:input type="number" step="0.01" wire:model="default_interest_rate" label="Default Interest Rate (%)" required />
                
                <div>
                    <flux:label>Status</flux:label>
                    <div class="mt-2">
                        <flux:switch wire:model="is_active" label="Active" />
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-neutral-200 dark:border-neutral-700">
                    <flux:button type="button" variant="ghost" wire:click="closeModal">{{ __('Cancel') }}</flux:button>
                    <flux:button type="submit" variant="primary">{{ $editingId ? __('Save Changes') : __('Create') }}</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>
</div>
