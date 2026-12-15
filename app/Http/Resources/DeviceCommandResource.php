<?php

namespace App\Http\Resources;

use App\Models\DeviceCommand;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A command as the ESP32 receives it: the command fields plus the server-generated id.
 *
 * @mixin DeviceCommand
 */
class DeviceCommandResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return ['id' => $this->resource->id] + $this->resource->command;
    }
}
