<?php

use App\Models\PaymentMethod;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('components.layouts.app')] #[Title('Payment Methods')] class extends Component {
    public bool $showModal = false;
    public $editingId = null;
    public string $name = '';
    public string $label = '';
    public string $description = '';
    public bool $is_active = true;

    #[Computed]
    public function paymentMethods()
    {
        return PaymentMethod::orderBy('name')->get();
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
        $this->reset(['editingId', 'name', 'label', 'description', 'is_active']);
    }

    public function editPaymentMethod($id): void
    {
        $type = PaymentMethod::findOrFail($id);
        $this->editingId = $type->id;
        $this->name = $type->name;
        $this->label = $type->label ?? '';
        $this->description = $type->description ?? '';
        $this->is_active = $type->is_active;
        $this->showModal = true;
    }

    public function savePaymentMethod(): void
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'label' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $data = [
            'name' => $this->name,
            'label' => $this->label,
            'description' => $this->description,
            'is_active' => $this->is_active,
        ];

        if ($this->editingId) {
            PaymentMethod::where('id', $this->editingId)->update($data);
            session()->flash('message', 'Payment method updated successfully.');
        } else {
            PaymentMethod::create($data);
            session()->flash('message', 'Payment method created successfully.');
        }

        $this->closeModal();
    }

    public function deletePaymentMethod($id): void
    {
        PaymentMethod::destroy($id);
        session()->flash('message', 'Payment method deleted successfully.');
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6 rounded-xl">
    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white">{{ __('Payment Methods') }}</h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">Configure supported payment systems integration</p>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="openModal">{{ __('Add Payment Method') }}</flux:button>
    </div>

    <x-flash-message />

    <!-- Data Table -->
    <div class="overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-zinc-900">
        <table class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-700">
            <thead class="bg-neutral-50 dark:bg-zinc-800/50">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Method</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Status</th>
                    <th class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                @forelse($this->paymentMethods as $method)
                    <tr class="transition-colors hover:bg-neutral-50 dark:hover:bg-zinc-800/30">
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="font-medium text-neutral-900 dark:text-white">{{ $method->name }}</div>
                            <div class="text-xs text-neutral-500 dark:text-neutral-400">{{ Str::limit($method->description, 50) }}</div>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $method->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-neutral-100 text-neutral-600 dark:bg-neutral-700 dark:text-neutral-300' }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $method->is_active ? 'bg-emerald-500' : 'bg-neutral-400' }}"></span>
                                {{ $method->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="editPaymentMethod({{ $method->id }})" />
                                <flux:button size="sm" variant="ghost" icon="trash" class="text-red-500 hover:text-red-600" @click.prevent="confirmAction('This payment method will be permanently deleted.', () => $wire.deletePaymentMethod({{ $method->id }}))" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-6 py-12 text-center text-neutral-500 dark:text-neutral-400">
                            <flux:icon.credit-card class="mx-auto mb-4 h-12 w-12 text-neutral-400" />
                            <p>No payment methods configured.</p>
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
                {{ $editingId ? __('Edit Payment Method') : __('Add Payment Method') }}
            </h2>

            <form wire:submit="savePaymentMethod" class="grid gap-6">
                <flux:input wire:model="name" label="Method Name" placeholder="e.g. M-PESA, Cash, Bank Transfer" required />
                <flux:input wire:model="label" label="Display Label" placeholder="e.g. Mobile Money" />
                <flux:textarea wire:model="description" label="Description" placeholder="Optional details..." />
                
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
