<?php

use App\Models\Bike;
use App\Models\Rider;
use App\Models\BikeAssignment;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('components.layouts.app')] #[Title('Bikes')] class extends Component {
    public bool $showModal = false;
    public $editingId = null;
    
    public string $bike_number = '';
    public string $type = '';
    public string $make = '';
    public string $model = '';
    public string $year = '';
    public string $color = '';
    public string $status = 'active';

    // Rider assignment
    public $assigned_rider_id = null;

    #[Computed]
    public function bikes()
    {
        return Bike::with(['currentAssignment.rider.user'])->orderBy('created_at', 'desc')->get();
    }

    #[Computed]
    public function riders()
    {
        return Rider::with(['user', 'currentAssignment'])->get()->sortBy(function($rider) {
            return $rider->full_name ?? '';
        });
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
        $this->reset([
            'editingId', 'bike_number', 'type', 'make', 'model', 
            'year', 'color', 'status', 'assigned_rider_id'
        ]);
        $this->status = 'active';
    }

    public function editBike($id): void
    {
        $bike = Bike::with('currentAssignment')->findOrFail($id);
        $this->editingId = $bike->bike_id;
        $this->bike_number = $bike->bike_number;
        $this->type = $bike->type ?? '';
        $this->make = $bike->make ?? '';
        $this->model = $bike->model ?? '';
        $this->year = $bike->year ?? '';
        $this->color = $bike->color ?? '';
        $this->status = $bike->status ?? 'active';
        
        $this->assigned_rider_id = $bike->currentAssignment?->rider_id;
        
        $this->showModal = true;
    }

    public function saveBike(): void
    {
        $this->validate([
            'bike_number' => 'required|string|max:50|unique:bikes,bike_number,' . $this->editingId . ',bike_id',
            'type' => 'nullable|string|max:50',
            'make' => 'nullable|string|max:50',
            'model' => 'nullable|string|max:50',
            'year' => 'nullable|string|max:10',
            'color' => 'nullable|string|max:50',
            'status' => 'required|string|in:active,inactive,under_maintenance,retired',
            'assigned_rider_id' => 'nullable|exists:riders,rider_id',
        ]);

        $bikeData = [
            'bike_number' => $this->bike_number,
            'type' => $this->type,
            'make' => $this->make,
            'model' => $this->model,
            'year' => $this->year,
            'color' => $this->color,
            'status' => $this->status,
        ];

        if ($this->editingId) {
            $bike = Bike::findOrFail($this->editingId);
            $bike->update($bikeData);
            $this->syncRiderAssignment($bike);
            session()->flash('message', 'Bike updated successfully.');
        } else {
            $bike = Bike::create($bikeData);
            if ($this->assigned_rider_id) {
                $this->syncRiderAssignment($bike);
            }
            session()->flash('message', 'Bike created successfully.');
        }

        $this->closeModal();
    }

    private function syncRiderAssignment(Bike $bike): void
    {
        $currentAssignment = $bike->currentAssignment;
        $currentRiderId = $currentAssignment?->rider_id;

        if ($this->assigned_rider_id != $currentRiderId) {
            // Un-assign current
            if ($currentAssignment) {
                $currentAssignment->update([
                    'status' => 'returned', 
                    'returned_at' => now()
                ]);
            }
            
            // Assign new rider
            if ($this->assigned_rider_id) {
                // Return any active bikes the new rider might already have
                BikeAssignment::where('rider_id', $this->assigned_rider_id)
                    ->where('status', 'active')
                    ->update(['status' => 'returned', 'returned_at' => now()]);

                BikeAssignment::create([
                    'bike_id' => $bike->bike_id,
                    'rider_id' => $this->assigned_rider_id,
                    'status' => 'active',
                    'assigned_at' => now(),
                ]);
            }
        }
    }

    public function deleteBike($id): void
    {
        $bike = Bike::findOrFail($id);
        // Turn off assignment
        if ($bike->currentAssignment) {
            $bike->currentAssignment->update(['status' => 'returned', 'returned_at' => now()]);
        }
        $bike->delete();
        session()->flash('message', 'Bike removed successfully.');
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6 rounded-xl">
    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white">{{ __('Bikes') }}</h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">View and manage the vehicle fleet</p>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="openModal">{{ __('Add Bike') }}</flux:button>
    </div>

    <x-flash-message />

    <!-- Bikes Table -->
    <div class="overflow-x-auto rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-zinc-900">
        <table class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-700">
            <thead class="bg-neutral-50 dark:bg-zinc-800/50">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Registration</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Vehicle</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Assigned Rider</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Status</th>
                    <th class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                @forelse($this->bikes as $bike)
                    <tr class="transition-colors hover:bg-neutral-50 dark:hover:bg-zinc-800/30">
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="font-medium text-neutral-900 dark:text-white">{{ $bike->bike_number }}</div>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="text-sm text-neutral-900 dark:text-white">{{ $bike->make }} {{ $bike->model }}</div>
                            <div class="text-xs text-neutral-500 dark:text-neutral-400">{{ $bike->color ?? '' }} {{ $bike->type }}</div>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            @if($bike->currentAssignment && $bike->currentAssignment->rider && $bike->currentAssignment->rider->user)
                                <div class="text-sm font-medium text-emerald-600 dark:text-emerald-400">
                                    {{ $bike->currentAssignment->rider->full_name }}
                                </div>
                            @else
                                <span class="text-xs text-neutral-500 dark:text-neutral-400">Not Assigned</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            @php
                                $statusBadgeColors = [
                                    'active' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
                                    'inactive' => 'bg-neutral-100 text-neutral-600 dark:bg-neutral-700 dark:text-neutral-300',
                                    'under_maintenance' => 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
                                    'retired' => 'bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-400',
                                ];
                                
                                $statusDotColors = [
                                    'active' => 'bg-emerald-500',
                                    'inactive' => 'bg-neutral-400',
                                    'under_maintenance' => 'bg-amber-500',
                                    'retired' => 'bg-red-500',
                                ];
                                
                                $colorClass = $statusBadgeColors[$bike->status] ?? $statusBadgeColors['inactive'];
                                $dotClass = $statusDotColors[$bike->status] ?? $statusDotColors['inactive'];
                            @endphp
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $colorClass }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $dotClass }}"></span>
                                {{ ucfirst(str_replace('_', ' ', $bike->status)) }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="editBike({{ $bike->bike_id }})" />
                                <flux:button size="sm" variant="ghost" icon="trash" class="text-red-500 hover:text-red-600" @click.prevent="confirmAction('This bike record will be permanently deleted.', () => $wire.deleteBike({{ $bike->bike_id }}))" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-neutral-500 dark:text-neutral-400">
                            <flux:icon.truck class="mx-auto mb-4 h-12 w-12 text-neutral-400" />
                            <p>No bikes recorded yet.</p>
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
                {{ $editingId ? __('Edit Bike') : __('Add Bike') }}
            </h2>

            <form wire:submit="saveBike" class="grid gap-6">
                <!-- Vehicle Info -->
                <x-form-section title="Vehicle Identification">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input wire:model="bike_number" label="Registration Number" required />
                        <flux:input wire:model="type" label="Type" placeholder="e.g. Motorcycle" />
                        <flux:input wire:model="make" label="Make" placeholder="e.g. Bajaj, TVS" />
                        <flux:input wire:model="model" label="Model" placeholder="e.g. Boxer 150" />
                        <flux:input wire:model="color" label="Color" placeholder="e.g. Red, Blue" />
                        <flux:input wire:model="year" label="Year" placeholder="e.g. 2023" />
                    </div>
                </x-form-section>

                <!-- Assignment -->
                <x-form-section title="Rider Assignment">
                    <flux:select wire:model="assigned_rider_id" label="Assigned Rider">
                        <option value="">-- No Rider Assigned --</option>
                        @foreach($this->riders as $rider)
                            @php
                                $status = $rider->currentAssignment ? '(Occupied)' : '';
                            @endphp
                            <option value="{{ $rider->rider_id }}">{{ $rider->full_name ?? 'Unknown Rider' }} {{ $status }}</option>
                        @endforeach
                    </flux:select>
                    <p class="text-xs text-neutral-500">Choosing a new rider will unassign the previous rider and vehicle automatically.</p>
                </x-form-section>

                <!-- Status -->
                <x-form-section title="Vehicle Condition">
                    <flux:select wire:model="status" label="Current Status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="under_maintenance">Under Maintenance</option>
                        <option value="retired">Retired</option>
                    </flux:select>
                </x-form-section>

                <div class="flex justify-end gap-3 pt-4 border-t border-neutral-200 dark:border-neutral-700">
                    <flux:button type="button" variant="ghost" wire:click="closeModal">{{ __('Cancel') }}</flux:button>
                    <flux:button type="submit" variant="primary">{{ $editingId ? __('Save Changes') : __('Create') }}</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>
</div>
