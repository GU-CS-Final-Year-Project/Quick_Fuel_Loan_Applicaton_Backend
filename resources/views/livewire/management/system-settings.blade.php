<?php

use App\Models\Setting;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('components.layouts.app')] #[Title('System Settings')] class extends Component {
    public array $settings = [];

    public function mount()
    {
        // Load all settings grouped
        $allSettings = Setting::all();
        foreach ($allSettings as $setting) {
            $this->settings[$setting->key] = $setting->value;
        }
    }

    #[Computed]
    public function groupedSettings()
    {
        return Setting::orderBy('group')->orderBy('label')->get()->groupBy('group');
    }

    public function saveSettings(): void
    {
        foreach ($this->settings as $key => $value) {
            Setting::set($key, $value);
        }

        session()->flash('message', 'System settings updated successfully.');
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6 rounded-xl">
    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white">{{ __('System Settings') }}</h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">Configure global application parameters</p>
        </div>
        <flux:button variant="primary" icon="check" wire:click="saveSettings">{{ __('Save All Settings') }}</flux:button>
    </div>

    <x-flash-message />

    <div class="grid gap-8">
        @forelse($this->groupedSettings as $groupName => $groupSettings)
            <div class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm dark:border-neutral-700 dark:bg-zinc-900">
                <h3 class="mb-4 text-lg font-bold text-neutral-900 dark:text-white capitalize border-b pb-2 dark:border-neutral-700">
                    {{ $groupName ?: 'General' }} Settings
                </h3>
                <div class="grid gap-6 sm:grid-cols-2">
                    @foreach($groupSettings as $setting)
                        <div class="col-span-1">
                            @if($setting->type === 'boolean')
                                <div class="mt-8">
                                    <flux:switch wire:model="settings.{{ $setting->key }}" label="{{ $setting->label ?? ucfirst(str_replace('_', ' ', $setting->key)) }}" description="{{ $setting->description }}" />
                                </div>
                            @elseif($setting->type === 'integer' || $setting->type === 'decimal')
                                <flux:input type="number" step="{{ $setting->type === 'decimal' ? '0.01' : '1' }}" wire:model="settings.{{ $setting->key }}" label="{{ $setting->label ?? ucfirst(str_replace('_', ' ', $setting->key)) }}" description="{{ $setting->description }}" />
                            @else
                                <flux:input type="text" wire:model="settings.{{ $setting->key }}" label="{{ $setting->label ?? ucfirst(str_replace('_', ' ', $setting->key)) }}" description="{{ $setting->description }}" />
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-neutral-200 bg-white p-12 text-center shadow-sm dark:border-neutral-700 dark:bg-zinc-900">
                <flux:icon.cog class="mx-auto mb-4 h-12 w-12 text-neutral-400" />
                <p class="text-neutral-500 dark:text-neutral-400">No system settings found.</p>
            </div>
        @endforelse
    </div>
</div>
