<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-100 text-zinc-900 dark:bg-zinc-900 dark:text-zinc-100">
        <div class="flex min-h-screen">
            <flux:sidebar sticky collapsible="mobile" class="!bg-zinc-950 !border-0 m-3 rounded-3xl p-4 lg:h-[calc(100vh-1.5rem)] text-zinc-300">
                <flux:sidebar.header class="px-1">
                    <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                    <flux:sidebar.collapse class="lg:hidden" />
                </flux:sidebar.header>

                <div class="mt-5 flex items-center gap-3 rounded-2xl border border-white/10 p-3">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-red-600">
                        <flux:icon name="cpu-chip" class="size-5 text-white" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-[10px] font-semibold uppercase tracking-widest text-zinc-500">{{ __('Access') }}</p>
                        <p class="truncate text-sm font-semibold text-white">
                            {{ auth()->user()->is_superadmin ? __('Superadmin') : __('Member') }}
                        </p>
                    </div>
                </div>

                <flux:sidebar.nav class="mt-6">
                    <flux:sidebar.group :heading="__('Overview')" class="grid text-zinc-500">
                        <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate class="text-zinc-300 data-current:!bg-red-600 data-current:!text-white">
                            {{ __('Dashboard') }}
                        </flux:sidebar.item>
                    </flux:sidebar.group>

                    <flux:sidebar.group :heading="__('Devices')" class="grid text-zinc-500">
                        <flux:sidebar.item icon="cpu-chip" :href="route('modules.index')" :current="request()->routeIs('modules.index')" wire:navigate class="text-zinc-300 data-current:!bg-red-600 data-current:!text-white">
                            {{ __('Modules') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="book-open" :href="route('setup')" :current="request()->routeIs('setup')" wire:navigate class="text-zinc-300 data-current:!bg-red-600 data-current:!text-white">
                            {{ __('Setup guide') }}
                        </flux:sidebar.item>
                    </flux:sidebar.group>

                    @if (auth()->user()->is_superadmin)
                        <flux:sidebar.group :heading="__('Admin')" class="grid text-zinc-500">
                            <flux:sidebar.item icon="users" :href="route('admin.users')" :current="request()->routeIs('admin.users')" wire:navigate class="text-zinc-300 data-current:!bg-red-600 data-current:!text-white">
                                {{ __('Users') }}
                            </flux:sidebar.item>
                        </flux:sidebar.group>
                    @endif
                </flux:sidebar.nav>

                <flux:spacer />

                <div class="mt-6 rounded-2xl border border-white/10 p-2">
                    <flux:dropdown position="top" align="start">
                        <flux:sidebar.profile
                            :name="auth()->user()->name"
                            :initials="auth()->user()->initials()"
                            icon:trailing="chevrons-up-down"
                            data-test="sidebar-menu-button"
                            class="text-white"
                        />

                        <flux:menu>
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar :name="auth()->user()->name" :initials="auth()->user()->initials()" />
                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                            <flux:menu.separator />
                            <flux:menu.radio.group>
                                <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                                    {{ __('Settings') }}
                                </flux:menu.item>
                            </flux:menu.radio.group>
                            <flux:menu.separator />
                            <form method="POST" action="{{ route('logout') }}" class="w-full">
                                @csrf
                                <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full cursor-pointer" data-test="logout-button">
                                    {{ __('Log out') }}
                                </flux:menu.item>
                            </form>
                        </flux:menu>
                    </flux:dropdown>
                </div>
            </flux:sidebar>

            <!-- Mobile header -->
            <flux:header class="lg:hidden">
                <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />
                <flux:spacer />
            </flux:header>

            <main class="relative flex min-w-0 flex-1 flex-col px-6 pb-6 pt-24 lg:px-8 lg:pb-8">
                <div class="absolute right-6 top-6 z-10 flex items-center gap-3 lg:right-8 lg:top-8">
                    <div class="flex items-center gap-2 rounded-xl border border-zinc-200 bg-white px-4 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                        <flux:icon name="home" class="size-4 text-red-600" />
                        {{ now()->format('D, d M Y') }}
                    </div>
                    <flux:button variant="ghost" icon="moon" x-on:click="$flux.dark = ! $flux.dark" aria-label="{{ __('Toggle dark mode') }}" class="rounded-xl bg-white dark:bg-zinc-800" />
                    <div class="flex items-center gap-3 rounded-xl border border-zinc-200 bg-white px-3 py-2 dark:border-zinc-700 dark:bg-zinc-800">
                        <flux:avatar size="sm" :name="auth()->user()->name" :initials="auth()->user()->initials()" class="!bg-red-600 !text-white" />
                        <div class="leading-tight">
                            <p class="text-sm font-semibold">{{ auth()->user()->name }}</p>
                            <p class="text-xs text-zinc-500">{{ auth()->user()->is_superadmin ? __('Superadmin') : __('Member') }}</p>
                        </div>
                    </div>
                </div>

                {{ $slot }}
            </main>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
        @stack('scripts')
    </body>
</html>
