<?php

namespace App\Services;

use App\Mail\AccountCreatedMail;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Creating and removing accounts. Used by the admin API and the admin web page.
 * There is no self-registration: only a superadmin calls this.
 */
class UserAccounts
{
    /** Length of the generated temporary password. */
    private const TEMPORARY_PASSWORD_LENGTH = 24;

    /**
     * Creates the account with a random temporary password (only its hash is stored) and emails
     * the password together with a link to set a new one. If the email cannot be sent, nothing is kept.
     */
    public function create(string $name, string $email): User
    {
        $temporaryPassword = Str::random(self::TEMPORARY_PASSWORD_LENGTH);

        return DB::transaction(function () use ($name, $email, $temporaryPassword): User {
            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                // The model's "hashed" cast stores only the hash.
                'password' => $temporaryPassword,
            ]);

            // The superadmin vouches for the address, so it counts as verified.
            $user->forceFill(['email_verified_at' => now()])->save();

            $token = Password::broker()->createToken($user);

            Mail::to($user->email)->send(new AccountCreatedMail(
                $user->name,
                $temporaryPassword,
                route('password.reset', ['token' => $token]),
            ));

            return $user;
        });
    }

    /**
     * Revokes the user's tokens and removes the account. Returns false, and changes nothing,
     * if this is the last superadmin.
     */
    public function remove(User $user): bool
    {
        return DB::transaction(function () use ($user): bool {
            if ($user->is_superadmin) {
                $superadmins = User::query()->where('is_superadmin', true)->lockForUpdate()->count();

                if ($superadmins <= 1) {
                    return false;
                }
            }

            $user->tokens()->delete();
            $user->delete();

            return true;
        });
    }
}
