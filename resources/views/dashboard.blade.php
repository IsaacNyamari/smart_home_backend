@php
    use App\Models\Device;

    $owned = Device::query()->ownedBy(auth()->user());
    $totalModules = (clone $owned)->count();
    $onlineModules = (clone $owned)->get()->filter(fn (Device $device) => $device->isOnline())->count();
    $recentModules = (clone $owned)->orderByDesc('last_seen_at')->orderBy('name')->limit(5)->get();
@endphp

<x-layouts::app :title="__('Dashboard')">
    <div class="space-y-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ __('Dashboard') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Your modules at a glance. Add new modules from the app.') }}</flux:text>
            </div>
            <flux:button as="a" :href="route('modules.index')" variant="primary" icon="cpu-chip" class="!bg-red-600 hover:!bg-red-700 !border-red-600" wire:navigate>
                {{ __('View modules') }}
            </flux:button>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <div class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
                <div class="flex items-center justify-between">
                    <flux:text>{{ __('Modules') }}</flux:text>
                    <div class="flex size-9 items-center justify-center rounded-xl bg-red-600/10 text-red-600">
                        <flux:icon name="cpu-chip" class="size-5" />
                    </div>
                </div>
                <p class="mt-3 text-3xl font-semibold">{{ $totalModules }}</p>
            </div>

            <div class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
                <div class="flex items-center justify-between">
                    <flux:text>{{ __('Online now') }}</flux:text>
                    <div class="flex size-9 items-center justify-center rounded-xl bg-green-600/10 text-green-600">
                        <flux:icon name="signal" class="size-5" />
                    </div>
                </div>
                <p class="mt-3 text-3xl font-semibold">{{ $onlineModules }}</p>
            </div>

            <div class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
                <div class="flex items-center justify-between">
                    <flux:text>{{ __('Offline') }}</flux:text>
                    <div class="flex size-9 items-center justify-center rounded-xl bg-zinc-500/10 text-zinc-500">
                        <flux:icon name="signal-slash" class="size-5" />
                    </div>
                </div>
                <p class="mt-3 text-3xl font-semibold">{{ $totalModules - $onlineModules }}</p>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
            <div class="flex items-center justify-between border-b border-zinc-200 px-6 py-4 dark:border-zinc-700">
                <flux:heading>{{ __('Recent modules') }}</flux:heading>
                <flux:link :href="route('modules.index')" wire:navigate>{{ __('See all') }}</flux:link>
            </div>

            <table class="w-full text-left text-sm">
                <thead class="text-zinc-500">
                    <tr>
                        <th class="px-6 py-3 font-medium">{{ __('Name') }}</th>
                        <th class="px-6 py-3 font-medium">{{ __('Device ID') }}</th>
                        <th class="px-6 py-3 font-medium">{{ __('Status') }}</th>
                        <th class="px-6 py-3 font-medium">{{ __('Last seen') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($recentModules as $device)
                        <tr>
                            <td class="px-6 py-3 font-medium">{{ $device->name }}</td>
                            <td class="px-6 py-3 font-mono text-xs">{{ $device->device_id }}</td>
                            <td class="px-6 py-3">
                                @if ($device->isOnline())
                                    <flux:badge color="green" size="sm">{{ __('Online') }}</flux:badge>
                                @else
                                    <flux:badge size="sm">{{ __('Offline') }}</flux:badge>
                                @endif
                            </td>
                            <td class="px-6 py-3 text-zinc-500">{{ $device->last_seen_at?->diffForHumans() ?? __('never') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-8 text-center text-zinc-500">{{ __('No modules yet. Add one from the app.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts::app>
