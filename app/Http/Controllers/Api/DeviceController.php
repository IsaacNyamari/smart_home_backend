<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreDeviceRequest;
use App\Http\Resources\DeviceResource;
use App\Models\Device;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DeviceController extends Controller
{
    /**
     * GET /api/devices
     */
    public function index(Request $request): JsonResponse
    {
        $devices = Device::query()
            ->ownedBy($request->user())
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return response()->json([
            'devices' => DeviceResource::collection($devices),
        ]);
    }

    /**
     * POST /api/devices: registers a module and returns its device token, once.
     */
    public function store(StoreDeviceRequest $request): JsonResponse
    {
        $user = $request->user();
        $deviceId = $request->validated('device_id');

        $exists = Device::query()
            ->ownedBy($user)
            ->where('device_id', $deviceId)
            ->exists();

        if ($exists) {
            return response()->json([
                'error' => 'DEVICE_EXISTS',
                'message' => 'You already have a device with this device_id.',
            ], 409);
        }

        $token = Device::generateToken();

        $device = Device::query()->create([
            'user_id' => $user->getKey(),
            'device_id' => $deviceId,
            'name' => $request->validated('name'),
            'token_hash' => Device::hashToken($token),
        ]);

        return response()->json([
            'device' => new DeviceResource($device),
            'device_token' => $token,
        ], 201);
    }

    /**
     * GET /api/devices/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $device = $this->ownedDevice($request, $id);

        return response()->json([
            'device' => new DeviceResource($device),
        ]);
    }

    /**
     * POST /api/devices/{id}/token: issues a new token; the old one stops working at once.
     */
    public function rotateToken(Request $request, int $id): JsonResponse
    {
        $device = $this->ownedDevice($request, $id);

        $token = Device::generateToken();
        $device->forceFill(['token_hash' => Device::hashToken($token)])->save();

        return response()->json([
            'device_token' => $token,
        ]);
    }

    /**
     * DELETE /api/devices/{id}
     */
    public function destroy(Request $request, int $id): Response
    {
        $this->ownedDevice($request, $id)->delete();

        return response()->noContent();
    }

    /**
     * The device, but only if the signed-in user owns it. Otherwise a 404 (the device is not visible to them).
     */
    private function ownedDevice(Request $request, int $id): Device
    {
        return Device::query()
            ->ownedBy($request->user())
            ->findOrFail($id);
    }
}
