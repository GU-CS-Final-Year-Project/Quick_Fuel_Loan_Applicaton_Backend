<?php

use App\Models\AppVersion;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new #[Layout('components.layouts.app')] #[Title('App Versions')] class extends Component {
    use WithFileUploads;

    public bool $showModal = false;
    public $editingId = null;
    public string $version_name = '';
    public $version_code = 0;
    public $apk_file = null;
    public string $whats_new = '';
    public bool $is_active = false;

    #[Computed]
    public function appVersions()
    {
        return AppVersion::latest()->get();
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
        $this->reset(['editingId', 'version_name', 'version_code', 'apk_file', 'whats_new', 'is_active']);
    }

    public function editVersion($id): void
    {
        $version = AppVersion::findOrFail($id);
        $this->editingId = $version->id;
        $this->version_name = $version->version_name;
        $this->version_code = $version->version_code;
        $this->whats_new = $version->whats_new ?? '';
        $this->is_active = $version->is_active;
        $this->showModal = true;
    }

    public function saveVersion(): void
    {
        $rules = [
            'version_name' => 'required|string|max:255',
            'version_code' => 'required|integer|min:1',
            'whats_new'    => 'nullable|string',
            'is_active'    => 'boolean',
        ];

        if (!$this->editingId) {
            $rules['apk_file'] = 'required|file|max:204800';
        } else {
            $rules['apk_file'] = 'nullable|file|max:204800';
        }

        $this->validate($rules);

        if ($this->apk_file && !str_ends_with($this->apk_file->getClientOriginalName(), '.apk')) {
            $this->addError('apk_file', 'The file must have a .apk extension.');
            return;
        }

        $data = [
            'version_name' => $this->version_name,
            'version_code' => $this->version_code,
            'whats_new'    => $this->whats_new,
            'is_active'    => $this->is_active,
        ];

        if ($this->apk_file) {
            $filename = 'app-v' . $this->version_name . '-' . time() . '.apk';
            $this->apk_file->move(public_path('uploads/apk'), $filename);
            $data['file_path'] = 'uploads/apk/' . $filename;
            $data['file_size'] = filesize(public_path('uploads/apk/' . $filename));
        }

        if ($this->is_active) {
            AppVersion::where('id', '!=', $this->editingId ?? 0)->update(['is_active' => false]);
        }

        if ($this->editingId) {
            AppVersion::where('id', $this->editingId)->update($data);
            session()->flash('message', 'App version updated successfully.');
        } else {
            AppVersion::create($data);
            session()->flash('message', 'App version created successfully.');
        }

        $this->closeModal();
    }

    public function setActive($id): void
    {
        AppVersion::where('is_active', true)->update(['is_active' => false]);
        AppVersion::where('id', $id)->update(['is_active' => true]);
        session()->flash('message', 'App version set as active.');
    }

    public function deleteVersion($id): void
    {
        $version = AppVersion::findOrFail($id);
        $path = public_path($version->file_path);
        if (file_exists($path)) {
            unlink($path);
        }
        $version->delete();
        session()->flash('message', 'App version deleted successfully.');
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6 rounded-xl">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white">{{ __('App Versions') }}</h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">Manage mobile app APK downloads</p>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="openModal">{{ __('Upload APK') }}</flux:button>
    </div>

    <x-flash-message />

    <div class="overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-zinc-900">
        <table class="min-w-full divide-y divide-neutral-200 dark:divide-neutral-700">
            <thead class="bg-neutral-50 dark:bg-zinc-800/50">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Version</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Build</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Size</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Status</th>
                    <th class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                @forelse($this->appVersions as $version)
                    <tr class="transition-colors hover:bg-neutral-50 dark:hover:bg-zinc-800/30">
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="font-medium text-neutral-900 dark:text-white">v{{ $version->version_name }}</div>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="text-sm text-neutral-500 dark:text-neutral-400">{{ $version->version_code }}</div>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="text-sm text-neutral-500 dark:text-neutral-400">
                                {{ $version->file_size ? number_format($version->file_size / 1048576, 1) . ' MB' : '-' }}
                            </div>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4">
                            @if($version->is_active)
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                    Active
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-neutral-100 px-2.5 py-1 text-xs font-semibold text-neutral-600 dark:bg-neutral-700 dark:text-neutral-300">
                                    <span class="h-1.5 w-1.5 rounded-full bg-neutral-400"></span>
                                    Inactive
                                </span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-1">
                                @if(!$version->is_active)
                                    <flux:button size="sm" variant="ghost" icon="check-circle" wire:click="setActive({{ $version->id }})" />
                                @endif
                                <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="editVersion({{ $version->id }})" />
                                <flux:button size="sm" variant="ghost" icon="trash" class="text-red-500 hover:text-red-600" @click.prevent="confirmAction('This version will be permanently deleted.', () => $wire.deleteVersion({{ $version->id }}))" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-neutral-500 dark:text-neutral-400">
                            <flux:icon.cpu-chip class="mx-auto mb-4 h-12 w-12 text-neutral-400" />
                            <p>No app versions uploaded.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <flux:modal wire:model="showModal" variant="flyout" class="max-w-xl">
        <div class="p-4">
            <h2 class="mb-4 text-xl font-bold text-neutral-900 dark:text-white">
                {{ $editingId ? __('Edit App Version') : __('Upload APK') }}
            </h2>

            <form wire:submit="saveVersion" class="grid gap-6">
                <flux:input wire:model="version_name" label="Version Name" placeholder="e.g. 1.0.0" required />
                <flux:input type="number" wire:model="version_code" label="Version Code" placeholder="e.g. 1" required />
                <flux:textarea wire:model="whats_new" label="What's New" placeholder="Release notes..." />

                @unless($editingId)
                    <div>
                        <flux:label>APK File</flux:label>
                        <input type="file" accept=".apk" wire:model="apk_file" class="mt-1 block w-full text-sm text-neutral-500 file:mr-4 file:rounded-lg file:border-0 file:bg-orange-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-orange-600 hover:file:bg-orange-100 dark:file:bg-orange-900/20 dark:file:text-orange-400" />
                        @error('apk_file') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
                    </div>
                @else
                    <flux:input type="file" accept=".apk" wire:model="apk_file" label="Replace APK (optional)" />
                @endunless

                <div>
                    <flux:label>Status</flux:label>
                    <div class="mt-2">
                        <flux:switch wire:model="is_active" label="Active (current version)" />
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-neutral-200 dark:border-neutral-700">
                    <flux:button type="button" variant="ghost" wire:click="closeModal">{{ __('Cancel') }}</flux:button>
                    <flux:button type="submit" variant="primary">{{ $editingId ? __('Save Changes') : __('Upload') }}</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>
</div>
