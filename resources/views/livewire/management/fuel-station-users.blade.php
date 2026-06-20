<?php

use App\Models\StationStaff;
use App\Models\FuelStation;
use App\Models\Role;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new #[Layout('components.layouts.app')] #[Title('Station Staff')] class extends Component {
    use WithFileUploads;

    public bool $showModal = false;
    public $editingId = null;
    public string $search = '';
    public string $stationFilter = '';

    // Form fields
    public string $full_name = '';
    public string $phone_number = '';
    public string $email = '';
    public string $national_id_number = '';
    public string $date_of_birth = '';
    public string $gender = '';
    public string $address = '';
    public $fuel_station_id = '';
    public $role_id = '';
    public $manager_id = '';
    public string $registration_date = '';
    public string $left_date = '';
    public string $status = 'active';
    public string $notes = '';
    public $profile_photo = null;
    public $national_id_photo = null;

    #[Computed]
    public function staff()
    {
        $query = StationStaff::with(['fuelStation', 'role', 'manager'])
            ->orderBy('full_name');

        if ($this->search !== '') {
            $query->where(function ($q) {
                $q->where('full_name', 'like', '%' . $this->search . '%')
                  ->orWhere('phone_number', 'like', '%' . $this->search . '%')
                  ->orWhere('national_id_number', 'like', '%' . $this->search . '%');
            });
        }

        if ($this->stationFilter !== '') {
            $query->where('fuel_station_id', $this->stationFilter);
        }

        return $query->get();
    }

    #[Computed]
    public function stations()
    {
        return FuelStation::where('status', 'active')->orderBy('name')->get();
    }

    #[Computed]
    public function roles()
    {
        return Role::orderBy('role_name')->get();
    }

    // Managers = active staff at the selected station (including self when editing)
    #[Computed]
    public function managers()
    {
        if (!$this->fuel_station_id) return collect();

        return StationStaff::with('role')
            ->where('fuel_station_id', $this->fuel_station_id)
            ->where('status', 'active')
            ->orderBy('full_name')
            ->get();
    }

    public function openModal(): void
    {
        $this->reset(['editingId', 'full_name', 'phone_number', 'email', 'national_id_number',
            'date_of_birth', 'gender', 'address', 'fuel_station_id', 'role_id', 'manager_id',
            'left_date', 'notes', 'profile_photo', 'national_id_photo']);
        $this->status            = 'active';
        $this->registration_date = now()->format('Y-m-d');
        $this->showModal         = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->reset(['editingId', 'full_name', 'phone_number', 'email', 'national_id_number',
            'date_of_birth', 'gender', 'address', 'fuel_station_id', 'role_id', 'manager_id',
            'registration_date', 'left_date', 'notes', 'profile_photo', 'national_id_photo']);
    }

    public function editStaff($id): void
    {
        $s = StationStaff::findOrFail($id);

        $this->editingId          = $id;
        $this->full_name          = $s->full_name;
        $this->phone_number       = $s->phone_number ?? '';
        $this->email              = $s->email ?? '';
        $this->national_id_number = $s->national_id_number ?? '';
        $this->date_of_birth      = $s->date_of_birth?->format('Y-m-d') ?? '';
        $this->gender             = $s->gender ?? '';
        $this->address            = $s->address ?? '';
        $this->fuel_station_id    = $s->fuel_station_id;
        $this->role_id            = $s->role_id ?? '';
        $this->manager_id         = $s->manager_id ?? '';
        $this->registration_date  = $s->registration_date?->format('Y-m-d') ?? '';
        $this->left_date          = $s->left_date?->format('Y-m-d') ?? '';
        $this->status             = $s->status;
        $this->notes              = $s->notes ?? '';
        $this->showModal          = true;
    }

    public function saveStaff(): void
    {
        $this->validate([
            'full_name'          => 'required|string|max:150',
            'phone_number'       => 'nullable|string|max:20',
            'email'              => 'nullable|email|max:150',
            'national_id_number' => 'nullable|string|max:50',
            'date_of_birth'      => 'nullable|date',
            'gender'             => 'nullable|in:male,female,other',
            'address'            => 'nullable|string|max:255',
            'fuel_station_id'    => 'required|exists:fuel_stations,id',
            'role_id'            => 'nullable|exists:roles,role_id',
            'manager_id'         => 'nullable|exists:station_staff,id',
            'registration_date'  => 'nullable|date',
            'left_date'          => 'nullable|date',
            'status'             => 'required|in:active,inactive,suspended',
            'profile_photo'      => 'nullable|image|max:2048',
            'national_id_photo'  => 'nullable|image|max:2048',
        ]);

        $data = [
            'full_name'          => $this->full_name,
            'phone_number'       => $this->phone_number ?: null,
            'email'              => $this->email ?: null,
            'national_id_number' => $this->national_id_number ?: null,
            'date_of_birth'      => $this->date_of_birth ?: null,
            'gender'             => $this->gender ?: null,
            'address'            => $this->address ?: null,
            'fuel_station_id'    => $this->fuel_station_id,
            'role_id'            => $this->role_id ?: null,
            'manager_id'         => $this->manager_id ?: null,
            'registration_date'  => $this->registration_date ?: null,
            'left_date'          => $this->left_date ?: null,
            'status'             => $this->status,
            'notes'              => $this->notes ?: null,
            'created_by'         => auth()->id(),
        ];

        if ($this->profile_photo) {
            $data['profile_photo_url'] = $this->profile_photo->store('station-staff/profiles', 'public');
        }

        if ($this->national_id_photo) {
            $data['national_id_photo_url'] = $this->national_id_photo->store('station-staff/ids', 'public');
        }

        if ($this->editingId) {
            StationStaff::where('id', $this->editingId)->update($data);
            session()->flash('message', 'Staff member updated successfully.');
        } else {
            StationStaff::create($data);
            session()->flash('message', 'Staff member registered successfully.');
        }

        // Bust computed cache so the list refreshes
        unset($this->staff);
        unset($this->managers);

        $this->closeModal();
    }

    public function deleteStaff($id): void
    {
        StationStaff::where('id', $id)->delete();

        // Bust computed cache so the list refreshes
        unset($this->staff);

        session()->flash('message', 'Staff member removed.');
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6 rounded-xl">

    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white">{{ __('Station Staff') }}</h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">Register and manage fuel station staff members</p>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="openModal">{{ __('Register Staff') }}</flux:button>
    </div>

    <x-flash-message />

    <!-- Search & Filter -->
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
        <x-search-bar placeholder="Search by name, phone, national ID..." :count="$this->staff->count()" count-label="member" />
        <div class="w-full sm:w-56">
            <flux:select wire:model.live="stationFilter">
                <option value="">All Stations</option>
                @foreach($this->stations as $station)
                    <option value="{{ $station->id }}">{{ $station->name }}</option>
                @endforeach
            </flux:select>
        </div>
        <div class="text-sm text-neutral-500 dark:text-neutral-400 shrink-0">
            {{ $this->staff->count() }} {{ Str::plural('member', $this->staff->count()) }}
        </div>
    </div>

    <!-- Table -->
    <div class="overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-zinc-900">
        <table class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-700">
            <thead class="bg-neutral-50 dark:bg-zinc-800/50">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Staff Member</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Station</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Role</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Manager</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Registered</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Status</th>
                    <th class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                @forelse($this->staff as $s)
                    <tr class="transition-colors hover:bg-neutral-50 dark:hover:bg-zinc-800/30">

                        <!-- Staff -->
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="h-10 w-10 shrink-0 rounded-full overflow-hidden bg-orange-100 dark:bg-orange-900/30 flex items-center justify-center">
                                    @if($s->profile_photo_url)
                                        <img src="{{ Storage::url($s->profile_photo_url) }}" alt="{{ $s->full_name }}" class="h-full w-full object-cover">
                                    @else
                                        <span class="text-sm font-bold text-orange-700 dark:text-orange-400">{{ strtoupper(substr($s->full_name, 0, 1)) }}</span>
                                    @endif
                                </div>
                                <div>
                                    <p class="font-semibold text-neutral-900 dark:text-white">{{ $s->full_name }}</p>
                                    <p class="text-xs text-neutral-500 dark:text-neutral-400">{{ $s->phone_number ?? $s->email ?? '—' }}</p>
                                </div>
                            </div>
                        </td>

                        <!-- Station -->
                        <td class="whitespace-nowrap px-6 py-4">
                            <p class="text-sm font-medium text-neutral-900 dark:text-white">{{ $s->fuelStation?->name ?? '—' }}</p>
                            <p class="text-xs text-neutral-500 dark:text-neutral-400">{{ $s->fuelStation?->location ?? '' }}</p>
                        </td>

                        <!-- Role -->
                        <td class="whitespace-nowrap px-6 py-4">
                            @if($s->role)
                                <span class="inline-flex rounded-lg bg-blue-50 dark:bg-blue-900/30 px-2.5 py-1 text-xs font-medium text-blue-700 dark:text-blue-400">
                                    {{ $s->role->role_name }}
                                </span>
                            @else
                                <span class="text-xs text-neutral-400">—</span>
                            @endif
                        </td>

                        <!-- Manager -->
                        <td class="whitespace-nowrap px-6 py-4">
                            @if($s->manager_id && $s->manager_id === $s->id)
                                <span class="inline-flex items-center gap-1 text-xs font-medium text-blue-700 dark:text-blue-400">
                                    <flux:icon.star class="h-3 w-3" /> Self (Manager)
                                </span>
                            @else
                                <p class="text-sm text-neutral-900 dark:text-white">{{ $s->manager?->full_name ?? '—' }}</p>
                            @endif
                        </td>

                        <!-- Registered -->
                        <td class="whitespace-nowrap px-6 py-4">
                            <p class="text-sm text-neutral-900 dark:text-white">{{ $s->registration_date?->format('M d, Y') ?? '—' }}</p>
                        </td>

                        <!-- Status -->
                        <td class="whitespace-nowrap px-6 py-4">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold
                                {{ $s->status === 'active' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-neutral-100 text-neutral-600 dark:bg-neutral-700 dark:text-neutral-300' }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $s->status === 'active' ? 'bg-emerald-500' : 'bg-neutral-400' }}"></span>
                                {{ ucfirst($s->status) }}
                            </span>
                        </td>

                        <!-- Actions -->
                        <td class="whitespace-nowrap px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="editStaff({{ $s->id }})" />
                                <flux:button size="sm" variant="ghost" icon="trash"
                                    class="text-red-500 hover:text-red-600"
                                    @click.prevent="confirmAction('This staff member will be permanently removed.', () => $wire.deleteStaff({{ $s->id }}))" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-neutral-500 dark:text-neutral-400">
                            <flux:icon.users class="mx-auto mb-4 h-12 w-12 text-neutral-400" />
                            <p class="font-medium">No staff registered yet.</p>
                            <p class="text-sm mt-1">Click "Register Staff" to add a new member.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Modal -->
    <flux:modal wire:model="showModal" variant="flyout" class="max-w-2xl">
        <div class="p-4">
            <h2 class="mb-5 text-xl font-bold text-neutral-900 dark:text-white">
                {{ $editingId ? __('Edit Staff Member') : __('Register New Staff') }}
            </h2>

            <form wire:submit="saveStaff" class="space-y-6">

                <!-- Personal Info -->
                <x-form-section title="Personal Information">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input wire:model="full_name" label="Full Name" placeholder="e.g. John Doe" required />
                        <flux:input wire:model="phone_number" label="Phone Number" icon="phone" placeholder="e.g. 0712345678" />
                        <flux:input wire:model="email" label="Email" icon="envelope" type="email" />
                        <flux:input wire:model="national_id_number" label="National ID Number" icon="identification" />
                        <flux:input wire:model="date_of_birth" type="date" label="Date of Birth" />
                        <flux:select wire:model="gender" label="Gender">
                            <option value="">-- Select --</option>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                            <option value="other">Other</option>
                        </flux:select>
                        <flux:input wire:model="address" label="Address" icon="map-pin" placeholder="e.g. Kampala, Nakawa" class="sm:col-span-2" />
                    </div>
                </x-form-section>

                <!-- Photos -->
                <x-form-section title="Photos & Documents">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-2">
                            <flux:label>Profile Photo</flux:label>
                            @if($editingId && ($existing = \App\Models\StationStaff::find($editingId)?->profile_photo_url))
                                <img src="{{ Storage::url($existing) }}" class="h-16 w-16 rounded-full object-cover border border-neutral-200 dark:border-neutral-700 mb-1">
                            @endif
                            <flux:input type="file" wire:model="profile_photo" accept="image/*" />
                            @error('profile_photo') <p class="text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-2">
                            <flux:label>National ID Photo</flux:label>
                            @if($editingId && ($existingId = \App\Models\StationStaff::find($editingId)?->national_id_photo_url))
                                <img src="{{ Storage::url($existingId) }}" class="h-16 w-24 rounded-lg object-cover border border-neutral-200 dark:border-neutral-700 mb-1">
                            @endif
                            <flux:input type="file" wire:model="national_id_photo" accept="image/*" />
                            @error('national_id_photo') <p class="text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </x-form-section>

                <!-- Station Assignment -->
                <x-form-section title="Station Assignment">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:select wire:model.live="fuel_station_id" label="Fuel Station" required>
                            <option value="">-- Select Station --</option>
                            @foreach($this->stations as $station)
                                <option value="{{ $station->id }}">{{ $station->name }}</option>
                            @endforeach
                        </flux:select>

                        <flux:select wire:model="role_id" label="Role / Position">
                            <option value="">-- Select Role --</option>
                            @foreach($this->roles as $role)
                                <option value="{{ $role->role_id }}">{{ $role->role_name }}</option>
                            @endforeach
                        </flux:select>
                    </div>

                    <!-- Manager — shows all active staff at the selected station including self -->
                    <div>
                        <flux:select wire:model="manager_id" label="Reports To (Manager / Supervisor)">
                            <option value="">-- No Manager (Top Level) --</option>
                            @if($fuel_station_id)
                                @foreach($this->managers as $mgr)
                                    <option value="{{ $mgr->id }}">
                                        {{ $mgr->full_name }}
                                        @if($editingId && $mgr->id == $editingId) (Self — I am the manager) @endif
                                        {{ $mgr->role ? ' — ' . $mgr->role->role_name : '' }}
                                    </option>
                                @endforeach
                            @endif
                        </flux:select>
                        @if(!$fuel_station_id)
                            <p class="text-xs text-neutral-400 mt-1">Select a station first to see available managers.</p>
                        @elseif($this->managers->isEmpty())
                            <p class="text-xs text-amber-600 dark:text-amber-400 mt-1">
                                No other active staff at this station yet. You can leave this blank and assign a manager later, or save this person first then come back to update.
                            </p>
                        @else
                            <p class="text-xs text-neutral-400 mt-1">
                                If this person IS the manager, select their own name from the list.
                            </p>
                        @endif
                    </div>
                </x-form-section>

                <!-- Employment Dates & Status -->
                <x-form-section title="Employment Details">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input wire:model="registration_date" type="date" label="Registration Date" />
                        <flux:input wire:model="left_date" type="date" label="Left Date (if applicable)" />
                    </div>
                    <flux:select wire:model="status" label="Status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="suspended">Suspended</option>
                    </flux:select>
                    <flux:textarea wire:model="notes" label="Notes" rows="2" placeholder="Any additional notes..." />
                </x-form-section>

                <div class="flex justify-end gap-3 pt-4 border-t border-neutral-200 dark:border-neutral-700">
                    <flux:button type="button" variant="ghost" wire:click="closeModal">{{ __('Cancel') }}</flux:button>
                    <flux:button type="submit" variant="primary">
                        {{ $editingId ? __('Save Changes') : __('Register Staff') }}
                    </flux:button>
                </div>
            </form>
        </div>
    </flux:modal>
</div>
