<?php

use App\Models\User;
use App\Models\SystemUser;
use App\Models\Rider;
use App\Models\StationStaff;
use App\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('components.layouts.app')] #[Title('User Access')] class extends Component {

    public bool $showModal = false;
    public $editingUser = null;
    public string $search = '';

    // Mapping fields
    public string $profile_type = ''; // system_user | rider | station_staff
    public $profile_id = '';          // ID from the selected table

    // Auth fields
    public string $password = '';
    public string $password_confirmation = '';
    public string $status = 'active';

    #[Computed]
    public function users()
    {
        $query = User::with(['systemUser', 'rider', 'stationStaff', 'roles'])
            ->orderBy('created_at', 'desc');

        if ($this->search !== '') {
            // Search across profile tables since name/email no longer on users
            $query->where(function ($q) {
                $q->whereHas('systemUser', fn ($s) =>
                    $s->where('name', 'like', '%' . $this->search . '%')
                      ->orWhere('email', 'like', '%' . $this->search . '%')
                )->orWhereHas('rider', fn ($r) =>
                    $r->where('full_name', 'like', '%' . $this->search . '%')
                      ->orWhere('email', 'like', '%' . $this->search . '%')
                )->orWhereHas('stationStaff', fn ($s) =>
                    $s->where('full_name', 'like', '%' . $this->search . '%')
                      ->orWhere('email', 'like', '%' . $this->search . '%')
                );
            });
        }

        return $query->get();
    }

    // System users — show all, mark already-linked ones
    public function getAvailableSystemUsers()
    {
        return SystemUser::with('role')
            ->orderBy('name')
            ->get()
            ->map(function ($su) {
                $linkedToOther = User::whereNotNull('system_user_id')
                    ->where('system_user_id', $su->id)
                    ->when($this->editingUser, fn ($q) => $q->where('user_id', '!=', $this->editingUser))
                    ->exists();
                $su->already_linked = $linkedToOther;
                return $su;
            });
    }

    // Riders — show all, mark already-linked ones
    public function getAvailableRiders()
    {
        return Rider::with('user')
            ->orderBy('rider_id')
            ->get()
            ->map(function ($rider) {
                $linkedToOther = User::whereNotNull('rider_id')
                    ->where('rider_id', $rider->rider_id)
                    ->when($this->editingUser, fn ($q) => $q->where('user_id', '!=', $this->editingUser))
                    ->exists();
                $rider->already_linked = $linkedToOther;
                return $rider;
            });
    }

    // Station staff — show all, mark already-linked ones
    public function getAvailableStationStaff()
    {
        return StationStaff::with(['fuelStation', 'role'])
            ->where('status', 'active')
            ->orderBy('full_name')
            ->get()
            ->map(function ($staff) {
                $linkedToOther = User::whereNotNull('station_staff_id')
                    ->where('station_staff_id', $staff->id)
                    ->when($this->editingUser, fn ($q) => $q->where('user_id', '!=', $this->editingUser))
                    ->exists();
                $staff->already_linked = $linkedToOther;
                return $staff;
            });
    }

    // Preview of the selected profile
    public function getSelectedProfile()
    {
        if (!$this->profile_type || !$this->profile_id) return null;

        return match($this->profile_type) {
            'system_user'   => SystemUser::with('role')->find($this->profile_id),
            'rider'         => Rider::with('user')->find($this->profile_id),
            'station_staff' => StationStaff::with(['fuelStation', 'role'])->find($this->profile_id),
            default         => null,
        };
    }

    public function openModal(): void
    {
        $this->reset(['editingUser', 'profile_type', 'profile_id', 'password', 'password_confirmation']);
        $this->status    = 'active';
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->reset(['editingUser', 'profile_type', 'profile_id', 'password', 'password_confirmation']);
    }

    public function editUser($userId): void
    {
        $user = User::find($userId);
        if (!$user) return;

        $this->editingUser = $userId;
        $this->status      = $user->status ?? 'active';

        if ($user->system_user_id) {
            $this->profile_type = 'system_user';
            $this->profile_id   = $user->system_user_id;
        } elseif ($user->rider_id) {
            $this->profile_type = 'rider';
            $this->profile_id   = $user->rider_id;
        } elseif ($user->station_staff_id) {
            $this->profile_type = 'station_staff';
            $this->profile_id   = $user->station_staff_id;
        }

        $this->showModal = true;
    }

    public function saveUser(): void
    {
        $rules = [
            'profile_type' => 'required|in:system_user,rider,station_staff',
            'profile_id'   => 'required',
            'status'       => 'required|in:active,inactive,suspended',
        ];

        if (!$this->editingUser) {
            $rules['password'] = ['required', 'confirmed', Password::defaults()];
        } elseif ($this->password !== '') {
            $rules['password'] = ['confirmed', Password::defaults()];
        }

        $this->validate($rules);

        // Resolve profile details for the auth record
        $profile = $this->getSelectedProfile();
        if (!$profile) {
            $this->addError('profile_id', 'Selected profile not found.');
            return;
        }

        $name  = match($this->profile_type) {
            'system_user'   => $profile->name,
            'rider'         => $profile->full_name ?? '',
            'station_staff' => $profile->full_name,
        };
        $email = match($this->profile_type) {
            'system_user'   => $profile->email,
            'rider'         => $profile->email ?? '',
            'station_staff' => $profile->email ?? '',
        };
        $phone = match($this->profile_type) {
            'system_user'   => $profile->phone_number,
            'rider'         => $profile->phone_number ?? '',
            'station_staff' => $profile->phone_number,
        };

        // Auto-resolve role from the profile
        $roleId = match($this->profile_type) {
            'system_user'   => $profile->role_id,
            'rider'         => \App\Models\Role::where('role_name', 'Rider')->value('role_id'),
            'station_staff' => $profile->role_id
                                ?? \App\Models\Role::where('role_name', 'like', '%Fuel%')->value('role_id'),
        };

        $data = [
            'status'           => $this->status,
            'system_user_id'   => $this->profile_type === 'system_user'   ? $this->profile_id : null,
            'rider_id'         => $this->profile_type === 'rider'         ? $this->profile_id : null,
            'station_staff_id' => $this->profile_type === 'station_staff' ? $this->profile_id : null,
        ];

        if ($this->password !== '') {
            $data['password'] = Hash::make($this->password);
        }

        if ($this->editingUser) {
            $user = User::find($this->editingUser);
            $user->update($data);
            if ($roleId) $user->roles()->sync([$roleId]);
            session()->flash('message', 'User access updated successfully.');
        } else {
            $data['password']          = Hash::make($this->password);
            $user = User::create($data);
            if ($roleId) $user->roles()->sync([$roleId]);
            session()->flash('message', 'User access granted successfully.');
        }

        $this->closeModal();
    }

    public function deleteUser($userId): void
    {
        User::where('user_id', $userId)->delete();
        session()->flash('message', 'User access revoked.');
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6 rounded-xl">

    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white">{{ __('User Access') }}</h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                Grant system login access by linking profiles from System Users, Riders, or Station Staff
            </p>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="openModal">{{ __('Grant Access') }}</flux:button>
    </div>

    <x-flash-message />

    <!-- Search -->
    <x-search-bar placeholder="Search by name, email or phone..." :count="$this->users->count()" count-label="user" />

    <!-- Table -->
    <div class="overflow-x-auto rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-zinc-900">
        <table class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-700">
            <thead class="bg-neutral-50 dark:bg-zinc-800/50">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">User</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Profile Type</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Role</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Status</th>
                    <th class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                @forelse($this->users as $user)
                    @php
                        $profile = $user->profile;
                        $profileType = $user->system_user_id ? 'System User'
                            : ($user->rider_id ? 'Rider'
                            : ($user->station_staff_id ? 'Station Staff' : 'Legacy'));
                        $typeColor = $user->system_user_id ? 'bg-purple-50 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400'
                            : ($user->rider_id ? 'bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400'
                            : ($user->station_staff_id ? 'bg-orange-50 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400'
                            : 'bg-neutral-100 text-neutral-600'));
                    @endphp
                    <tr class="transition-colors hover:bg-neutral-50 dark:hover:bg-zinc-800/30">

                        <!-- User -->
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-orange-500 to-amber-500 text-sm font-bold text-white">
                                    {{ $user->initials() }}
                                </div>
                                <div>
                                    <p class="font-semibold text-neutral-900 dark:text-white">{{ $user->name }}</p>
                                    <p class="text-xs text-neutral-500 dark:text-neutral-400">{{ $user->email }}</p>
                                </div>
                            </div>
                        </td>

                        <!-- Profile Type -->
                        <td class="whitespace-nowrap px-6 py-4">
                            <span class="inline-flex items-center rounded-lg px-2.5 py-1 text-xs font-semibold {{ $typeColor }}">
                                {{ $profileType }}
                            </span>
                        </td>

                        <!-- Role -->
                        <td class="whitespace-nowrap px-6 py-4">
                            @php $role = $user->roles->first(); @endphp
                            @if($role)
                                <span class="inline-flex items-center gap-1.5 rounded-lg bg-orange-50 dark:bg-orange-900/30 px-2.5 py-1 text-xs font-semibold text-orange-700 dark:text-orange-300">
                                    <flux:icon.shield-check class="h-3.5 w-3.5" />
                                    {{ $role->role_name }}
                                </span>
                                <p class="text-xs text-neutral-400 mt-0.5">
                                    from {{ $user->system_user_id ? 'System User' : ($user->rider_id ? 'Rider' : 'Station Staff') }}
                                </p>
                            @else
                                <span class="text-xs text-neutral-400">No role</span>
                            @endif
                        </td>

                        <!-- Status -->
                        <td class="whitespace-nowrap px-6 py-4">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold
                                {{ strtolower($user->status ?? '') === 'active' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-neutral-100 text-neutral-600 dark:bg-neutral-700 dark:text-neutral-300' }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ strtolower($user->status ?? '') === 'active' ? 'bg-emerald-500' : 'bg-neutral-400' }}"></span>
                                {{ ucfirst($user->status ?? 'Unknown') }}
                            </span>
                        </td>

                        <!-- Actions -->
                        <td class="whitespace-nowrap px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <flux:button size="sm" variant="ghost" icon="pencil-square"
                                    wire:click="editUser({{ $user->user_id }})" />
                                <flux:button size="sm" variant="ghost" icon="trash"
                                    class="text-red-500 hover:text-red-600"
                                    @click.prevent="confirmAction('This will revoke login access for this user.', () => $wire.deleteUser({{ $user->user_id }}))" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-neutral-500 dark:text-neutral-400">
                            <flux:icon.user-group class="mx-auto mb-4 h-12 w-12 text-neutral-400" />
                            <p class="font-medium">No users with system access yet.</p>
                            <p class="text-sm mt-1">Click "Grant Access" to link a profile.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Modal -->
    <flux:modal wire:model="showModal" variant="flyout" class="max-w-xl">
        <div class="p-4">
            <div class="mb-5 flex items-center gap-4 border-b border-neutral-200 pb-5 dark:border-neutral-700">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-gradient-to-br from-orange-500 to-amber-500 shadow-lg">
                    <flux:icon.key class="h-6 w-6 text-white" />
                </div>
                <div>
                    <h2 class="text-xl font-bold text-neutral-900 dark:text-white">
                        {{ $editingUser ? __('Edit User Access') : __('Grant System Access') }}
                    </h2>
                    <p class="text-sm text-neutral-500 dark:text-neutral-400">
                        Link a profile and set login credentials
                    </p>
                </div>
            </div>

            <form wire:submit="saveUser" class="space-y-5">

                <!-- Step 1: Choose profile type -->
                <x-form-section title="1. Select Profile Source">
                    <div class="grid grid-cols-3 gap-3">
                        <button type="button"
                            wire:click="$set('profile_type', 'system_user'); $set('profile_id', '')"
                            class="flex flex-col items-center gap-1.5 rounded-xl border-2 p-3 text-xs font-medium transition-colors
                                {{ $profile_type === 'system_user' ? 'border-purple-500 bg-purple-50 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400' : 'border-neutral-200 dark:border-neutral-700 text-neutral-600 dark:text-neutral-400 hover:border-neutral-300' }}">
                            <flux:icon.computer-desktop class="h-5 w-5" />
                            System User
                        </button>
                        <button type="button"
                            wire:click="$set('profile_type', 'rider'); $set('profile_id', '')"
                            class="flex flex-col items-center gap-1.5 rounded-xl border-2 p-3 text-xs font-medium transition-colors
                                {{ $profile_type === 'rider' ? 'border-blue-500 bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400' : 'border-neutral-200 dark:border-neutral-700 text-neutral-600 dark:text-neutral-400 hover:border-neutral-300' }}">
                            <flux:icon.truck class="h-5 w-5" />
                            Rider
                        </button>
                        <button type="button"
                            wire:click="$set('profile_type', 'station_staff'); $set('profile_id', '')"
                            class="flex flex-col items-center gap-1.5 rounded-xl border-2 p-3 text-xs font-medium transition-colors
                                {{ $profile_type === 'station_staff' ? 'border-orange-500 bg-orange-50 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400' : 'border-neutral-200 dark:border-neutral-700 text-neutral-600 dark:text-neutral-400 hover:border-neutral-300' }}">
                            <flux:icon.home class="h-5 w-5" />
                            Station Staff
                        </button>
                    </div>
                    @error('profile_type') <p class="text-xs text-red-500">{{ $message }}</p> @enderror
                </x-form-section>

                <!-- Step 2: Pick the person -->
                @if($profile_type)
                <x-form-section title="2. Choose Person">

                    @if($profile_type === 'system_user')
                        <flux:select wire:model.live="profile_id" label="System User" searchable>
                            <option value="">-- Select --</option>
                            @foreach($this->getAvailableSystemUsers() as $su)
                                <option value="{{ $su->id }}" {{ $su->already_linked ? 'disabled' : '' }}>
                                    {{ $su->name }} — {{ $su->email }}{{ $su->already_linked ? ' (already linked)' : '' }}
                                </option>
                            @endforeach
                        </flux:select>
                    @elseif($profile_type === 'rider')
                        <flux:select wire:model.live="profile_id" label="Rider" searchable>
                            <option value="">-- Select --</option>
                            @foreach($this->getAvailableRiders() as $rider)
                                <option value="{{ $rider->rider_id }}" {{ $rider->already_linked ? 'disabled' : '' }}>
                                    {{ $rider->full_name ?? 'Rider #' . $rider->rider_id }}
                                    {{ $rider->phone_number ? ' — ' . $rider->phone_number : '' }}
                                    {{ $rider->already_linked ? ' (already linked)' : '' }}
                                </option>
                            @endforeach
                        </flux:select>
                    @elseif($profile_type === 'station_staff')
                        <flux:select wire:model.live="profile_id" label="Station Staff" searchable>
                            <option value="">-- Select --</option>
                            @foreach($this->getAvailableStationStaff() as $staff)
                                <option value="{{ $staff->id }}" {{ $staff->already_linked ? 'disabled' : '' }}>
                                    {{ $staff->full_name }} — {{ $staff->fuelStation?->name ?? 'No Station' }}
                                    {{ $staff->already_linked ? ' (already linked)' : '' }}
                                </option>
                            @endforeach
                        </flux:select>
                    @endif

                    @error('profile_id') <p class="text-xs text-red-500">{{ $message }}</p> @enderror

                    <!-- Profile preview card -->
                    @if($this->getSelectedProfile())
                        @php
                            $p = $this->getSelectedProfile();
                            $resolvedRole = match($profile_type) {
                                'system_user'   => $p->role?->role_name,
                                'rider'         => 'Rider',
                                'station_staff' => $p->role?->role_name ?? 'Fuel station Attendant',
                                default         => null,
                            };
                        @endphp
                        <div class="rounded-xl border border-neutral-200 dark:border-neutral-700 bg-neutral-50 dark:bg-zinc-800 p-4 space-y-2">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-400 font-bold text-sm">
                                    {{ strtoupper(substr($p->name ?? $p->full_name ?? '?', 0, 1)) }}
                                </div>
                                <div>
                                    <p class="font-semibold text-neutral-900 dark:text-white text-sm">
                                        {{ $p->name ?? $p->full_name ?? '—' }}
                                    </p>
                                    <p class="text-xs text-neutral-500 dark:text-neutral-400">
                                        {{ $p->email ?? 'No email' }}
                                    </p>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2 text-xs">
                                <div>
                                    <span class="text-neutral-500">Phone:</span>
                                    <span class="text-neutral-900 dark:text-white ml-1">{{ $p->phone_number ?? '—' }}</span>
                                </div>
                                <div>
                                    <span class="text-neutral-500">Role (auto):</span>
                                    @if($resolvedRole)
                                        <span class="inline-flex items-center gap-1 rounded bg-orange-100 dark:bg-orange-900/30 px-1.5 py-0.5 text-orange-700 dark:text-orange-400 font-semibold ml-1">
                                            {{ $resolvedRole }}
                                        </span>
                                    @else
                                        <span class="text-neutral-400 ml-1">None assigned</span>
                                    @endif
                                </div>
                                @if($profile_type === 'station_staff')
                                    <div class="col-span-2">
                                        <span class="text-neutral-500">Station:</span>
                                        <span class="text-neutral-900 dark:text-white ml-1">{{ $p->fuelStation?->name ?? '—' }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                </x-form-section>
                @endif

                <!-- Step 3: Password & Status -->
                <x-form-section title="3. Login Credentials">
                    <flux:select wire:model="status" label="Account Status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="suspended">Suspended</option>
                    </flux:select>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input wire:model="password" type="password"
                            label="{{ $editingUser ? 'New Password (optional)' : 'Password' }}"
                            placeholder="Min 8 characters" icon="lock-closed"
                            :required="!$editingUser" />
                        <flux:input wire:model="password_confirmation" type="password"
                            label="Confirm Password" placeholder="Repeat password"
                            icon="lock-closed" :required="!$editingUser" />
                    </div>
                </x-form-section>

                <div class="flex justify-end gap-3 pt-4 border-t border-neutral-200 dark:border-neutral-700">
                    <flux:button type="button" variant="ghost" wire:click="closeModal">{{ __('Cancel') }}</flux:button>
                    <flux:button type="submit" variant="primary" icon="{{ $editingUser ? 'check' : 'key' }}">
                        {{ $editingUser ? __('Update Access') : __('Grant Access') }}
                    </flux:button>
                </div>
            </form>
        </div>
    </flux:modal>
</div>
