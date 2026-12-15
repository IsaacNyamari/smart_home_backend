<?php

namespace App\Http\Requests\Api;

class StoreDeviceRequest extends ApiRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'device_id' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{1,32}$/'],
            'name' => ['required', 'string', 'max:100'],
        ];
    }
}
