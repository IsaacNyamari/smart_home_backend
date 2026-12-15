<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\PasswordResetLinkMail;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use stdClass;

class PasswordController extends Controller
{
    /**
     * POST /api/password/forgot: always 202 {}. If the account exists, a reset link is emailed.
     */
    public function forgot(Request $request): JsonResponse
    {
        $email = $request->input('email');

        if (is_string($email) && $email !== '') {
            $user = User::query()->where('email', $email)->first();

            if ($user !== null) {
                $token = Password::broker()->createToken($user);

                Mail::to($user->email)->send(new PasswordResetLinkMail(
                    $user->name,
                    route('password.reset', ['token' => $token]),
                ));
            }
        }

        return response()->json(new stdClass, 202);
    }
}
