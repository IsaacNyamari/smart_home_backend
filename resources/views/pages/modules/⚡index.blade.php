<?php

use App\Models\Device;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Title('Modules')] class extends Component
{
    #[Validate('required|string|max:100')]
    public string $name = '';

    #[Validate('required|string|regex:/^[A-Za-z0-9_-]{1,32}$/')]
    public string $deviceId = '';

    /**
     * Settings for the set-up panel: device ID, pairing key and cloud token.
     * Shown once. Wi-Fi is typed in the browser and never stored on the server.
     *
     * @var array{device_id: string, pairing_key: string, server_token: string}|null
     */
    public ?array $provision = null;

    public ?string $notice = null;

    public ?int $editingId = null;

    #[Validate('required|string|max:100')]
    public string $editName = '';

    public function startEdit(int $id): void
    {
        $device = Device::query()->ownedBy(auth()->user())->findOrFail($id);
        $this->editingId = $device->id;
        $this->editName = $device->name;
        $this->resetErrorBag();
    }

    public function cancelEdit(): void
    {
        $this->editingId = null;
        $this->reset('editName');
        $this->resetErrorBag();
    }

    public function saveEdit(): void
    {
        $this->validateOnly('editName');
        $device = Device::query()->ownedBy(auth()->user())->findOrFail($this->editingId);
        $device->forceFill(['name' => $this->editName])->save();
        $this->notice = __('Module renamed.');
        $this->cancelEdit();
    }

    public function deleteModule(int $id): void
    {
        $device = Device::query()->ownedBy(auth()->user())->findOrFail($id);
        $name = $device->name;
        // Deleting the module also removes its queued and past commands.
        $device->delete();
        $this->notice = __('":name" was removed. The module can no longer reach the cloud until it is set up again.', ['name' => $name]);
    }

    public function addModule(): void
    {
        $this->validate();
        $this->notice = null;

        $exists = Device::query()->ownedBy(auth()->user())->where('device_id', $this->deviceId)->exists();
        if ($exists) {
            $this->addError('deviceId', __('You already have a module with this device ID.'));

            return;
        }

        $token = Device::generateToken();
        Device::query()->create([
            'user_id' => auth()->id(),
            'device_id' => $this->deviceId,
            'name' => $this->name,
            'token_hash' => Device::hashToken($token),
        ]);

        $this->provision = $this->settingsFor($this->deviceId, $token);
        $this->reset('name', 'deviceId');
    }

    public function rotateToken(int $id): void
    {
        $device = Device::query()->ownedBy(auth()->user())->findOrFail($id);
        $token = Device::generateToken();
        $device->forceFill(['token_hash' => Device::hashToken($token)])->save();

        $this->provision = $this->settingsFor($device->device_id, $token);
        $this->notice = __('The old token no longer works. Send the new settings to the module.');
    }

    /** @return array{device_id: string, pairing_key: string, server_token: string} */
    private function settingsFor(string $deviceId, string $token): array
    {
        return [
            'device_id' => $deviceId,
            'pairing_key' => Str::random(32),
            'server_token' => $token,
        ];
    }

    public function with(): array
    {
        return [
            'devices' => Device::query()
                ->ownedBy(auth()->user())
                ->orderBy('name')
                ->orderBy('id')
                ->get(),
        ];
    }
}; ?>

