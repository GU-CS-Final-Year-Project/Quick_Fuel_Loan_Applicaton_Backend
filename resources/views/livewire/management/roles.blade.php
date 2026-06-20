<?php

use App\Models\Role;
use App\Models\Permission;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('components.layouts.app')] #[Title('Roles & Permissions')] class extends Component {
    public bool $showModal = false;
    public bool $showPermissionsModal = false;
    public $editingRole = null;
    public $managingPermissionsFor = null;
    public string $search = '';
    public string $role_name = '';
    public string $description = '';
    public array $selectedPermissions = [];

    #[Computed]
    public function roles()
    {
        $query = Role::withCount('users')->orderBy('created_at', 'desc');

        if ($this->search !== '') {
            $query->where(function ($q) {
                $q->where('role_name', 'like', '%' . $this->search . '%')
                    ->orWhere('description', 'like', '%' . $this->search . '%');
            });
        }

        return $query->get();
    }

    #[Computed]
    public function allPermissions()
    {
        return Permission::orderBy('group')->orderBy('label')->get()->groupBy('group');
    }

    public function openModal(): void
    {
        $this->reset(['role_name', 'description', 'editingRole']);
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->reset(['role_name', 'description', 'editingRole']);
    }

    public function openPermissions($roleId): void
    {
        $role = Role::with('permissions')->findOrFail($roleId);
        $this->managingPermissionsFor = $roleId;
        $this->selectedPermissions = $role->permissions->pluck('id')->map(fn($id) => (string) $id)->toArray();
        $this->showPermissionsModal = true;
    }

    public function closePermissions(): void
    {
        $this->showPermissionsModal = false;
        $this->managingPermissionsFor = null;
        $this->selectedPermissions = [];
    }

    public function savePermissions(): void
    {
        $role = Role::findOrFail($this->managingPermissionsFor);
        $role->syncPermissionsAndBustCache(array_map('intval', $this->selectedPermissions));
        session()->flash('message', "Permissions updated for {$role->role_name}.");
        $this->closePermissions();
    }

    public function toggleAll(string $group): void
    {
        $groupIds = Permission::where('group', $group)->pluck('id')->map(fn($id) => (string) $id)->toArray();
        $allSelected = count(array_intersect($groupIds, $this->selectedPermissions)) === count($groupIds);

        if ($allSelected) {
            $this->selectedPermissions = array_values(array_diff($this->selectedPermissions, $groupIds));
        } else {
            $this->selectedPermissions = array_values(array_unique(array_merge($this->selectedPermissions, $groupIds)));
        }
    }

    public function editRole($roleId): void
    {
        $role = Role::find($roleId);
        if (! $role) return;
        $this->editingRole = $roleId;
        $this->role_name = $role->role_name;
        $this->description = $role->description ?? '';
        $this->showModal = true;
    }

    public function saveRole(): void
    {
        $this->validate([
            'role_name' => 'required|string|max:100' . ($this->editingRole ? '|unique:roles,role_name,' . $this->editingRole . ',role_id' : '|unique:roles,role_name'),
            'description' => 'nullable|string|max:500',
        ]);

        $data = ['role_name' => $this->role_name, 'description' => $this->description];

        if ($this->editingRole) {
            Role::where('role_id', $this->editingRole)->update($data);
            session()->flash('message', 'Role updated successfully.');
        } else {
            Role::create($data);
            session()->flash('message', 'Role created successfully.');
        }

        $this->closeModal();
    }

    public function deleteRole($roleId): void
    {
        $role = Role::find($roleId);
        if ($role && $role->users()->count() > 0) {
            session()->flash('error', 'Cannot delete role with assigned users.');
            return;
        }
        Role::where('role_id', $roleId)->delete();
        session()->flash('message', 'Role deleted successfully.');
    }

    public function fillSuggestion($name, $desc): void
    {
        $this->role_name = $name;
        $this->description = $desc;
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6 rounded-xl">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white">{{ __('Roles & Permissions') }}</h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">Define user roles and their access levels</p>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="openModal">{{ __('Create Role') }}</flux:button>
    </div>

    <x-flash-message />

    @if (session()->has('error'))
        <div
            class="flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-800 dark:bg-red-900/20">
            <div class="flex h-8 w-8 items-center justify-center rounded-full bg-red-100 dark:bg-red-800">
                <flux:icon.x-mark class="h-5 w-5 text-red-600 dark:text-red-400" />
            </div>
            <p class="text-sm font-medium text-red-700 dark:text-red-400">{{ session('error') }}</p>
        </div>
    @endif

    <x-search-bar placeholder="Search roles..." :count="$this->roles->count()" count-label="role" />

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse($this->roles as $role)
            <div
                class="group relative overflow-hidden rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm transition-all hover:border-orange-200 hover:shadow-md dark:border-neutral-700 dark:bg-zinc-900 dark:hover:border-orange-800">
                <div class="mb-4 flex items-start justify-between">
                    <div
                        class="flex h-12 w-12 items-center justify-center rounded-xl bg-gradient-to-br from-orange-500 to-amber-500 shadow-lg">
                        <flux:icon icon="key" class="h-6 w-6 text-white" />
                    </div>
                    <span
                        class="inline-flex items-center rounded-full bg-orange-50 px-2.5 py-1 text-xs font-semibold text-orange-700 dark:bg-orange-900/30 dark:text-orange-300">
                        {{ $role->users_count }} {{ Str::plural('user', $role->users_count) }}
                    </span>
                </div>

                <h3 class="mb-2 text-lg font-bold text-neutral-900 dark:text-white">{{ $role->role_name }}</h3>
                <p class="mb-4 line-clamp-2 text-sm text-neutral-500 dark:text-neutral-400">
                    {{ $role->description ?? 'No description provided' }}
                </p>

                <div class="mb-4 flex items-center gap-2 text-xs text-neutral-400">
                    <flux:icon.calendar class="h-3.5 w-3.5" />
                    Created {{ $role->created_at ? $role->created_at->diffForHumans() : 'N/A' }}
                </div>

                <div class="flex items-center gap-2 border-t border-neutral-100 pt-4 dark:border-neutral-800">
                    <flux:button size="sm" variant="ghost" icon="pencil-square"
                        wire:click="editRole({{ $role->role_id }})"
                        class="flex-1 hover:bg-orange-50 hover:text-orange-700 dark:hover:bg-orange-900/20 dark:hover:text-orange-300">
                        Edit
                    </flux:button>
                    <flux:button size="sm" variant="ghost" icon="shield-check"
                        wire:click="openPermissions({{ $role->role_id }})"
                        class="flex-1 hover:bg-blue-50 hover:text-blue-700 dark:hover:bg-blue-900/20 dark:hover:text-blue-300">
                        Permissions
                    </flux:button>
                    <flux:button size="sm" variant="ghost" icon="trash"
                        class="text-red-500 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-900/20"
                        @click.prevent="confirmAction('This role will be deleted. Users with this role will lose their permissions.', () => $wire.deleteRole({{ $role->role_id }}))">
                        Delete
                    </flux:button>
                </div>
            </div>
        @empty
            <div
                class="col-span-full flex flex-col items-center justify-center rounded-2xl border border-dashed border-neutral-300 bg-neutral-50 p-12 dark:border-neutral-700 dark:bg-zinc-900/50">
                <div
                    class="flex h-16 w-16 items-center justify-center rounded-full bg-orange-100 text-orange-600 dark:bg-orange-900/30 dark:text-orange-300">
                    <flux:icon.key class="h-8 w-8" />
                </div>
                <h3 class="mt-4 text-sm font-semibold text-neutral-900 dark:text-white">No roles defined</h3>
                <p class="mt-1 text-center text-sm text-neutral-500 dark:text-neutral-400">Create your first role to
                    start managing user permissions.</p>
                <flux:button variant="primary" icon="plus" wire:click="openModal" class="mt-4">Create Role
                </flux:button>
            </div>
        @endforelse
    </div>

    <flux:modal wire:model="showModal" variant="flyout" class="max-w-xl">
        <div class="p-2">
            <div class="mb-6 flex items-center gap-4 border-b border-neutral-200 pb-6 dark:border-neutral-700">
                <div
                    class="flex h-12 w-12 items-center justify-center rounded-xl bg-gradient-to-br from-orange-500 to-amber-500 shadow-lg">
                    <flux:icon icon="key" class="h-6 w-6 text-white" />
                </div>
                <div>
                    <h2 class="text-xl font-bold text-neutral-900 dark:text-white">
                        {{ $editingRole ? __('Edit Role') : __('Create New Role') }}
                    </h2>
                    <p class="text-sm text-neutral-500 dark:text-neutral-400">
                        {{ $editingRole ? 'Modify the role details below' : 'Define a new role for your users' }}
                    </p>
                </div>
            </div>

            <form wire:submit="saveRole" class="space-y-6">
                <div class="space-y-4">
                    <flux:input wire:model="role_name" label="{{ __('Role Name') }}"
                        placeholder="e.g. Administrator, Manager, Support" icon="tag" required />

                    <div>
                        <flux:textarea wire:model="description" label="{{ __('Description') }}"
                            placeholder="Describe what users with this role can do..." rows="3" />
                        <p class="mt-1.5 text-xs text-neutral-500 dark:text-neutral-400">
                            A clear description helps other administrators understand this role's purpose.
                        </p>
                    </div>
                </div>

                @if (!$editingRole)
                    <div class="space-y-3">
                        <p
                            class="text-xs font-semibold uppercase tracking-wider text-neutral-500 dark:text-neutral-400">
                            Quick Suggestions
                        </p>
                        <div class="flex flex-wrap gap-2">
                            <button type="button"
                                wire:click="fillSuggestion('Administrator', 'Full system access with all permissions')"
                                class="rounded-lg border border-neutral-200 bg-neutral-50 px-3 py-1.5 text-xs font-medium text-neutral-700 transition-colors hover:border-orange-300 hover:bg-orange-50 hover:text-orange-700 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300 dark:hover:border-orange-700 dark:hover:bg-orange-900/30 dark:hover:text-orange-300">
                                Administrator
                            </button>
                            <button type="button"
                                wire:click="fillSuggestion('Manager', 'Can manage riders, loans, and view reports')"
                                class="rounded-lg border border-neutral-200 bg-neutral-50 px-3 py-1.5 text-xs font-medium text-neutral-700 transition-colors hover:border-orange-300 hover:bg-orange-50 hover:text-orange-700 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300 dark:hover:border-orange-700 dark:hover:bg-orange-900/30 dark:hover:text-orange-300">
                                Manager
                            </button>
                            <button type="button"
                                wire:click="fillSuggestion('Accountant', 'Manages payments and financial records')"
                                class="rounded-lg border border-neutral-200 bg-neutral-50 px-3 py-1.5 text-xs font-medium text-neutral-700 transition-colors hover:border-orange-300 hover:bg-orange-50 hover:text-orange-700 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300 dark:hover:border-orange-700 dark:hover:bg-orange-900/30 dark:hover:text-orange-300">
                                Accountant
                            </button>
                            <button type="button"
                                wire:click="fillSuggestion('Support', 'Handles customer support and inquiries')"
                                class="rounded-lg border border-neutral-200 bg-neutral-50 px-3 py-1.5 text-xs font-medium text-neutral-700 transition-colors hover:border-orange-300 hover:bg-orange-50 hover:text-orange-700 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300 dark:hover:border-orange-700 dark:hover:bg-orange-900/30 dark:hover:text-orange-300">
                                Support
                            </button>
                            <button type="button"
                                wire:click="fillSuggestion('Rider', 'Basic access for riders using the mobile app')"
                                class="rounded-lg border border-neutral-200 bg-neutral-50 px-3 py-1.5 text-xs font-medium text-neutral-700 transition-colors hover:border-orange-300 hover:bg-orange-50 hover:text-orange-700 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300 dark:hover:border-orange-700 dark:hover:bg-orange-900/30 dark:hover:text-orange-300">
                                Rider
                            </button>
                        </div>
                    </div>
                @endif

                <div
                    class="flex items-center justify-end gap-3 border-t border-neutral-200 pt-6 dark:border-neutral-700">
                    <flux:button type="button" variant="ghost" wire:click="closeModal">
                        {{ __('Cancel') }}
                    </flux:button>
                    <flux:button type="submit" variant="primary" icon="{{ $editingRole ? 'check' : 'plus' }}">
                        {{ $editingRole ? __('Save Changes') : __('Create Role') }}
                    </flux:button>
                </div>
            </form>
        </div>
    </flux:modal>

    <!-- Permissions Modal -->
    <flux:modal wire:model="showPermissionsModal" variant="flyout" class="max-w-2xl">
        <div class="p-4">
            @if($managingPermissionsFor)
                @php $role = \App\Models\Role::find($managingPermissionsFor); @endphp
                <div class="mb-5 flex items-center gap-4 border-b border-neutral-200 pb-5 dark:border-neutral-700">
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-indigo-500 shadow-lg">
                        <flux:icon.shield-check class="h-6 w-6 text-white" />
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-neutral-900 dark:text-white">
                            Permissions — {{ $role?->role_name }}
                        </h2>
                        <p class="text-sm text-neutral-500 dark:text-neutral-400">Check what this role can access</p>
                    </div>
                </div>

                <div class="space-y-4 max-h-[60vh] overflow-y-auto pr-1">
                    @foreach($this->allPermissions as $group => $perms)
                        <div class="rounded-xl border border-neutral-200 dark:border-neutral-700 overflow-hidden">
                            <div class="flex items-center justify-between bg-neutral-50 dark:bg-zinc-800 px-4 py-2.5">
                                <span class="text-xs font-bold uppercase tracking-wider text-neutral-600 dark:text-neutral-300 capitalize">
                                    {{ $group }}
                                </span>
                                <button type="button"
                                    wire:click="toggleAll('{{ $group }}')"
                                    class="text-xs text-blue-600 dark:text-blue-400 hover:underline">
                                    Toggle All
                                </button>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2">
                                @foreach($perms as $perm)
                                    <label class="flex items-center gap-3 px-4 py-3 cursor-pointer hover:bg-neutral-50 dark:hover:bg-zinc-800/50 transition-colors border-b border-neutral-100 dark:border-neutral-800 last:border-0">
                                        <input
                                            type="checkbox"
                                            wire:model="selectedPermissions"
                                            value="{{ $perm->id }}"
                                            class="h-4 w-4 rounded border-neutral-300 text-blue-600 focus:ring-blue-500"
                                        />
                                        <span class="text-sm text-neutral-900 dark:text-white">{{ $perm->label }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex justify-between items-center pt-5 mt-4 border-t border-neutral-200 dark:border-neutral-700">
                    <p class="text-xs text-neutral-400">{{ count($selectedPermissions) }} permission(s) selected</p>
                    <div class="flex gap-3">
                        <flux:button type="button" variant="ghost" wire:click="closePermissions">Cancel</flux:button>
                        <flux:button variant="primary" icon="check" wire:click="savePermissions">Save Permissions</flux:button>
                    </div>
                </div>
            @endif
        </div>
    </flux:modal>

</div>
