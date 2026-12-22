<?php

namespace App\Plugins\OpenPaygoVending\Http\Resources;

use App\Models\Device;
use App\Models\Meter\Meter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Device
 */
class OpenPaygoManagedDeviceResource extends JsonResource {
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array {
        $unit = $this->resource->device;
        $configuration = $this->resource->getRelation('openPaygoConfiguration');

        return [
            'id' => $this->id,
            'serial_number' => $this->device_serial,
            'device_type' => $this->device_type,
            // The id of the solar home system or e-bike itself, which its detail page is addressed by.
            'unit_id' => $this->device_id,
            'owner' => $this->person === null ? null : trim("{$this->person->name} {$this->person->surname}"),
            'appliance' => $unit instanceof Meter ? null : $unit?->appliance?->name,
            'manufacturer' => $unit?->manufacturer?->name,
            'manufacturer_mapping_status' => $this->manufacturer_mapping_status,
            'starting_code' => $configuration?->starting_code,
            'token_count' => $configuration?->next_counter,
            'time_divider' => $configuration?->time_divider,
        ];
    }
}