<section class="w-full space-y-8" wire:poll.10s>
    <div>
        <flux:heading size="xl">{{ __('Modules') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Modules added from the app. They are registered on the server and can be reached from here.') }}</flux:text>
    </div>

    <form wire:submit="addModule" class="grid gap-4 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
        <flux:input wire:model="name" :label="__('Name')" placeholder="{{ __('Living room') }}" required />
        <flux:input wire:model="deviceId" :label="__('Device ID')" placeholder="ESP32-001" required />
        <flux:button type="submit" variant="primary">{{ __('Add module') }}</flux:button>
    </form>

    @if ($provision)
        <div class="space-y-5 rounded-xl border border-amber-300 bg-amber-50 p-6 dark:border-amber-700 dark:bg-amber-950"
             x-data="moduleSetup(@js($provision))">
            <flux:heading>{{ __('Set up the module') }}</flux:heading>
            <flux:text>{{ __('Connect the module to this phone or computer with a USB cable, then follow the steps.') }}</flux:text>

            <div class="space-y-2">
                <flux:text class="font-medium">{{ __('1. Install the firmware') }}</flux:text>
                <esp-web-install-button manifest="{{ asset('firmware/manifest.json') }}"></esp-web-install-button>
            </div>

            <div class="space-y-2">
                <flux:text class="font-medium">{{ __('2. Send the settings') }}</flux:text>
                <div class="grid gap-3 sm:grid-cols-2">
                    <flux:input x-model="wifiSsid" :label="__('Wi-Fi name')" required />
                    <flux:input x-model="wifiPassword" type="password" :label="__('Wi-Fi password')" viewable />
                </div>
                <flux:button variant="primary" x-on:click="send()" x-bind:disabled="busy">{{ __('Send settings to module') }}</flux:button>
                <flux:text x-text="status" class="text-sm"></flux:text>
            </div>
        </div>
    @endif

    @if ($notice)
        <flux:callout variant="success">{{ $notice }}</flux:callout>
    @endif


    <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-zinc-50 text-zinc-600 dark:bg-zinc-900 dark:text-zinc-400">
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Name') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Device ID') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Firmware') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Last seen') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Pins') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($devices as $device)
                    <tr wire:key="device-{{ $device->id }}">
                        <td class="px-4 py-3">
                            @if ($editingId === $device->id)
                                <form wire:submit="saveEdit" class="flex items-center gap-2">
                                    <flux:input wire:model="editName" size="sm" aria-label="{{ __('Name') }}" />
                                    <flux:button size="sm" type="submit" variant="primary">{{ __('Save') }}</flux:button>
                                    <flux:button size="sm" wire:click="cancelEdit">{{ __('Cancel') }}</flux:button>
                                </form>
                                <flux:error name="editName" />
                            @else
                                {{ $device->name }}
                            @endif
                        </td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $device->device_id }}</td>
                        <td class="px-4 py-3">
                            @if ($device->isOnline())
                                <flux:badge color="green" size="sm">{{ __('Online') }}</flux:badge>
                            @else
                                <flux:badge size="sm">{{ __('Offline') }}</flux:badge>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $device->firmware ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $device->last_seen_at?->diffForHumans() ?? __('never') }}</td>
                        <td class="px-4 py-3">
                            @forelse ($device->pins ?? [] as $pin)
                                <span class="mr-2 whitespace-nowrap font-mono text-xs">GPIO {{ $pin['gpio'] }}={{ $pin['value'] }}</span>
                            @empty
                                <span class="text-zinc-500">{{ __('No status yet') }}</span>
                            @endforelse
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex flex-wrap justify-end gap-2">
                                <flux:button size="sm" wire:click="startEdit({{ $device->id }})">{{ __('Edit') }}</flux:button>
                                <flux:button size="sm" wire:click="rotateToken({{ $device->id }})" wire:confirm="{{ __('Create a new token? The module stops working until you update its settings.') }}">{{ __('New token') }}</flux:button>
                                <flux:button size="sm" variant="danger" wire:click="deleteModule({{ $device->id }})" wire:confirm="{{ __('Delete this module? Its history and commands are removed and it stops working until it is set up again.') }}">{{ __('Delete') }}</flux:button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-6 text-center text-zinc-500">{{ __('No modules yet. Add one from the app.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

@push('scripts')
<script type="module" src="https://unpkg.com/esp-web-tools@10/dist/web/install-button.js?module"></script>
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('moduleSetup', (provision) => ({
        provision,
        wifiSsid: '',
        wifiPassword: '',
        busy: false,
        status: '',
        async send() {
            if (!('serial' in navigator)) {
                this.status = '{{ __('This browser cannot reach USB devices. Use Chrome.') }}';
                return;
            }
            if (!this.wifiSsid) {
                this.status = '{{ __('Enter the Wi-Fi name first.') }}';
                return;
            }
            this.busy = true;
            this.status = '{{ __('Choose the module in the list...') }}';
            let port;
            try {
                port = await navigator.serial.requestPort();
                await port.open({ baudRate: 115200 });
                const line = JSON.stringify({
                    cmd: 'provision',
                    device_id: this.provision.device_id,
                    pairing_key: this.provision.pairing_key,
                    server_token: this.provision.server_token,
                    wifi_ssid: this.wifiSsid,
                    wifi_password: this.wifiPassword,
                }) + '\n';
                await port.writable.getWriter().write(new TextEncoder().encode(line));
                this.status = '{{ __('Settings sent. The module restarts and connects to the cloud.') }}';
            } catch (error) {
                this.status = '{{ __('Could not send the settings') }}: ' + error.message;
            } finally {
                if (port) await port.close().catch(() => {});
                this.busy = false;
            }
        },
    }));
});
</script>
@endpush
