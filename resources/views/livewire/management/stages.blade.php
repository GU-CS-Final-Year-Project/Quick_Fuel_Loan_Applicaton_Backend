<?php

use App\Models\Stage;
use App\Models\Rider;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('components.layouts.app')] #[Title('Stages')] class extends Component {
    public bool $showModal = false;
    public $editingId = null;

    public string $stage_name = '';
    public string $location = '';
    public string $status = 'active';
    public string $latitude = '';
    public string $longitude = '';
    public $leader_id = '';

    // Rider assignment
    public array $assigned_riders = [];

    #[Computed]
    public function stages()
    {
        return Stage::with('leader.user')->withCount('riders')->get();
    }

    #[Computed]
    public function availableRiders()
    {
        return Rider::with('user', 'stage')->get()->sortBy(fn($r) => $r->full_name ?? '');
    }

    #[Computed]
    public function availableLeaders()
    {
        return Rider::with('user')->get()->sortBy(fn($r) => $r->full_name ?? '');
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
        $this->reset(['editingId', 'stage_name', 'location', 'status', 'assigned_riders', 'latitude', 'longitude', 'leader_id']);
        $this->status = 'active';
        $this->assigned_riders = [];
    }

    public function editStage($id): void
    {
        $stage = Stage::with('riders')->findOrFail($id);
        $this->editingId      = $stage->stage_id;
        $this->stage_name     = $stage->stage_name;
        $this->location       = $stage->location ?? '';
        $this->status         = $stage->status ?? 'active';
        $this->latitude       = (string) ($stage->latitude ?? '');
        $this->longitude      = (string) ($stage->longitude ?? '');
        $this->leader_id      = $stage->leader_id ?? '';
        $this->assigned_riders = $stage->riders->pluck('rider_id')->toArray();
        $this->showModal = true;
    }

    public function setCoordinates($lat, $lon): void
    {
        $this->latitude  = (string) round($lat, 8);
        $this->longitude = (string) round($lon, 8);
    }

    public function saveStage(): void
    {
        $this->validate([
            'stage_name'       => 'required|string|max:255',
            'location'         => 'nullable|string|max:255',
            'status'           => 'required|string|in:active,inactive',
            'leader_id'        => 'nullable|exists:users,user_id',
            'latitude'         => 'nullable|numeric|between:-90,90',
            'longitude'        => 'nullable|numeric|between:-180,180',
            'assigned_riders'  => 'array',
            'assigned_riders.*'=> 'exists:riders,rider_id',
        ]);

        $stageData = [
            'stage_name' => $this->stage_name,
            'location'   => $this->location,
            'status'     => $this->status,
            'leader_id'  => $this->leader_id ?: null,
            'latitude'   => $this->latitude ?: null,
            'longitude'  => $this->longitude ?: null,
        ];

        if ($this->editingId) {
            $stage = Stage::findOrFail($this->editingId);
            $stage->update($stageData);
            $this->syncRiderAssignment($stage);
            session()->flash('message', 'Stage updated successfully.');
        } else {
            $stage = Stage::create($stageData);
            $this->syncRiderAssignment($stage);
            session()->flash('message', 'Stage created successfully.');
        }

        $this->closeModal();
    }

    private function syncRiderAssignment(Stage $stage): void
    {
        Rider::where('stage_id', $stage->stage_id)
            ->whereNotIn('rider_id', $this->assigned_riders)
            ->update(['stage_id' => null]);

        if (!empty($this->assigned_riders)) {
            Rider::whereIn('rider_id', $this->assigned_riders)
                ->update(['stage_id' => $stage->stage_id]);
        }
    }

    public function deleteStage($id): void
    {
        $stage = Stage::findOrFail($id);
        Rider::where('stage_id', $stage->stage_id)->update(['stage_id' => null]);
        $stage->delete();
        session()->flash('message', 'Stage deleted successfully.');
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6 rounded-xl">
    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white">{{ __('Stages') }}</h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">View and manage local rider stages</p>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="openModal">{{ __('Add Stage') }}</flux:button>
    </div>

    <x-flash-message />

    <!-- Stages Table -->
    <div class="overflow-x-auto rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-zinc-900">
        <table class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-700">
            <thead class="bg-neutral-50 dark:bg-zinc-800/50">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Stage Name</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Location</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Leader</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Riders</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Status</th>
                    <th class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                @forelse($this->stages as $stage)
                    <tr class="transition-colors hover:bg-neutral-50 dark:hover:bg-zinc-800/30">
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="font-medium text-neutral-900 dark:text-white">{{ $stage->stage_name }}</div>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="text-sm text-neutral-900 dark:text-white">{{ $stage->location ?? '—' }}</div>
                            @if($stage->latitude && $stage->longitude)
                                <div class="hidden sm:flex items-center gap-1 text-xs text-neutral-400 dark:text-neutral-500 mt-0.5">
                                    <flux:icon.map-pin class="h-3 w-3" />
                                    {{ number_format($stage->latitude, 4) }}, {{ number_format($stage->longitude, 4) }}
                                </div>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            @if($stage->leader)
                                <div class="flex items-center gap-2">
                                    <div class="flex h-7 w-7 items-center justify-center rounded-full bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 text-xs font-bold">
                                        {{ strtoupper(substr($stage->leader?->full_name ?? '?', 0, 1)) }}
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-neutral-900 dark:text-white">{{ $stage->leader?->full_name ?? 'Unknown' }}</p>
                                        <p class="text-xs text-neutral-400">{{ $stage->leader?->phone_number ?? '' }}</p>
                                    </div>
                                </div>
                            @else
                                <span class="text-xs text-neutral-400">No leader</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="text-sm font-medium text-neutral-600 dark:text-neutral-400">
                                {{ $stage->riders_count }} Riders
                            </div>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $stage->status === 'active' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-neutral-100 text-neutral-600 dark:bg-neutral-700 dark:text-neutral-300' }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $stage->status === 'active' ? 'bg-emerald-500' : 'bg-neutral-400' }}"></span>
                                {{ ucfirst($stage->status) }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="editStage({{ $stage->stage_id }})" />
                                <flux:button size="sm" variant="ghost" icon="trash" class="text-red-500 hover:text-red-600" @click.prevent="confirmAction('This stage will be deleted and all associated riders will be unassigned.', () => $wire.deleteStage({{ $stage->stage_id }}))" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-neutral-500 dark:text-neutral-400">
                            <flux:icon.map class="mx-auto mb-4 h-12 w-12 text-neutral-400" />
                            <p>No stages structured yet.</p>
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
                {{ $editingId ? __('Edit Stage') : __('Add Stage') }}
            </h2>

            <form wire:submit="saveStage" class="grid gap-6">

                <!-- Basic Info -->
                <x-form-section title="Stage Details">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input wire:model="stage_name" label="Stage Name" placeholder="e.g. Kampala Road Stage" required />
                        <flux:input wire:model="location" label="Physical Location" placeholder="e.g. Westside, Kampala" icon="map-pin" />
                    </div>
                </x-form-section>

                <!-- Stage Leader -->
                <x-form-section title="Stage Leader">
                    <flux:select wire:model="leader_id" label="Select Leader">
                        <option value="">-- No Leader Assigned --</option>
                        @foreach($this->availableLeaders as $rider)
                            <option value="{{ $rider->rider_id }}">
                                {{ $rider->full_name ?? 'Unknown' }}{{ $rider->phone_number ? ' (' . $rider->phone_number . ')' : '' }}
                            </option>
                        @endforeach
                    </flux:select>
                </x-form-section>

                <!-- GPS Coordinates -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between border-b pb-1 dark:border-neutral-700">
                        <h3 class="text-sm font-semibold text-neutral-900 dark:text-white">GPS Coordinates (Optional)</h3>
                        <button type="button" id="stageGeoBtn" onclick="fetchStageLocation()"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 dark:bg-blue-900/30 dark:text-blue-400 dark:hover:bg-blue-900/50 transition-colors">
                            <svg class="w-4 h-4" id="stageGeoIcon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                            <span id="stageGeoText">Get Location</span>
                        </button>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input wire:model="latitude" type="number" step="0.00000001" label="Latitude" placeholder="e.g. 0.3476" />
                        <flux:input wire:model="longitude" type="number" step="0.00000001" label="Longitude" placeholder="e.g. 32.5825" />
                    </div>
                    <p id="stageGeoError" class="text-xs text-red-600 dark:text-red-400 hidden"></p>
                </div>

                <!-- Rider Assignments -->
                <x-form-section title="Rider Assignments">
                    <flux:checkbox.group wire:model="assigned_riders" label="Select Riders To Assign">
                        <div class="max-h-60 overflow-y-auto space-y-2 border border-neutral-200 dark:border-neutral-700 rounded-lg p-3">
                            @forelse($this->availableRiders as $rider)
                                @php
                                    $additionalInfo = $rider->stage ? " (Currently: {$rider->stage->stage_name})" : '';
                                    if ($editingId && $rider->stage_id == $editingId) {
                                        $additionalInfo = " (Current Stage Member)";
                                    }
                                @endphp
                                <flux:checkbox value="{{ $rider->rider_id }}" label="{{ $rider->full_name ?? 'Unknown Rider' }}{{ $additionalInfo }}" />
                            @empty
                                <p class="text-xs text-neutral-500">No riders available in the system.</p>
                            @endforelse
                        </div>
                    </flux:checkbox.group>
                    <p class="text-xs text-neutral-500">Riders from other stages will be reassigned here.</p>
                </x-form-section>

                <!-- Status -->
                <x-form-section title="Status">
                    <flux:select wire:model="status" label="Current Status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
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

<script>
function fetchStageLocation() {
    const btn  = document.getElementById('stageGeoBtn');
    const icon = document.getElementById('stageGeoIcon');
    const text = document.getElementById('stageGeoText');
    const err  = document.getElementById('stageGeoError');

    err.classList.add('hidden');
    err.textContent = '';

    if (!navigator.geolocation) {
        err.textContent = 'Geolocation is not supported by your browser';
        err.classList.remove('hidden');
        return;
    }

    btn.disabled = true;
    text.textContent = 'Getting location...';
    icon.innerHTML = '<svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>';

    navigator.geolocation.getCurrentPosition(
        function(position) {
            @this.call('setCoordinates', position.coords.latitude, position.coords.longitude);
            btn.disabled = false;
            text.textContent = 'Location Updated';
            icon.innerHTML = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>';
            setTimeout(function() {
                text.textContent = 'Get Location';
                icon.innerHTML = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>';
            }, 2000);
        },
        function(err_obj) {
            const messages = {
                1: 'Location access denied. Please enable location permissions.',
                2: 'Location information unavailable.',
                3: 'Location request timed out.',
            };
            err.textContent = messages[err_obj.code] ?? 'Unable to retrieve location';
            err.classList.remove('hidden');
            btn.disabled = false;
            text.textContent = 'Get Location';
            icon.innerHTML = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>';
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
    );
}
</script>
