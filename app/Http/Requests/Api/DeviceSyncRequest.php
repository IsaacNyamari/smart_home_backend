<?php

namespace App\Http\Requests\Api;

use App\Services\DeviceMessageValidator;

/**
 * The envelope of POST /api/device/sync (contract section 3). Malformed envelopes are a 422.
 * Individual messages are checked by DeviceMessageValidator and dropped one by one.
 */
class DeviceSyncRequest extends ApiRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'v' => ['required', DeviceMessageValidator::wholeNumber(), 'in:1'],
            'device_id' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{1,32}$/'],
            'firmware' => ['nullable', 'string', 'max:32'],
            'wait' => ['nullable', DeviceMessageValidator::wholeNumber(), 'min:0'],
            'messages' => ['present', 'array', 'max:'.config('cloud.sync_max_messages')],
        ];
    }
}
