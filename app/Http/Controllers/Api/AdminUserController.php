<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreUserRequest;
use App\Http\Resources\UserResource;
use App\Mail\AccountCreatedMail;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Account management for superadmins. There is no self-registration.
 */
class AdminUserController extends Controller
{
    /** Length of the generated temporary password. */
    private const TEMPORARY_PASSWORD_LENGTH = 24;

    /**
     * GET /api/admin/users
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'users' => UserResource::collection(User::query()->orderBy('email')->get()),
        ]);
    }

    /**
     * POST /api/admin/users: creates the account, stores only the hash of a temporary password,
     * and emails the password together with a link to set a new one.
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $email = $request->validated('email');

        if (User::query()->where('email', $email)->exists()) {
            return response()->json([
                'error' => 'EMAIL_TAKEN',
                'message' => 'A user with this email already exists.',
            ], 409);
        }

        $temporaryPassword = Str::random(self::TEMPORARY_PASSWORD_LENGTH);

        $user = DB::transaction(function () use ($request, $email, $temporaryPassword): User {
            $user = User::query()->create([
                'name' => $request->validated('name'),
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

        return response()->json([
            'user' => new UserResource($user),
        ], 201);
    }

    /**
     * DELETE /api/admin/users/{id}: revokes the user's tokens and removes the account.
     * The last superadmin cannot be removed.
     */
    public function destroy(int $id): Response|JsonResponse
    {
        $user = User::query()->findOrFail($id);

        $lastSuperadmin = DB::transaction(function () use ($user): bool {
            if ($user->is_superadmin) {
                $count = User::query()->where('is_superadmin', true)->lockForUpdate()->count();

                if ($count <= 1) {
                    return true;
                }
            }

            $user->tokens()->delete();
            $user->delete();

            return false;
        });

        if ($lastSuperadmin) {
            return response()->json([
                'error' => 'LAST_SUPERADMIN',
                'message' => 'The last superadmin cannot be removed.',
            ], 409);
        }

        return response()->noContent();
    }
}
