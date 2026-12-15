<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class MakeSuperadmin extends Command
{
    /**
     * @var string
     */
    protected $signature = 'user:make-superadmin {email : Email of the account to make a superadmin}';

    /**
     * @var string
     */
    protected $description = 'Make an account a superadmin. A new account is created after asking for its name and password.';

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $user = User::query()->where('email', $email)->first();

        if ($user !== null) {
            $user->forceFill(['is_superadmin' => true])->save();
            $this->info("{$email} is now a superadmin.");

            return self::SUCCESS;
        }

        $name = (string) $this->ask('Name');
        $password = (string) $this->secret('Password (at least 8 characters)');
        $confirmation = (string) $this->secret('Confirm password');

        $validator = Validator::make(
            ['email' => $email, 'name' => $name, 'password' => $password, 'password_confirmation' => $confirmation],
            [
                'email' => ['required', 'email', 'max:255'],
                'name' => ['required', 'string', 'max:255'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ],
        );

        if ($validator->fails()) {
            // The message names the rule that failed, never the password itself.
            $this->error('Not created: '.$validator->errors()->first());

            return self::FAILURE;
        }

        $user = User::query()->create(['name' => $name, 'email' => $email, 'password' => $password]);
        $user->forceFill(['is_superadmin' => true, 'email_verified_at' => now()])->save();

        $this->info("Superadmin created: {$email}");

        return self::SUCCESS;
    }
}
