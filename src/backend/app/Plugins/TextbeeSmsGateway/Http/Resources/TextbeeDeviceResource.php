<?php

namespace App\Plugins\TextbeeSmsGateway\Http\Resources;

use App\Plugins\TextbeeSmsGateway\DTO\TextbeeDevice;
use App\Plugins\TextbeeSmsGateway\DTO\TextbeeSim;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TextbeeDevice
 */
class TextbeeDeviceResource extends JsonResource {
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'model' => $this->model,
            'enabled' => $this->enabled,
            'is_default' => $this->isDefault,
            'last_heartbeat' => $this->lastHeartbeat,
            'sims' => array_map(static fn (TextbeeSim $sim): array => [
                'slot_index' => $sim->slotIndex,
                'carrier_name' => $sim->carrierName,
                'display_name' => $sim->displayName,
            ], $this->sims),
        ];
    }
}
