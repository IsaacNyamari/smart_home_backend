<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreDeviceCommandRequest;
use App\Models\Device;
use App\Services\CommandQueue;
use Illuminate\Http\JsonResponse;
use stdClass;

class DeviceCommandController extends Controller
{
    /**
     * POST /api/devices/{id}/commands: queues a command and waits for the module's answer.
     */
    public function store(StoreDeviceCommandRequest $request, CommandQueue $queue, int $id): JsonResponse
    {
        /** @var Device $device */
        $device = Device::query()
            ->ownedBy($request->user())
            ->findOrFail($id);

        if (! $device->isOnline()) {
            return response()->json(['error' => 'DEVICE_OFFLINE'], 409);
        }

        $command = $queue->enqueue($device, $request->command());

        $result = $queue->awaitResult($command, (float) config('cloud.app_result_wait_seconds'));

        if ($result === null) {
            return response()->json(['error' => 'TIMEOUT'], 504);
        }

        return response()->json($this->responseBody($result));
    }

    /**
     * The contract's answer for a module result: success with its reply, or error with its code.
     *
     * @param  array<string, mixed>  $result
     * @return array<string, mixed>
     */
    private function responseBody(array $result): array
    {
        if (($result['status'] ?? null) === 'error') {
            return [
                'status' => 'error',
                'error' => $result['error'] ?? ['code' => 'ERROR', 'message' => 'The module reported an error.'],
            ];
        }

        return [
            'status' => 'success',
            'reply' => empty($result['reply']) ? new stdClass : $result['reply'],
        ];
    }
}
