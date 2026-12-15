<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserAccounts;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Account management for superadmins. There is no self-registration.
 */
class AdminUserController extends Controller
{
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
     * POST /api/admin/users
     */
    public function store(StoreUserRequest $request, UserAccounts $accounts): JsonResponse
    {
        $email = $request->validated('email');

        if (User::query()->where('email', $email)->exists()) {
            return response()->json([
                'error' => 'EMAIL_TAKEN',
                'message' => 'A user with this email already exists.',
            ], 409);
        }

        $user = $accounts->create($request->validated('name'), $email);

        return response()->json([
            'user' => new UserResource($user),
        ], 201);
    }

    /**
     * DELETE /api/admin/users/{id}: revokes the user's tokens and removes the account.
     * The last superadmin cannot be removed.
     */
    public function destroy(int $id, UserAccounts $accounts): Response|JsonResponse
    {
        $user = User::query()->findOrFail($id);

        if (! $accounts->remove($user)) {
            return response()->json([
                'error' => 'LAST_SUPERADMIN',
                'message' => 'The last superadmin cannot be removed.',
            ], 409);
        }

        return response()->noContent();
    }
}
