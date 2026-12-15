<?php

use App\Models\Device;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Modules')] class extends Component {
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
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($devices as $device)
                    <tr wire:key="device-{{ $device->id }}">
                        <td class="px-4 py-3">{{ $device->name }}</td>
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
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-zinc-500">{{ __('No modules yet. Add one from the app.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
