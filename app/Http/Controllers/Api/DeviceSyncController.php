<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\DeviceSyncRequest;
use App\Http\Resources\DeviceCommandResource;
use App\Models\Device;
use App\Models\DeviceCommand;
use App\Services\CommandQueue;
use App\Services\DeviceMessageHandler;
use App\Services\DeviceMessageValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * POST /api/device/sync: the ESP32's long-poll. Records its messages, then holds the request
 * open for up to "wait" seconds and returns any commands queued for it.
 */
class DeviceSyncController extends Controller
{
    public function __invoke(
        DeviceSyncRequest $request,
        CommandQueue $queue,
        DeviceMessageHandler $handler,
    ): JsonResponse {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        if ($request->input('device_id') !== $device->device_id) {
            return response()->json(['error' => 'DEVICE_MISMATCH'], 403);
        }

        $device->last_seen_at = now();

        if ($request->filled('firmware')) {
            $device->firmware = $request->string('firmware')->toString();
        }

        $messages = $this->acceptedMessages($device, $request->input('messages'));

        DB::transaction(function () use ($device, $handler, $messages): void {
            $handler->apply($device, $messages);
            $device->save();
        });

        $wait = min(
            max(0, (int) $request->input('wait', 0)),
            (int) config('cloud.sync_max_wait_seconds'),
        );

        $commands = $this->longPoll($device, $queue, $wait);

        return response()->json([
            'commands' => DeviceCommandResource::collection($commands),
        ]);
    }

    /**
     * Keeps the messages that pass checking. Each message that fails is dropped on its own,
     * logged with the device_id and type, and counted; the rest of the sync goes ahead.
     *
     * @param  array<int|string, mixed>  $raw
     * @return list<array<string, mixed>>
     */
    private function acceptedMessages(Device $device, array $raw): array
    {
        $maxBytes = (int) config('cloud.sync_max_message_bytes');
        $accepted = [];
        $dropped = 0;

        foreach ($raw as $index => $message) {
            $result = DeviceMessageValidator::check($message, $maxBytes);

            if (! isset($result['message'])) {
                $dropped++;

                Log::warning('Dropped invalid device message', [
                    'device_id' => $device->device_id,
                    'type' => is_array($message) && is_string($message['type'] ?? null) ? $message['type'] : null,
                    'index' => $index,
                    'reason' => $result['reason'],
                ]);

                continue;
            }

            if ($result['dropped_pins'] > 0) {
                $dropped += $result['dropped_pins'];

                Log::warning('Dropped invalid pin entries in device status', [
                    'device_id' => $device->device_id,
                    'index' => $index,
                    'count' => $result['dropped_pins'],
                ]);
            }

            $accepted[] = $result['message'];
        }

        if ($dropped > 0) {
            Log::warning('Device sync dropped invalid items', [
                'device_id' => $device->device_id,
                'dropped' => $dropped,
            ]);
        }

        return $accepted;
    }

    /**
     * Hand out queued commands now, or keep checking every few hundred milliseconds for up to $seconds.
     *
     * @return Collection<int, DeviceCommand>
     */
    private function longPoll(Device $device, CommandQueue $queue, int $seconds): Collection
    {
        $deadline = microtime(true) + $seconds;
        $limit = (int) config('cloud.sync_max_commands');
        $interval = (int) config('cloud.poll_interval_milliseconds') * 1000;

        while (true) {
            $commands = $queue->claim($device, $limit);

            if ($commands->isNotEmpty()) {
                return $commands;
            }

            $remaining = ($deadline - microtime(true)) * 1000000;

            if ($remaining <= 0) {
                return $commands;
            }

            usleep((int) min($interval, $remaining));
        }
    }
}
