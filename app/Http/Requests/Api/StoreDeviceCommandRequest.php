<?php

namespace App\Http\Requests\Api;

use App\Models\DeviceCommand;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\Validator;

class StoreDeviceCommandRequest extends ApiRequest
{
    /** Fields the server adds itself; the app must not send them, and any it sends are dropped. */
    private const SERVER_FIELDS = ['v', 'id', 'seq', 'device_id', 'mac'];

    /** Limits on the command's own fields (the firmware checks their values). */
    private const MAX_FIELDS = 16;

    private const MAX_STRING_LENGTH = 64;

    protected function prepareForValidation(): void
    {
        $command = $this->input('command');

        if (is_array($command)) {
            $this->merge(['command' => Arr::except($command, self::SERVER_FIELDS)]);
        }
    }

    /**
     * @return array<string, list<string|In>>
     */
    public function rules(): array
    {
        return [
            'command' => ['required', 'array'],
            'command.command' => ['required', 'string', Rule::in(DeviceCommand::ALLOWED)],
        ];
    }

    /**
     * Checks the command's other fields: names, single values, and size limits.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $command = $this->input('command');

            if (! is_array($command)) {
                return;
            }

            if (count($command) > self::MAX_FIELDS) {
                $validator->errors()->add('command', 'The command has too many fields.');

                return;
            }

            foreach ($command as $key => $value) {
                if ($key === 'command') {
                    continue;
                }

                if (! is_string($key) || preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,31}$/', $key) !== 1) {
                    $validator->errors()->add('command', 'A command field name is not valid.');

                    continue;
                }

                if (is_array($value) || is_object($value)) {
                    $validator->errors()->add("command.$key", 'A command field must be a single value.');

                    continue;
                }

                if (is_string($value) && mb_strlen($value) > self::MAX_STRING_LENGTH) {
                    $validator->errors()->add("command.$key", 'A command text value is too long.');
                }
            }
        });
    }

    /**
     * The command as it is queued: the fields the app sent, without the server-added ones.
     *
     * @return array<string, mixed>
     */
    public function command(): array
    {
        // validated() keeps only the keys that have rules, which would drop every
        // parameter (gpio, mode, ...). The fields were checked in withValidator();
        // prepareForValidation() already removed the server's own fields.
        /** @var array<string, mixed> $command */
        $command = $this->input('command');

        return $command;
    }
}
