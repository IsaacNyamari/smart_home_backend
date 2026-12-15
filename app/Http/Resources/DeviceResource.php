<?php

namespace App\Http\Resources;

use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Device
 */
class DeviceResource extends JsonResource
{
    /**
     * The Device object from contract section 4. The token hash is never included.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'device_id' => $this->resource->device_id,
            'name' => $this->resource->name,
            'online' => $this->resource->isOnline(),
            'firmware' => $this->resource->firmware,
            'last_seen_at' => $this->resource->last_seen_at?->utc()->format('Y-m-d\TH:i:s\Z'),
            'pins' => $this->resource->pins ?? [],
        ];
    }
}
