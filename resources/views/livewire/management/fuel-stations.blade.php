<?php

use App\Models\FuelStation;
use App\Models\FuelType;
use App\Models\User;
use App\Services\SettingsService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('components.layouts.app')] #[Title('Fuel Stations')] class extends Component {
    public bool $showModal = false;
    public $editingStation = null;
    public string $search = '';
    public string $name = '';
    public string $location = '';
    public string $fuel_price = '';
    public string $commission_rate = '';
    public string $status = 'active';
    public string $notes = '';
    public $fuel_type_id = '';
    public $primary_member_id = '';
    public string $latitude = '';
    public string $longitude = '';

    #[Computed]
    public function stations()
    {
        $query = FuelStation::with(['primaryMember', 'fuelType'])->orderBy('name');

        if ($this->search !== '') {
            $query->where(function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                    ->orWhere('location', 'like', '%' . $this->search . '%');
            });
        }

        return $query->get();
    }

    #[Computed]
    public function fuelTypes()
    {
        return FuelType::where('is_active', true)->orderBy('name')->get();
    }

    #[Computed]
    public function stationMembers()
    {
        // Only show users with manager-level roles
        $managerRoleIds = \App\Models\Role::where(function ($q) {
            $q->where('role_name', 'like', '%manager%')
              ->orWhere('role_name', 'like', '%admin%')
              ->orWhere('role_name', 'like', '%supervisor%');
        })->pluck('role_id');

        return User::where('status', 'active')
            ->whereHas('roles', fn ($q) => $q->whereIn('roles.role_id', $managerRoleIds))
            ->get()
            ->sortBy(fn ($u) => $u->name ?? '')
            ->values();
    }

    public function openModal(): void
    {
        $this->reset(['name', 'location', 'fuel_price', 'commission_rate', 'status', 'notes', 'fuel_type_id', 'primary_member_id', 'latitude', 'longitude', 'editingStation']);
        $this->status          = 'active';
        $this->commission_rate = (string) SettingsService::defaultCommissionRate();
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->reset(['name', 'location', 'fuel_price', 'commission_rate', 'status', 'notes', 'fuel_type_id', 'primary_member_id', 'latitude', 'longitude', 'editingStation']);
    }

    public function editStation($stationId): void
    {
        $station = FuelStation::find($stationId);

        if (! $station) {
            return;
        }

        $this->editingStation = $stationId;
        $this->name = $station->name;
        $this->location = $station->location;
        $this->fuel_price = (string) $station->fuel_price;
        $this->commission_rate = (string) $station->commission_rate;
        $this->status = strtolower((string) $station->status);
        $this->notes = $station->notes ?? '';
        $this->fuel_type_id = $station->fuel_type_id ?? '';
        $this->primary_member_id = $station->primary_member_id ?? '';
        $this->latitude = (string) ($station->latitude ?? '');
        $this->longitude = (string) ($station->longitude ?? '');
        $this->showModal = true;
    }

    public function saveStation(): void
    {
        $this->validate([
            'name' => 'required|string|max:100',
            'location' => 'required|string|max:255',
            'fuel_type_id' => 'nullable|exists:fuel_types,id',
            'primary_member_id' => 'nullable|exists:users,user_id',
            'fuel_price' => 'nullable|numeric|min:0',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'status' => 'required|in:active,inactive,suspended',
            'notes' => 'nullable|string',
        ]);

        $data = [
            'name' => $this->name,
            'location' => $this->location,
            'fuel_type_id' => $this->fuel_type_id ?: null,
            'primary_member_id' => $this->primary_member_id ?: null,
            'fuel_price' => $this->fuel_price ?: 0,
            'commission_rate' => $this->commission_rate ?: 0,
            'latitude' => $this->latitude ?: null,
            'longitude' => $this->longitude ?: null,
            'status' => $this->status,
            'notes' => $this->notes,
        ];

        if ($this->editingStation) {
            FuelStation::where('id', $this->editingStation)->update($data);
            session()->flash('message', 'Fuel Station updated successfully.');
        } else {
            FuelStation::create($data);
            session()->flash('message', 'Fuel Station created successfully.');
        }

        $this->closeModal();
    }

    public function fetchGeolocation(): void
    {
        // This method will be called from JavaScript
        // JavaScript will handle the geolocation API call
    }

    public function setCoordinates($lat, $lon): void
    {
        $this->latitude = (string) round($lat, 8);
        $this->longitude = (string) round($lon, 8);
    }

    public function deleteStation($stationId): void
    {
        FuelStation::where('id', $stationId)->delete();
        session()->flash('message', 'Fuel Station deleted successfully.');
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6 rounded-xl">
    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white">{{ __('Fuel Stations') }}</h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">Manage partner fuel stations, pricing, and
                commissions.</p>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="openModal">{{ __('Add Station') }}</flux:button>
    </div>

    <x-flash-message />

    <!-- Search and Filter -->
    <x-search-bar placeholder="Search stations by name, location..." :count="$this->stations->count()" count-label="station" />

    <!-- Stations Table -->
    <div
        class="overflow-x-auto rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-zinc-900">
        <table class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-700">
            <thead class="bg-neutral-50 dark:bg-zinc-800/50">
                <tr>
                    <th
                        class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Station Info</th>
                    <th
                        class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Contact</th>
                    <th
                        class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Financials</th>
                    <th
                        class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Status</th>
                    <th
                        class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                @forelse($this->stations as $station)
                    <tr class="transition-colors hover:bg-neutral-50 dark:hover:bg-zinc-800/30">
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="flex items-center gap-4">
                                <div
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-orange-100 dark:bg-orange-900/30 text-orange-600 dark:text-orange-400">
                                    <flux:icon.home class="h-6 w-6" />
                                    <!-- Using generic home/building icon as pump might not exist -->
                                </div>
                                <div>
                                    <div class="font-semibold text-neutral-900 dark:text-white">{{ $station->name }}
                                    </div>
                                    <div class="flex items-center gap-1 text-xs text-neutral-500 dark:text-neutral-400">
                                        <flux:icon.map-pin class="h-3 w-3" />
                                        {{ $station->location }}
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="flex flex-col gap-1">
                                @if ($station->primaryMember)
                                    <div class="flex items-center gap-2 text-sm text-neutral-900 dark:text-white">
                                        <flux:icon.user class="h-3.5 w-3.5 text-neutral-400" />
                                        {{ $station->primaryMember->name }}
                                    </div>
                                    <div class="flex items-center gap-2 text-xs text-neutral-500 dark:text-neutral-400">
                                        <flux:icon.phone class="h-3 w-3" />
                                        {{ $station->primaryMember->phone_number ?? 'N/A' }}
                                    </div>
                                @else
                                    <span class="text-xs text-neutral-400">No contact assigned</span>
                                @endif
                            </div>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="flex flex-col gap-1">
                                <div class="text-sm font-medium text-neutral-900 dark:text-white">
                                    {{ number_format($station->fuel_price, 2) }} <span
                                        class="text-xs text-neutral-500 font-normal">{{ \App\Services\SettingsService::currency() }}/L</span>
                                </div>
                                <div class="text-xs text-emerald-600 dark:text-emerald-400">
                                    {{ $station->commission_rate }}% Comm.
                                </div>
                            </div>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            @php($isActive = strtolower((string) $station->status) === 'active')
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $isActive ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-neutral-100 text-neutral-600 dark:bg-neutral-700 dark:text-neutral-300' }}">
                                <span
                                    class="h-1.5 w-1.5 rounded-full {{ $isActive ? 'bg-emerald-500' : 'bg-neutral-400' }}"></span>
                                {{ ucfirst($station->status) }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <flux:button size="sm" variant="ghost" icon="pencil-square"
                                    wire:click="editStation({{ $station->id }})" />
                                <flux:button size="sm" variant="ghost" icon="trash"
                                    class="text-red-500 hover:text-red-600"
                                    @click.prevent="confirmAction('This fuel station will be permanently deleted.', () => $wire.deleteStation({{ $station->id }}))" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center">
                                <div
                                    class="flex h-12 w-12 items-center justify-center rounded-full bg-neutral-100 dark:bg-neutral-800">
                                    <flux:icon.building-storefront class="h-6 w-6 text-neutral-400" />
                                </div>
                                <h3 class="mt-4 text-sm font-semibold text-neutral-900 dark:text-white">No fuel stations
                                    found</h3>
                                <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">Get started by creating a
                                    new station.</p>
                                <flux:button variant="primary" icon="plus" wire:click="openModal" class="mt-4">Add
                                    Station</flux:button>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Modal -->
    <flux:modal wire:model="showModal" variant="flyout" class="max-w-xl">
        <div class="p-4">
            <h2 class="mb-6 text-xl font-bold text-neutral-900 dark:text-white flex items-center gap-2">
                <div
                    class="flex h-8 w-8 items-center justify-center rounded-lg bg-orange-100 dark:bg-orange-900/30 text-orange-600 dark:text-orange-400">
                    <flux:icon.home class="h-5 w-5" />
                </div>
                {{ $editingStation ? __('Edit Station') : __('New Fuel Station') }}
            </h2>

            <form wire:submit="saveStation" class="space-y-6">
                <!-- Basic Info -->
                <x-form-section title="Station Details">
                    <flux:input wire:model="name" label="Station Name" placeholder="e.g. Shell Kampala Road" required />
                    <flux:input wire:model="location" label="Location" placeholder="e.g. Kampala, Uganda" icon="map-pin"
                        required />
                </x-form-section>

                <!-- Fuel Type & Primary Member -->
                <x-form-section title="Station Management">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:select wire:model="fuel_type_id" label="Fuel Type">
                            <option value="">-- Select Type --</option>
                            @foreach($this->fuelTypes as $type)
                                <option value="{{ $type->id }}">{{ $type->name }}</option>
                            @endforeach
                        </flux:select>
                        <flux:select wire:model="primary_member_id" label="Primary Contact (Manager/Admin)">
                            <option value="">-- Select Manager --</option>
                            @forelse($this->stationMembers as $member)
                                <option value="{{ $member->user_id }}">{{ $member->name }} {{ $member->phone_number ? '(' . $member->phone_number . ')' : '' }}</option>
                            @empty
                                <option value="" disabled>No managers found — assign Administrator role to a user first</option>
                            @endforelse
                        </flux:select>
                    </div>
                </x-form-section>

                <!-- Location Coordinates -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h3
                            class="text-sm font-medium text-neutral-900 dark:text-white border-b border-neutral-200 dark:border-neutral-700 pb-1">
                            GPS Coordinates (Optional)</h3>
                        <button type="button" id="geoBtn" onclick="fetchUserLocation()"
                            class="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-medium rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 dark:bg-blue-900/30 dark:text-blue-400 dark:hover:bg-blue-900/50 transition-colors">
                            <svg class="w-4 h-4" id="geoIcon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                            <span id="geoText">Get Location</span>
                        </button>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input wire:model="latitude" type="number" step="0.00000001" label="Latitude" placeholder="e.g. 0.3476" />
                        <flux:input wire:model="longitude" type="number" step="0.00000001" label="Longitude" placeholder="e.g. 32.5825" />
                    </div>
                    <p id="geoError" class="text-xs text-red-600 dark:text-red-400 hidden"></p>
                </div>

                <!-- Financials & Status -->
                <x-form-section title="Financials & Status">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input wire:model="fuel_price" type="number" step="0.01" :label="\App\Services\SettingsService::currency() . '/L Fuel Price'"
                            icon="currency-dollar" />
                        <flux:input wire:model="commission_rate" type="number" step="0.01"
                            label="Commission (%)" icon="percent-badge" />
                    </div>
                    <div class="pt-2">
                        <flux:select wire:model="status" label="Status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="suspended">Suspended</option>
                        </flux:select>
                    </div>
                </x-form-section>

                <!-- Notes -->
                <div class="space-y-3">
                    <flux:textarea wire:model="notes" label="Additional Notes"
                        placeholder="Any specific agreements or details..." />
                </div>

                <!-- Action Buttons -->
                <div
                    class="flex items-center justify-end gap-3 pt-6 border-t border-neutral-200 dark:border-neutral-700">
                    <flux:button type="button" variant="ghost" wire:click="closeModal">{{ __('Cancel') }}
                    </flux:button>
                    <flux:button type="submit" variant="primary">
                        {{ $editingStation ? __('Save Changes') : __('Create Station') }}</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>
</div>

<script>
function fetchUserLocation() {
    const btn = document.getElementById('geoBtn');
    const icon = document.getElementById('geoIcon');
    const text = document.getElementById('geoText');
    const error = document.getElementById('geoError');

    // Reset error
    error.classList.add('hidden');
    error.textContent = '';

    // Check if geolocation is supported
    if (!navigator.geolocation) {
        error.textContent = 'Geolocation is not supported by your browser';
        error.classList.remove('hidden');
        return;
    }

    // Update button state to loading
    btn.disabled = true;
    text.textContent = 'Getting location...';
    icon.innerHTML = '<svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>';

    // Get current position
    navigator.geolocation.getCurrentPosition(
        function(position) {
            // Success — update Livewire component
            @this.call('setCoordinates', position.coords.latitude, position.coords.longitude);

            // Reset button to success state
            btn.disabled = false;
            text.textContent = 'Location Updated';
            icon.innerHTML = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>';

            // Revert button after 2 seconds
            setTimeout(function() {
                text.textContent = 'Get Location';
                icon.innerHTML = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>';
            }, 2000);
        },
        function(err) {
            let errorMessage = 'Unable to retrieve location';

            switch (err.code) {
                case err.PERMISSION_DENIED:
                    errorMessage = 'Location access denied. Please enable location permissions.';
                    break;
                case err.POSITION_UNAVAILABLE:
                    errorMessage = 'Location information unavailable.';
                    break;
                case err.TIMEOUT:
                    errorMessage = 'Location request timed out.';
                    break;
            }

            error.textContent = errorMessage;
            error.classList.remove('hidden');

            // Reset button state
            btn.disabled = false;
            text.textContent = 'Get Location';
            icon.innerHTML = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>';
        },
        {
            enableHighAccuracy: true,
            timeout: 10000,
            maximumAge: 0
        }
    );
}
</script>
