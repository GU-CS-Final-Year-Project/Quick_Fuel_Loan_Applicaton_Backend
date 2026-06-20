<?php

use App\Models\Guarantor;
use Livewire\WithFileUploads;
use function Livewire\Volt\{layout, state, title, computed, uses};

layout('components.layouts.app');
title(__('Guarantors'));

uses([WithFileUploads::class]);

state([
    'showModal'        => false,
    'editingGuarantor' => null,
    'search'           => '',

    'name'         => '',
    'phone'        => '',
    'id_number'    => '',
    'email'        => '',
    'relationship' => '',
    'address'      => '',
    'notes'        => '',
    'profile_photo'=> null,
    'id_photo'     => null,
]);

$getGuarantors = computed(function () {
    $query = Guarantor::with('rider.user')->orderBy('name');

    if ($this->search) {
        $query->where(function ($q) {
            $q->where('name', 'like', '%' . $this->search . '%')
              ->orWhere('phone_number', 'like', '%' . $this->search . '%')
              ->orWhereHas('rider', function ($r) {
                  $r->where('full_name', 'like', '%' . $this->search . '%');
              });
        });
    }

    return $query->get();
});

$openModal = function () {
    $this->reset(['name', 'phone', 'id_number', 'email', 'relationship', 'address', 'notes', 'profile_photo', 'id_photo', 'editingGuarantor']);
    $this->showModal = true;
};

$closeModal = function () {
    $this->showModal = false;
    $this->reset(['name', 'phone', 'id_number', 'email', 'relationship', 'address', 'notes', 'profile_photo', 'id_photo', 'editingGuarantor']);
};

$editGuarantor = function ($guarantorId) {
    $guarantor = Guarantor::find($guarantorId);
    if ($guarantor) {
        $this->editingGuarantor = $guarantorId;
        $this->name         = $guarantor->name;
        $this->phone        = $guarantor->phone_number ?? '';
        $this->id_number    = $guarantor->national_id_number ?? '';
        $this->email        = $guarantor->email ?? '';
        $this->relationship = $guarantor->relationship ?? '';
        $this->address      = $guarantor->address ?? '';
        $this->notes        = $guarantor->notes ?? '';
        $this->profile_photo = null;
        $this->id_photo      = null;
        $this->showModal = true;
    }
};

$saveGuarantor = function () {
    $this->validate([
        'name'          => 'required|string|max:100',
        'phone'         => 'nullable|string|max:20',
        'id_number'     => 'nullable|string|max:50',
        'email'         => 'nullable|email|max:150',
        'relationship'  => 'nullable|string|max:50',
        'profile_photo' => 'nullable|image|max:2048',
        'id_photo'      => 'nullable|image|max:2048',
    ]);

    $data = [
        'name'               => $this->name,
        'phone_number'       => $this->phone ?: null,
        'national_id_number' => $this->id_number ?: null,
        'email'              => $this->email ?: null,
        'relationship'       => $this->relationship ?: null,
        'address'            => $this->address ?: null,
        'notes'              => $this->notes ?: null,
        'status'             => 'active',
        'created_by'         => auth()->id(),
    ];

    if ($this->profile_photo) {
        $data['profile_photo_url'] = $this->profile_photo->store('guarantors/profiles', 'public');
    }

    if ($this->id_photo) {
        $data['id_photo_url'] = $this->id_photo->store('guarantors/ids', 'public');
    }

    if ($this->editingGuarantor) {
        Guarantor::where('id', $this->editingGuarantor)->update($data);
        session()->flash('message', 'Guarantor updated successfully.');
    } else {
        Guarantor::create($data);
        session()->flash('message', 'Guarantor added successfully.');
    }

    $this->closeModal();
};

$deleteGuarantor = function ($guarantorId) {
    Guarantor::where('id', $guarantorId)->delete();
    session()->flash('message', 'Guarantor deleted.');
};

// end

?>

