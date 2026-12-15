<?php

namespace App\Http\Middleware;

use App\Models\Device;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticates an ESP32 by its bearer device token (the server stores only its SHA-256 hash).
 * On success the device is put on the request as the "device" attribute.
 */
class AuthenticateDevice
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! is_string($token) || $token === '') {
            return $this->unauthorized();
        }

        $device = Device::query()
            ->where('token_hash', Device::hashToken($token))
            ->first();

        if ($device === null) {
            return $this->unauthorized();
        }

        if (strlen((string) $request->getContent()) > (int) config('cloud.sync_max_body_bytes')) {
            return response()->json([
                'error' => 'INVALID',
                'message' => 'The body is larger than '.config('cloud.sync_max_body_bytes').' bytes.',
            ], 422);
        }

        $request->attributes->set('device', $device);

        return $next($request);
    }

    private function unauthorized(): JsonResponse
    {
        return response()->json(['error' => 'UNAUTHORIZED'], 401);
    }
}
