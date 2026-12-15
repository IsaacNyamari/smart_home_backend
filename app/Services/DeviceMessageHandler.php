<?php

namespace App\Services;

use App\Models\Device;

/**
 * Applies the messages a module sends in a sync: status snapshots, state events and command results.
 */
class DeviceMessageHandler
{
    public function __construct(private CommandQueue $queue) {}

    /**
     * Apply the validated messages in order. Changes to the device are made on the model;
     * the caller saves it.
     *
     * @param  list<array<string, mixed>>  $messages
     */
    public function apply(Device $device, array $messages): void
    {
        foreach ($messages as $message) {
            match ($message['type']) {
                'status' => $this->applyStatus($device, $message),
                'event' => $this->applyEvent($device, $message),
                'result' => $this->applyResult($device, $message),
            };
        }
    }

    /**
     * A full snapshot replaces the stored pins.
     *
     * @param  array<string, mixed>  $message
     */
    private function applyStatus(Device $device, array $message): void
    {
        $device->pins = array_map(fn (array $pin): array => $this->pinEntry($pin), $message['pins']);
        $device->status_at = now();

        if (isset($message['firmware'])) {
            $device->firmware = $message['firmware'];
        }
    }

    /**
     * A STATE_CHANGED event updates that GPIO's entry in the stored pins.
     *
     * @param  array<string, mixed>  $message
     */
    private function applyEvent(Device $device, array $message): void
    {
        $gpio = (int) $message['gpio'];
        $pins = $device->pins ?? [];

        foreach ($pins as $index => $pin) {
            if ((int) $pin['gpio'] === $gpio) {
                $pins[$index]['value'] = (int) $message['value'];

                $device->pins = $pins;

                return;
            }
        }

        $pins[] = [
            'gpio' => $gpio,
            'mode' => null,
            'value' => (int) $message['value'],
        ];

        $device->pins = $pins;
    }

    /**
     * A command answer: stored against the command when it belongs to this device.
     *
     * @param  array<string, mixed>  $message
     */
    private function applyResult(Device $device, array $message): void
    {
        $result = [
            'status' => $message['status'],
            'reply' => $message['reply'] ?? null,
        ];

        if ($message['status'] === 'error') {
            $result['error'] = [
                'code' => $message['error']['code'],
                'message' => $message['error']['message'],
            ];
        }

        $this->queue->recordResult($device, $message['id'], $result);
    }

    /**
     * Keep only the fields the server stores for a pin.
     *
     * @param  array<string, mixed>  $pin
     * @return array{gpio: int, mode: string|null, value: int}
     */
    private function pinEntry(array $pin): array
    {
        return [
            'gpio' => (int) $pin['gpio'],
            'mode' => isset($pin['mode']) ? (string) $pin['mode'] : null,
            'value' => (int) $pin['value'],
        ];
    }
}
