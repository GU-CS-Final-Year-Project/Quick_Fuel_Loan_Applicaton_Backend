<?php

use App\Models\SystemUser;
use App\Models\Role;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new #[Layout('components.layouts.app')] #[Title('System Users')] class extends Component {
    use WithFileUploads;

    public bool $showModal = false;
    public $editingId = null;
    public string $search = '';

    // Personal
    public string $name = '';
    public string $email = '';
    public string $phone_number = '';
    public string $national_id_number = '';
    public string $date_of_birth = '';
    public string $gender = '';
    public string $address = '';

    // Photos
    public $profile_photo = null;
    public $national_id_photo = null;

    // System access
    public $role_id = '';
    public string $status = 'active';
    public string $registration_date = '';
    public string $notes = '';

    #[Computed]
    public function systemUsers()
    {
        $query = SystemUser::with(['role', 'authUser'])->orderBy('name');

        if ($this->search !== '') {
            $query->where(function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                  ->orWhere('email', 'like', '%' . $this->search . '%')
                  ->orWhere('phone_number', 'like', '%' . $this->search . '%');
            });
        }

        return $query->get();
    }

    #[Computed]
    public function roles()
    {
        return Role::orderBy('role_name')->get();
    }

    public function openModal(): void
    {
        $this->reset(['editingId', 'name', 'email', 'phone_number', 'national_id_number',
            'date_of_birth', 'gender', 'address', 'profile_photo', 'national_id_photo',
            'role_id', 'notes']);
        $this->status            = 'active';
        $this->registration_date = now()->format('Y-m-d');
        $this->showModal         = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->reset(['editingId', 'name', 'email', 'phone_number', 'national_id_number',
            'date_of_birth', 'gender', 'address', 'profile_photo', 'national_id_photo',
            'role_id', 'registration_date', 'notes']);
    }

    public function editSystemUser($id): void
    {
        $su = SystemUser::findOrFail($id);

        $this->editingId          = $id;
        $this->name               = $su->name;
        $this->email              = $su->email;
        $this->phone_number       = $su->phone_number ?? '';
        $this->national_id_number = $su->national_id_number ?? '';
        $this->date_of_birth      = $su->date_of_birth?->format('Y-m-d') ?? '';
        $this->gender             = $su->gender ?? '';
        $this->address            = $su->address ?? '';
        $this->role_id            = $su->role_id ?? '';
        $this->registration_date  = $su->registration_date?->format('Y-m-d') ?? '';
        $this->status             = $su->status;
        $this->notes              = $su->notes ?? '';
        $this->showModal          = true;
    }

    public function saveSystemUser(): void
    {
        $emailUnique = 'unique:system_users,email' . ($this->editingId ? ',' . $this->editingId : '');

        $this->validate([
            'name'               => 'required|string|max:150',
            'email'              => "required|email|max:150|{$emailUnique}",
            'phone_number'       => 'nullable|string|max:20',
            'national_id_number' => 'nullable|string|max:50',
            'date_of_birth'      => 'nullable|date',
            'gender'             => 'nullable|in:male,female,other',
            'address'            => 'nullable|string|max:255',
            'role_id'            => 'nullable|exists:roles,role_id',
            'registration_date'  => 'nullable|date',
            'status'             => 'required|in:active,inactive,suspended',
            'profile_photo'      => 'nullable|image|max:2048',
            'national_id_photo'  => 'nullable|image|max:2048',
            'notes'              => 'nullable|string|max:1000',
        ]);

        $data = [
            'name'               => $this->name,
            'email'              => $this->email,
            'phone_number'       => $this->phone_number ?: null,
            'national_id_number' => $this->national_id_number ?: null,
            'date_of_birth'      => $this->date_of_birth ?: null,
            'gender'             => $this->gender ?: null,
            'address'            => $this->address ?: null,
            'role_id'            => $this->role_id ?: null,
            'registration_date'  => $this->registration_date ?: null,
            'status'             => $this->status,
            'notes'              => $this->notes ?: null,
        ];

        if ($this->profile_photo) {
            $data['profile_photo_url'] = $this->profile_photo->store('system-users/profiles', 'public');
        }

        if ($this->national_id_photo) {
            $data['national_id_photo_url'] = $this->national_id_photo->store('system-users/ids', 'public');
        }

        if ($this->editingId) {
            $su = SystemUser::findOrFail($this->editingId);
            $su->update($data);
            // Keep auth user name/email/status in sync
            $su->authUser?->update([
                'name'   => $this->name,
                'email'  => $this->email,
                'status' => $this->status,
            ]);
            session()->flash('message', 'System user updated successfully.');
        } else {
            SystemUser::create($data);
            session()->flash('message', 'System user registered. Go to User Access to grant login credentials.');
        }

        $this->closeModal();
    }

    public function deleteSystemUser($id): void
    {
        $su = SystemUser::find($id);
        if ($su) {
            $su->authUser?->delete();
            $su->delete();
        }
        session()->flash('message', 'System user deleted.');
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6 rounded-xl">

    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white">{{ __('System Users') }}</h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">Admin and back-office staff with system access</p>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="openModal">{{ __('Add System User') }}</flux:button>
    </div>

    <x-flash-message />

    <!-- Search -->
    <x-search-bar placeholder="Search by name, email or phone..." :count="$this->systemUsers->count()" count-label="user" />

    <!-- Table -->
    <div class="overflow-x-auto rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-zinc-900">
        <table class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-700">
            <thead class="bg-neutral-50 dark:bg-zinc-800/50">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">User</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Contact</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Role</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Registered</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Status</th>
                    <th class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                @forelse($this->systemUsers as $su)
                    <tr class="transition-colors hover:bg-neutral-50 dark:hover:bg-zinc-800/30">

                        <!-- User -->
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="h-10 w-10 shrink-0 rounded-full overflow-hidden bg-gradient-to-br from-orange-500 to-amber-500 flex items-center justify-center">
                                    @if($su->profile_photo_url)
                                        <img src="{{ Storage::url($su->profile_photo_url) }}" alt="{{ $su->name }}" class="h-full w-full object-cover">
                                    @else
                                        <span class="text-sm font-bold text-white">{{ $su->initials() }}</span>
                                    @endif
                                </div>
                                <div>
                                    <p class="font-semibold text-neutral-900 dark:text-white">{{ $su->name }}</p>
                                    <p class="text-xs text-neutral-500 dark:text-neutral-400">
                                        ID: {{ $su->national_id_number ?? 'Not set' }}
                                    </p>
                                </div>
                            </div>
                        </td>

                        <!-- Contact -->
                        <td class="whitespace-nowrap px-6 py-4">
                            <p class="text-sm text-neutral-900 dark:text-white">{{ $su->email }}</p>
                            <p class="text-xs text-neutral-500 dark:text-neutral-400">{{ $su->phone_number ?? 'No phone' }}</p>
                        </td>

                        <!-- Role -->
                        <td class="whitespace-nowrap px-6 py-4">
                            @if($su->role)
                                <span class="inline-flex items-center gap-1.5 rounded-lg bg-orange-50 dark:bg-orange-900/30 px-3 py-1.5 text-xs font-semibold text-orange-700 dark:text-orange-300">
                                    <flux:icon.shield-check class="h-3.5 w-3.5" />
                                    {{ $su->role->role_name }}
                                </span>
                            @else
                                <span class="text-xs text-neutral-400">No role</span>
                            @endif
                        </td>

                        <!-- Registered -->
                        <td class="whitespace-nowrap px-6 py-4">
                            <p class="text-sm text-neutral-900 dark:text-white">
                                {{ $su->registration_date?->format('M d, Y') ?? '—' }}
                            </p>
                            @if($su->authUser)
                                <p class="text-xs text-emerald-600 dark:text-emerald-400">Has login access</p>
                            @endif
                        </td>

                        <!-- Status -->
                        <td class="whitespace-nowrap px-6 py-4">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold
                                {{ $su->status === 'active' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-neutral-100 text-neutral-600 dark:bg-neutral-700 dark:text-neutral-300' }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $su->status === 'active' ? 'bg-emerald-500' : 'bg-neutral-400' }}"></span>
                                {{ ucfirst($su->status) }}
                            </span>
                        </td>

                        <!-- Actions -->
                        <td class="whitespace-nowrap px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <flux:button size="sm" variant="ghost" icon="pencil-square"
                                    wire:click="editSystemUser({{ $su->id }})" />
                                <flux:button size="sm" variant="ghost" icon="trash"
                                    class="text-red-500 hover:text-red-600"
                                    @click.prevent="confirmAction('This system user and their login access will be permanently deleted.', () => $wire.deleteSystemUser({{ $su->id }}))" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-neutral-500 dark:text-neutral-400">
                            <flux:icon.user-group class="mx-auto mb-4 h-12 w-12 text-neutral-400" />
                            <p class="font-medium">No system users yet.</p>
                            <p class="text-sm mt-1">Click "Add System User" to create one.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Modal -->
    <flux:modal wire:model="showModal" variant="flyout" class="max-w-2xl">
        <div class="p-4">
            <div class="mb-5 flex items-center gap-4 border-b border-neutral-200 pb-5 dark:border-neutral-700">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-gradient-to-br from-orange-500 to-amber-500 shadow-lg">
                    <flux:icon.user-plus class="h-6 w-6 text-white" />
                </div>
                <div>
                    <h2 class="text-xl font-bold text-neutral-900 dark:text-white">
                        {{ $editingId ? __('Edit System User') : __('Register System User') }}
                    </h2>
                    <p class="text-sm text-neutral-500 dark:text-neutral-400">
                        {{ $editingId ? 'Update user details and access' : 'Create a new admin or back-office account' }}
                    </p>
                </div>
            </div>

            <form wire:submit="saveSystemUser" class="space-y-6">

                <!-- Personal Info -->
                <x-form-section title="Personal Information">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input wire:model="name" label="Full Name" placeholder="e.g. John Doe" icon="user" required />
                        <flux:input wire:model="phone_number" label="Phone Number" icon="phone" placeholder="e.g. 0712345678" />
                        <flux:input wire:model="email" type="email" label="Email Address" icon="envelope" placeholder="john@example.com" required />
                        <flux:input wire:model="national_id_number" label="National ID" icon="identification" />
                        <flux:input wire:model="date_of_birth" type="date" label="Date of Birth" />
                        <flux:select wire:model="gender" label="Gender">
                            <option value="">-- Select --</option>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                            <option value="other">Other</option>
                        </flux:select>
                        <flux:input wire:model="address" label="Address" icon="map-pin" placeholder="e.g. Kampala, Uganda" class="sm:col-span-2" />
                    </div>
                </x-form-section>

                <!-- Photos -->
                <x-form-section title="Photos & Documents">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-2">
                            <flux:label>Profile Photo</flux:label>
                            @if($editingId && ($existing = \App\Models\SystemUser::find($editingId)?->profile_photo_url))
                                <img src="{{ Storage::url($existing) }}" class="h-16 w-16 rounded-full object-cover border border-neutral-200 dark:border-neutral-700 mb-1">
                            @endif
                            <flux:input type="file" wire:model="profile_photo" accept="image/*" />
                            @error('profile_photo') <p class="text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-2">
                            <flux:label>National ID Photo</flux:label>
                            @if($editingId && ($existingId = \App\Models\SystemUser::find($editingId)?->national_id_photo_url))
                                <img src="{{ Storage::url($existingId) }}" class="h-16 w-24 rounded-lg object-cover border border-neutral-200 dark:border-neutral-700 mb-1">
                            @endif
                            <flux:input type="file" wire:model="national_id_photo" accept="image/*" />
                            @error('national_id_photo') <p class="text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </x-form-section>

                <!-- Role & Access -->
                <x-form-section title="Role & System Access">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:select wire:model="role_id" label="Role">
                            <option value="">-- Select Role --</option>
                            @foreach($this->roles as $role)
                                <option value="{{ $role->role_id }}">{{ $role->role_name }}</option>
                            @endforeach
                        </flux:select>
                        <flux:select wire:model="status" label="Account Status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="suspended">Suspended</option>
                        </flux:select>
                    </div>
                    <flux:input wire:model="registration_date" type="date" label="Registration Date" />
                </x-form-section>

                <!-- Notes -->
                <flux:textarea wire:model="notes" label="Notes" rows="2" placeholder="Any additional notes..." />

                <div class="rounded-lg border border-blue-200 dark:border-blue-800 bg-blue-50 dark:bg-blue-900/20 px-4 py-3 text-sm text-blue-700 dark:text-blue-400">
                    <flux:icon.information-circle class="inline h-4 w-4 mr-1" />
                    To grant login access and set a password, go to <strong>User Access</strong> and link this profile.
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-neutral-200 dark:border-neutral-700">
                    <flux:button type="button" variant="ghost" wire:click="closeModal">{{ __('Cancel') }}</flux:button>
                    <flux:button type="submit" variant="primary" icon="{{ $editingId ? 'check' : 'plus' }}">
                        {{ $editingId ? __('Save Changes') : __('Create User') }}
                    </flux:button>
                </div>
            </form>
        </div>
    </flux:modal>
</div>
