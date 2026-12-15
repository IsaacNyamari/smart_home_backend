<?php

use App\Models\User;
use App\Services\UserAccounts;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Title('Users')] class extends Component {
    #[Validate('required|string|email|max:255')]
    public string $email = '';

    #[Validate('required|string|max:255')]
    public string $name = '';

    public ?string $notice = null;

    public ?string $error = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->is_superadmin, 403);
    }

    public function create(UserAccounts $accounts): void
    {
        $this->notice = null;
        $this->error = null;

        $this->validate();

        if (User::query()->where('email', $this->email)->exists()) {
            $this->error = 'A user with this email already exists.';

            return;
        }

        $user = $accounts->create($this->name, $this->email);

        $this->notice = "Created {$user->email}. A temporary password and a link to set a new one were emailed to them.";
        $this->reset('email', 'name');
    }

    public function revoke(int $id, UserAccounts $accounts): void
    {
        $this->notice = null;
        $this->error = null;

        $user = User::query()->findOrFail($id);

        if (! $accounts->remove($user)) {
            $this->error = 'The last superadmin cannot be removed.';

            return;
        }

        $this->notice = "Removed {$user->email}. Their app sign-ins and web sessions are revoked.";
    }

    public function with(): array
    {
        return [
            'users' => User::query()->orderBy('email')->get(),
        ];
    }
}; ?>

<section class="w-full space-y-8">
    <div>
        <flux:heading size="xl">{{ __('Users') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Accounts are created here by a superadmin. There is no sign-up.') }}</flux:text>
    </div>

    @if ($notice)
        <flux:text class="rounded-lg border border-green-200 bg-green-50 p-3 text-green-800 dark:border-green-800 dark:bg-green-950 dark:text-green-200">{{ $notice }}</flux:text>
    @endif

    @if ($error)
        <flux:text class="rounded-lg border border-red-200 bg-red-50 p-3 text-red-800 dark:border-red-800 dark:bg-red-950 dark:text-red-200">{{ $error }}</flux:text>
    @endif

    <form wire:submit="create" class="grid gap-4 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700 md:grid-cols-[1fr_1fr_auto] md:items-end">
        <flux:input wire:model="name" :label="__('Name')" required />
        <flux:input wire:model="email" type="email" :label="__('Email')" required />
        <flux:button type="submit" variant="primary">{{ __('Add user') }}</flux:button>
    </form>

    <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-zinc-50 text-zinc-600 dark:bg-zinc-900 dark:text-zinc-400">
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Name') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Email') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Role') }}</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($users as $user)
                    <tr wire:key="user-{{ $user->id }}">
                        <td class="px-4 py-3">{{ $user->name }}</td>
                        <td class="px-4 py-3">{{ $user->email }}</td>
                        <td class="px-4 py-3">
                            @if ($user->is_superadmin)
                                <flux:badge color="purple" size="sm">{{ __('Superadmin') }}</flux:badge>
                            @else
                                <flux:badge size="sm">{{ __('User') }}</flux:badge>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <flux:button
                                size="sm"
                                variant="danger"
                                wire:click="revoke({{ $user->id }})"
                                wire:confirm="{{ __('Remove this account and sign them out everywhere? Their modules are removed with it.') }}"
                            >{{ __('Remove') }}</flux:button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-6 text-center text-zinc-500">{{ __('No users yet.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
