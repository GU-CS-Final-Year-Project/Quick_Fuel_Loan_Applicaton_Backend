<?php

use App\Models\Rider;
use App\Models\User;
use App\Models\Bike;
use App\Models\Stage;
use App\Models\BikeAssignment;
use App\Models\Guarantor;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new #[Layout('components.layouts.app')] #[Title('Riders')] class extends Component {
    use WithFileUploads;

    public bool $showModal = false;
    public $editingRider = null;
    public string $search = '';
    public string $first_name = '';
    public string $last_name = '';
    public string $email = '';
    public string $phone_number = '';
    public string $national_id_number = '';
    public string $date_of_birth = '';
    public string $gender = '';
    public $stage_id = '';
    public string $residence = '';
    public $bike_id = null;
    public string $license_number = '';
    public string $license_expiry = '';
    public $credit_limit = 0;
    public bool $is_active = true;
    public string $emergency_contact_name = '';
    public string $emergency_contact_phone = '';
    public $profile_image = null;
    public $id_photo = null;
    public string $notes = '';

    // Guarantor — pick from existing guarantors table
    public $guarantor_id = '';

    #[Computed]
    public function availableGuarantors()
    {
        return Guarantor::orderBy('name')->get();
    }

    #[Computed]
    public function stages()
    {
        return Stage::orderBy('stage_name')->get();
    }

    #[Computed]
    public function bikes()
    {
        // Show bikes that are not currently assigned (active assignment),
        // plus the bike currently assigned to this rider (when editing)
        $currentBikeId = null;
        if ($this->editingRider) {
            $rider = Rider::find($this->editingRider);
            $currentBikeId = $rider?->bike?->bike_id;
        }

        return Bike::where('status', 'active')
            ->where(function ($q) use ($currentBikeId) {
                // Include bikes with no active assignment
                $q->whereDoesntHave('assignments', fn ($a) => $a->where('status', 'active'));
                // Also include the currently assigned bike
                if ($currentBikeId) {
                    $q->orWhere('bike_id', $currentBikeId);
                }
            })
            ->orderBy('bike_number')
            ->get();
    }

    #[Computed]
    public function riders()
    {
        $query = Rider::with(['user', 'stage', 'bike'])->orderBy('created_at', 'desc');

        if ($this->search !== '') {
            $query->where(function ($q) {
                $q->where('full_name', 'like', '%' . $this->search . '%')
                  ->orWhere('phone_number', 'like', '%' . $this->search . '%')
                  ->orWhere('email', 'like', '%' . $this->search . '%')
                  ->orWhereHas('bike', function ($bike) {
                      $bike->where('bike_number', 'like', '%' . $this->search . '%');
                  })->orWhereHas('stage', function ($stage) {
                      $stage->where('stage_name', 'like', '%' . $this->search . '%');
                  });
            });
        }

        return $query->get();
    }

    public function openModal(): void
    {
        $this->resetForm();
        $this->credit_limit = SettingsService::defaultCreditLimit();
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
            'editingRider',
            'first_name',
            'last_name',
            'email',
            'phone_number',
            'national_id_number',
            'date_of_birth',
            'gender',
            'stage_id',
            'residence',
            'bike_id',
            'license_number',
            'license_expiry',
            'credit_limit',
            'is_active',
            'emergency_contact_name',
            'emergency_contact_phone',
            'profile_image',
            'id_photo',
            'notes',
            'guarantor_id',
        ]);
    }

    public function editRider($riderId): void
    {
        $rider = Rider::with(['user', 'bike', 'stage', 'guarantors'])->find($riderId);

        if (! $rider || ! $rider->user) {
            return;
        }

        $this->editingRider = $riderId;

        $nameParts = explode(' ', $rider->full_name ?? '');
        $this->first_name         = $nameParts[0] ?? '';
        $this->last_name          = isset($nameParts[1]) ? implode(' ', array_slice($nameParts, 1)) : '';
        $this->email              = $rider->email ?? $rider->user->email ?? '';
        $this->phone_number       = $rider->phone_number ?? '';
        $this->national_id_number = $rider->national_id_number ?? '';
        $this->date_of_birth = $rider->date_of_birth ? $rider->date_of_birth->format('Y-m-d') : '';
        $this->gender = $rider->gender ?? '';
        $this->stage_id = $rider->stage_id ?? '';
        $this->residence = $rider->residence ?? '';
        $this->bike_id = $rider->bike?->bike_id;
        $this->license_number = $rider->license_number ?? '';
        $this->license_expiry = $rider->license_expiry ? $rider->license_expiry->format('Y-m-d') : '';
        $this->credit_limit = $rider->credit_limit;
        $this->is_active = $rider->user->status === 'active';
        $this->emergency_contact_name = $rider->emergency_contact_name ?? '';
        $this->emergency_contact_phone = $rider->emergency_contact_phone ?? '';
        $this->notes = $rider->notes ?? '';

        // Load first guarantor if exists
        $guarantor = $rider->guarantors->first();
        if ($guarantor) {
            $this->guarantor_id = $guarantor->id;
        }

        $this->showModal = true;
    }

    public function saveRider(): void
    {
        $editingUserId = $this->editingRider ? Rider::find($this->editingRider)?->user_id : null;

        $this->validate([
            'first_name'             => 'required|string|max:100',
            'last_name'              => 'required|string|max:100',
            'email'                  => 'nullable|email|max:150|unique:riders,email' . ($this->editingRider ? ',' . $this->editingRider . ',rider_id' : ''),
            'phone_number'           => 'required|string|max:20|unique:riders,phone_number' . ($this->editingRider ? ',' . $this->editingRider . ',rider_id' : ''),
            'national_id_number'     => 'nullable|string|max:50',
            'date_of_birth'          => 'nullable|date',
            'gender'                 => 'nullable|in:male,female,other',
            'stage_id'               => 'nullable|exists:stages,stage_id',
            'residence'              => 'nullable|string|max:255',
            'license_number'         => 'nullable|string|max:50',
            'license_expiry'         => 'nullable|date',
            'emergency_contact_name' => 'nullable|string|max:100',
            'emergency_contact_phone'=> 'nullable|string|max:20',
            'profile_image'          => 'nullable|image|max:2048',
            'id_photo'               => 'nullable|image|max:2048',
            'bike_id'                => 'nullable|exists:bikes,bike_id',
            'credit_limit'           => 'nullable|numeric|min:0',
            'guarantor_id'           => 'nullable|exists:guarantors,id',
        ]);

        // Auth record — only status (name/email live in riders table, not users)
        $userData = [
            'status' => $this->is_active ? 'active' : 'inactive',
        ];

        // Rider profile — all personal details
        $riderData = [
            'full_name'              => trim($this->first_name . ' ' . $this->last_name),
            'email'                  => $this->email,
            'phone_number'           => $this->phone_number,
            'national_id_number'     => $this->national_id_number ?: null,
            'date_of_birth'          => $this->date_of_birth ?: null,
            'gender'                 => $this->gender ?: null,
            'license_number'         => $this->license_number ?: null,
            'license_expiry'         => $this->license_expiry ?: null,
            'credit_limit'           => $this->credit_limit ?: 0,
            'emergency_contact_name' => $this->emergency_contact_name ?: null,
            'emergency_contact_phone'=> $this->emergency_contact_phone ?: null,
            'stage_id'               => $this->stage_id ?: null,
            'residence'              => $this->residence ?: null,
            'notes'                  => $this->notes ?: null,
        ];

        if ($this->profile_image) {
            $riderData['profile_photo_url'] = $this->profile_image->store('riders/profiles', 'public');
        }

        if ($this->id_photo) {
            $riderData['national_id_photo_url'] = $this->id_photo->store('riders/ids', 'public');
        }

        if ($this->editingRider) {
            $rider = Rider::with('bike')->find($this->editingRider);
            if (!$rider) return;

            // Update auth user (name/email/status only)
            $rider->user()->update($userData);
            // Update rider profile (all personal data)
            $rider->update($riderData);

            // Handle bike assignment
            $currentBikeId = $rider->bike?->bike_id;
            if ($this->bike_id != $currentBikeId) {
                if ($currentBikeId) {
                    BikeAssignment::where('rider_id', $rider->rider_id)
                        ->where('status', 'active')
                        ->update(['status' => 'returned', 'returned_at' => now()]);
                }
                if ($this->bike_id) {
                    BikeAssignment::create([
                        'bike_id'     => $this->bike_id,
                        'rider_id'    => $rider->rider_id,
                        'status'      => 'active',
                        'assigned_at' => now(),
                    ]);
                }
            }

            session()->flash('message', 'Rider updated successfully.');
        } else {
            // Create auth user (credentials only)
            $user = User::create([
                'password' => Hash::make(Str::random(12)),
                'status'   => $this->is_active ? 'active' : 'inactive',
            ]);

            // Create rider profile
            $riderData['user_id']         = $user->user_id;
            $riderData['current_balance'] = 0;
            $riderData['rating']          = 5.0;
            $riderData['total_trips']     = 0;
            $rider = Rider::create($riderData);

            // Link user back to rider
            $user->update(['rider_id' => $rider->rider_id]);

            // Assign bike if selected
            if ($this->bike_id) {
                BikeAssignment::create([
                    'bike_id'     => $this->bike_id,
                    'rider_id'    => $rider->rider_id,
                    'status'      => 'active',
                    'assigned_at' => now(),
                ]);
            }

            session()->flash('message', 'Rider created successfully.');
        }

        // Link guarantor to rider if selected
        if ($this->guarantor_id) {
            $guarantor = Guarantor::find($this->guarantor_id);
            if ($guarantor) {
                $guarantor->update(['rider_id' => $rider->rider_id]);
            }
        } else {
            // Unlink any existing guarantor
            Guarantor::where('rider_id', $rider->rider_id)->update(['rider_id' => null]);
        }

        $this->closeModal();
    }

    public function deleteRider($riderId): void
    {
        $rider = Rider::find($riderId);

        if ($rider) {
            $user = $rider->user;
            $rider->delete();

            if ($user) {
                $user->delete();
            }
        }

        session()->flash('message', 'Rider deleted successfully.');
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6 rounded-xl">
    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white">{{ __('Riders') }}</h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">Manage your fleet of riders</p>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="openModal">{{ __('Add Rider') }}</flux:button>
    </div>

    <x-flash-message />

    <!-- Search -->
    <x-search-bar placeholder="Search riders by name, phone..." :count="$this->riders->count()" count-label="rider" />

    <!-- Riders Table -->
    <div
        class="overflow-x-auto rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-zinc-900">
        <table class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-700">
            <thead class="bg-neutral-50 dark:bg-zinc-800/50">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">#</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Name</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Contact</th>
                    <th
                        class="hidden sm:table-cell px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Location/Stage</th>
                    <th
                        class="hidden sm:table-cell px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                        Vehicle</th>
                    <th
                        class="hidden sm:table-cell px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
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
                @forelse($this->riders as $rider)
                    <tr class="transition-colors hover:bg-neutral-50 dark:hover:bg-zinc-800/30">
                        {{-- # Avatar --}}
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-neutral-100 dark:bg-neutral-800 overflow-hidden">
                                @if ($rider->profile_photo_url)
                                    <img src="{{ Storage::url($rider->profile_photo_url) }}"
                                        alt="{{ $rider->full_name }}" class="h-full w-full object-cover">
                                @else
                                    <span class="text-sm font-bold text-neutral-500 dark:text-neutral-400">
                                        {{ strtoupper(substr($rider->full_name ?? 'R', 0, 1)) }}
                                    </span>
                                @endif
                            </div>
                        </td>
                        {{-- Name --}}
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="font-semibold text-neutral-900 dark:text-white">{{ $rider->full_name ?? 'Unknown Rider' }}</div>
                            <div class="text-xs text-neutral-400">{{ $rider->national_id_number ?? '' }}</div>
                        </td>
                        {{-- Contact --}}
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="text-sm text-neutral-900 dark:text-white">{{ $rider->phone_number ?? 'No Phone' }}</div>
                            <div class="text-xs text-neutral-400">{{ $rider->email ?? '' }}</div>
                        </td>
                        <td class="hidden sm:table-cell whitespace-nowrap px-6 py-4">
                            <div class="text-sm text-neutral-900 dark:text-white">
                                {{ $rider->stage?->stage_name ?? 'No Stage' }}</div>
                            <div class="text-xs text-neutral-500 dark:text-neutral-400">
                                {{ $rider->stage?->location ?? 'Unknown' }}</div>
                        </td>
                        <td class="hidden sm:table-cell whitespace-nowrap px-6 py-4">
                            <div class="text-sm font-medium text-neutral-900 dark:text-white">
                                {{ $rider->bike?->bike_number ?? 'No Bike' }}</div>
                            <div class="text-xs text-neutral-500 dark:text-neutral-400">
                                {{ $rider->bike?->make }} {{ $rider->bike?->model ?? '' }}</div>
                        </td>
                        <td class="hidden sm:table-cell whitespace-nowrap px-6 py-4">
                            <div class="text-sm">
                                <span class="text-neutral-500 dark:text-neutral-400">Bal: </span>
                                <span
                                    class="{{ $rider->current_balance > 0 ? 'text-red-600 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400' }} font-medium">
                                    {{ number_format($rider->current_balance, 0) }}
                                </span>
                            </div>
                            <div class="text-xs text-neutral-500 dark:text-neutral-400">Limit:
                                {{ number_format($rider->credit_limit, 0) }}</div>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $rider->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-neutral-100 text-neutral-600 dark:bg-neutral-700 dark:text-neutral-300' }}">
                                <span
                                    class="h-1.5 w-1.5 rounded-full {{ $rider->is_active ? 'bg-emerald-500' : 'bg-neutral-400' }}"></span>
                                {{ $rider->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <flux:button size="sm" variant="ghost" icon="pencil-square"
                                    wire:click="editRider({{ $rider->rider_id }})" />
                                <flux:button size="sm" variant="ghost" icon="trash"
                                    class="text-red-500 hover:text-red-600"
                                    @click.prevent="confirmAction('This rider and their account will be permanently deleted.', () => $wire.deleteRider({{ $rider->rider_id }}))" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center text-neutral-500 dark:text-neutral-400">
                            <flux:icon.users class="mx-auto mb-4 h-12 w-12 text-neutral-400" />
                            <p>No riders found. Click "Add Rider" to create one.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Add/Edit Rider Modal -->
    <flux:modal wire:model="showModal" variant="flyout" class="max-w-3xl">
        <div class="p-4">
            <h2 class="mb-4 text-xl font-bold text-neutral-900 dark:text-white">
                {{ $editingRider ? __('Edit Rider') : __('Add New Rider') }}
            </h2>

            <form wire:submit="saveRider" class="grid gap-6">

                <!-- Personal Info -->
                <x-form-section title="Personal Information">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input wire:model="first_name" label="First Name" required />
                        <flux:input wire:model="last_name" label="Last Name" required />

                        <flux:input wire:model="phone_number" label="Phone" icon="phone" required />
                        <flux:input wire:model="email" label="Email" icon="envelope" type="email" />

                        <flux:input wire:model="national_id_number" label="National ID" icon="identification" />
                        <div class="grid grid-cols-2 gap-2">
                            <flux:input wire:model="date_of_birth" type="date" label="Date of Birth" />
                            <flux:select wire:model="gender" label="Gender">
                                <option value="">Select</option>
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                                <option value="other">Other</option>
                            </flux:select>
                        </div>
                    </div>
                </x-form-section>

                <!-- Documents & Uploads -->
                <x-form-section title="Documents & Licenses">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input wire:model="license_number" label="License Number" icon="identification" />
                        <flux:input wire:model="license_expiry" type="date" label="License Expiry" />
                        <div class="space-y-1">
                            <flux:label>Profile Image</flux:label>
                            <flux:input type="file" wire:model="profile_image" accept="image/*" />
                        </div>
                        <div class="space-y-1">
                            <flux:label>ID Photo</flux:label>
                            <flux:input type="file" wire:model="id_photo" accept="image/*" />
                        </div>
                    </div>
                </x-form-section>

                <!-- Assignment & Work -->
                <x-form-section title="Assignment">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:select wire:model="stage_id" label="Stage">
                            <option value="">Select Stage</option>
                            @foreach($this->stages as $stage)
                                <option value="{{ $stage->stage_id }}">{{ $stage->stage_name }}</option>
                            @endforeach
                        </flux:select>
                        <flux:input wire:model="residence" label="Residence" placeholder="e.g. Downtown"
                            icon="map-pin" />
                    </div>
                </x-form-section>

                <!-- Emergency Contact -->
                <x-form-section title="Emergency Contact">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input wire:model="emergency_contact_name" label="Contact Name" />
                        <flux:input wire:model="emergency_contact_phone" label="Contact Phone" icon="phone" />
                    </div>
                </x-form-section>

                <!-- Vehicle Info -->
                <x-form-section title="Bike Assignment">
                    <div class="grid gap-4 sm:grid-cols-1">
                        <flux:select wire:model="bike_id" label="Assign Bike">
                            <option value="">No Bike Assigned</option>
                            @foreach($this->bikes as $bike)
                                <option value="{{ $bike->bike_id }}">
                                    {{ $bike->bike_number }} — {{ $bike->make }} {{ $bike->model }} {{ $bike->year ? '(' . $bike->year . ')' : '' }} — {{ $bike->color ?? 'Unknown' }}
                                    @if($bike->type) [{{ $bike->type }}] @endif
                                </option>
                            @endforeach
                        </flux:select>
                        @if($this->bikes->isEmpty())
                            <p class="text-xs text-amber-600 dark:text-amber-400">
                                No available bikes. All active bikes are currently assigned.
                            </p>
                        @endif
                    </div>
                </x-form-section>

                <!-- Guarantor -->
                <x-form-section title="Guarantor">
                    <flux:select wire:model.live="guarantor_id" label="Select Guarantor" searchable>
                        <option value="">-- No Guarantor --</option>
                        @foreach($this->availableGuarantors as $g)
                            <option value="{{ $g->id }}">
                                {{ $g->name }} — {{ $g->phone_number ?? 'No Phone' }} — {{ $g->relationship ?? 'Unknown Relationship' }}
                            </option>
                        @endforeach
                    </flux:select>

                    @if($guarantor_id)
                        @php $selected = $this->availableGuarantors->firstWhere('id', $guarantor_id); @endphp
                        @if($selected)
                            <div class="rounded-lg border border-neutral-200 dark:border-neutral-700 bg-neutral-50 dark:bg-zinc-800 p-3 space-y-2">
                                <div class="flex items-center gap-2">
                                    <div class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 text-xs font-bold">
                                        {{ strtoupper(substr($selected->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-neutral-900 dark:text-white">{{ $selected->name }}</p>
                                        <p class="text-xs text-neutral-500 dark:text-neutral-400">{{ $selected->relationship ?? 'No relationship specified' }}</p>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-2 text-xs">
                                    <div>
                                        <span class="text-neutral-500 dark:text-neutral-400">Phone:</span>
                                        <span class="text-neutral-900 dark:text-white">{{ $selected->phone_number ?? 'N/A' }}</span>
                                    </div>
                                    <div>
                                        <span class="text-neutral-500 dark:text-neutral-400">ID:</span>
                                        <span class="text-neutral-900 dark:text-white">{{ $selected->national_id_number ?? 'N/A' }}</span>
                                    </div>
                                    @if($selected->address)
                                    <div class="col-span-2">
                                        <span class="text-neutral-500 dark:text-neutral-400">Address:</span>
                                        <span class="text-neutral-900 dark:text-white">{{ $selected->address }}</span>
                                    </div>
                                    @endif
                                </div>
                            </div>
                        @endif
                    @endif

                    @if($this->availableGuarantors->isEmpty())
                        <p class="text-xs text-amber-600 dark:text-amber-400">
                            No guarantors available. Create guarantors in the Guarantors page first.
                        </p>
                    @endif
                </x-form-section>

                <!-- Notes -->
                <x-form-section title="Additional Notes">
                    <flux:textarea wire:model="notes" label="Notes" rows="3"
                        placeholder="Any additional information about this rider..." />
                </x-form-section>

                <!-- Financial & Status -->
                <x-form-section title="Account & Status">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input wire:model="credit_limit" type="number" step="0.01"
                            :label="'Credit Limit (' . \App\Services\SettingsService::currency() . ')'" icon="currency-dollar" />

                        <div>
                            <flux:label>Status</flux:label>
                            <div class="mt-2">
                                <flux:switch wire:model="is_active" label="Active Rider" />
                            </div>
                        </div>
                    </div>
                </x-form-section>

                <!-- Form Actions -->
                <div class="flex justify-end gap-3 pt-4 border-t border-neutral-200 dark:border-neutral-700">
                    <flux:button type="button" variant="ghost" wire:click="closeModal">{{ __('Cancel') }}
                    </flux:button>
                    <flux:button type="submit" variant="primary">
                        {{ $editingRider ? __('Save Changes') : __('Create Rider') }}</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>
</div>