<div class="flex h-full w-full flex-1 flex-col gap-6 rounded-xl">
    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white">{{ __('Guarantors') }}</h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">Manage loan guarantors</p>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="openModal">{{ __('Add Guarantor') }}</flux:button>
    </div>

    <x-flash-message />

    <!-- Search -->
    <x-search-bar placeholder="Search by name, phone, or rider..." />

    <!-- Guarantors Table -->
    <div
        class="overflow-x-auto rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-zinc-900">
        <table class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-700">
            <thead class="bg-neutral-50 dark:bg-zinc-800/50">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Guarantor</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Contact</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Linked Rider</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Relationship</th>
                    <th class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                @forelse($this->getGuarantors as $guarantor)
                    <tr class="transition-colors hover:bg-neutral-50 dark:hover:bg-zinc-800/30">
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="h-9 w-9 shrink-0 rounded-full overflow-hidden bg-neutral-100 dark:bg-neutral-800 flex items-center justify-center">
                                    @if($guarantor->profile_photo_url)
                                        <img src="{{ Storage::url($guarantor->profile_photo_url) }}" alt="{{ $guarantor->name }}" class="h-full w-full object-cover">
                                    @else
                                        <span class="text-sm font-bold text-neutral-500">{{ strtoupper(substr($guarantor->name, 0, 1)) }}</span>
                                    @endif
                                </div>
                                <div>
                                    <div class="font-semibold text-neutral-900 dark:text-white">{{ $guarantor->name }}</div>
                                    <div class="text-xs text-neutral-500 dark:text-neutral-400">ID: {{ $guarantor->id_number ?: 'N/A' }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="text-sm text-neutral-900 dark:text-white">{{ $guarantor->phone }}</div>
                            <div class="text-xs text-neutral-500 dark:text-neutral-400">
                                {{ Str::limit($guarantor->address, 20) }}</div>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            @if($guarantor->rider)
                                <div class="font-medium text-neutral-900 dark:text-white">
                                    {{ $guarantor->rider?->full_name ?? 'Unknown' }}
                                </div>
                                <div class="text-xs text-neutral-500 dark:text-neutral-400">
                                    {{ $guarantor->rider?->phone_number ?? '' }}
                                </div>
                            @else
                                <span class="text-xs text-neutral-400">Not linked</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <span
                                class="inline-flex rounded-lg bg-neutral-100 px-2 py-1 text-xs font-medium text-neutral-600 dark:bg-neutral-700 dark:text-neutral-300">
                                {{ $guarantor->relationship ?: 'None' }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 text-right">
                            <flux:button size="sm" variant="ghost" icon="pencil-square"
                                wire:click="editGuarantor({{ $guarantor->id }})" />
                            <flux:button size="sm" variant="ghost" icon="trash"
                                class="text-red-500 hover:text-red-600"
                                @click.prevent="confirmAction('This guarantor will be permanently deleted.', () => $wire.deleteGuarantor({{ $guarantor->id }}))" />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-neutral-500 dark:text-neutral-400">
                            <p>No guarantors found.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Modal -->
    <flux:modal wire:model="showModal" variant="flyout" class="max-w-xl">
        <div class="p-2">
            <h2 class="mb-4 text-xl font-bold text-neutral-900 dark:text-white">
                {{ $editingGuarantor ? __('Edit Guarantor') : __('Add Guarantor') }}</h2>

            <form wire:submit="saveGuarantor" class="space-y-4">

                <!-- Basic Info -->
                <x-form-section title="Personal Details">
                    <flux:input wire:model="name" label="Full Name" required />

                    <div class="grid grid-cols-2 gap-4">
                        <flux:input wire:model="phone" label="Phone Number" icon="phone" />
                        <flux:input wire:model="id_number" label="National ID" icon="identification" />
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <flux:input wire:model="relationship" label="Relationship to Rider" placeholder="e.g. Brother, Spouse" />
                        <flux:input wire:model="address" label="Address/Location" icon="map-pin" />
                    </div>
                </x-form-section>

                <!-- Photos -->
                <x-form-section title="Photos & Proof">
                    <div class="grid grid-cols-2 gap-4">
                        <!-- Profile Photo -->
                        <div class="space-y-2">
                            <flux:label>Profile Photo</flux:label>
                            @if($editingGuarantor && ($existing = \App\Models\Guarantor::find($editingGuarantor)?->profile_photo_url))
                                <div class="mb-2">
                                    <img src="{{ Storage::url($existing) }}" alt="Profile" class="h-16 w-16 rounded-full object-cover border border-neutral-200 dark:border-neutral-700">
                                    <p class="text-xs text-neutral-400 mt-1">Current photo</p>
                                </div>
                            @endif
                            <flux:input type="file" wire:model="profile_photo" accept="image/*" />
                            @error('profile_photo') <p class="text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>

                        <!-- ID Photo -->
                        <div class="space-y-2">
                            <flux:label>ID / Document Photo</flux:label>
                            @if($editingGuarantor && ($existingId = \App\Models\Guarantor::find($editingGuarantor)?->id_photo_url))
                                <div class="mb-2">
                                    <img src="{{ Storage::url($existingId) }}" alt="ID Photo" class="h-16 w-24 rounded-lg object-cover border border-neutral-200 dark:border-neutral-700">
                                    <p class="text-xs text-neutral-400 mt-1">Current ID photo</p>
                                </div>
                            @endif
                            <flux:input type="file" wire:model="id_photo" accept="image/*" />
                            @error('id_photo') <p class="text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </x-form-section>

                <!-- Notes -->
                <flux:textarea wire:model="notes" label="Notes" rows="2" />

                <div class="flex justify-end gap-3 pt-4 border-t border-neutral-200 dark:border-neutral-700">
                    <flux:button type="button" variant="ghost" wire:click="closeModal">{{ __('Cancel') }}</flux:button>
                    <flux:button type="submit" variant="primary">{{ __('Save Guarantor') }}</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>
</div>
