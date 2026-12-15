<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Validator;

/**
 * Checks one message from a device sync. A message that fails is dropped on its own;
 * it never fails the whole sync.
 */
class DeviceMessageValidator
{
    /** @var list<string> */
    public const TYPES = ['status', 'event', 'result'];

    /**
     * @return array{message: array<string, mixed>, dropped_pins: int}|array{reason: string}
     */
    public static function check(mixed $raw, int $maxBytes): array
    {
        if (! is_array($raw)) {
            return ['reason' => 'message is not an object'];
        }

        $encoded = json_encode($raw);

        if ($encoded === false || strlen($encoded) > $maxBytes) {
            return ['reason' => "message is larger than {$maxBytes} bytes"];
        }

        $type = $raw['type'] ?? null;

        if (! is_string($type) || ! in_array($type, self::TYPES, true)) {
            return ['reason' => 'unknown message type'];
        }

        $validator = Validator::make($raw, self::rules($type));

        if ($validator->fails()) {
            return ['reason' => $validator->errors()->first()];
        }

        if ($type !== 'status') {
            return ['message' => $raw, 'dropped_pins' => 0];
        }

        // A status snapshot keeps its valid pins. A pin that is not a whole number is left out.
        $pins = [];
        $dropped = 0;

        foreach ($raw['pins'] as $pin) {
            $pinValidator = is_array($pin) ? Validator::make($pin, self::pinRules()) : null;

            if ($pinValidator === null || $pinValidator->fails()) {
                $dropped++;

                continue;
            }

            $pins[] = [
                'gpio' => (int) $pin['gpio'],
                'mode' => isset($pin['mode']) ? (string) $pin['mode'] : null,
                'value' => (int) $pin['value'],
            ];
        }

        $raw['pins'] = $pins;

        return ['message' => $raw, 'dropped_pins' => $dropped];
    }

    /**
     * @return array<string, list<mixed>>
     */
    private static function rules(string $type): array
    {
        $common = [
            'type' => ['required', 'string', 'in:'.implode(',', self::TYPES)],
            'v' => ['nullable', self::wholeNumber(), 'in:1'],
            'device_id' => ['nullable', 'string', 'max:32'],
        ];

        $specific = match ($type) {
            'status' => [
                'firmware' => ['nullable', 'string', 'max:32'],
                'uptime_s' => ['nullable', self::wholeNumber(), 'min:0'],
                'pins' => ['required', 'array', 'max:64'],
            ],
            'event' => [
                'event' => ['required', 'string', 'in:STATE_CHANGED'],
                'gpio' => ['required', self::wholeNumber(), 'between:0,255'],
                'value' => ['required', self::wholeNumber()],
            ],
            'result' => [
                'id' => ['required', 'string', 'uuid'],
                'status' => ['required', 'string', 'in:success,error'],
                'reply' => ['nullable', 'array'],
                'error' => ['required_if:status,error', 'array'],
                'error.code' => ['required_if:status,error', 'string', 'max:32'],
                'error.message' => ['nullable', 'string', 'max:200'],
            ],
            default => [],
        };

        return array_merge($common, $specific);
    }

    /**
     * @return array<string, list<mixed>>
     */
    private static function pinRules(): array
    {
        return [
            'gpio' => ['required', self::wholeNumber(), 'between:0,255'],
            'mode' => ['nullable', 'string', 'max:16'],
            'value' => ['required', self::wholeNumber()],
        ];
    }

    /**
     * Accepts an int, or a float with no fraction (cJSON prints whole numbers without a decimal point).
     */
    public static function wholeNumber(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            $isWhole = is_int($value)
                || (is_float($value) && is_finite($value) && floor($value) === $value);

            if (! $isWhole) {
                $fail("The {$attribute} must be a whole number.");
            }
        };
    }
}
