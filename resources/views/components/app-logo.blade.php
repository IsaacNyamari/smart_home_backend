@props([
    'sidebar' => false,
])

@if($sidebar)
    <flux:sidebar.brand name="Smart Home" {{ $attributes->class(["!text-white"]) }}>
        <x-slot name="logo">
            <img src="{{ asset('images/logo.png') }}" alt="Smart Home" class="size-8 rounded-lg">
        </x-slot>
    </flux:sidebar.brand>
@else
    <flux:brand name="Smart Home" {{ $attributes }}>
        <x-slot name="logo">
            <img src="{{ asset('images/logo.png') }}" alt="Smart Home" class="size-8 rounded-lg">
        </x-slot>
    </flux:brand>
@endif
