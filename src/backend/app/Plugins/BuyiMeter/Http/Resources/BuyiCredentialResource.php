<?php

namespace App\Plugins\BuyiMeter\Http\Resources;

use App\Plugins\BuyiMeter\Models\BuyiCredential;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin BuyiCredential
 */
class BuyiCredentialResource extends JsonResource {
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array {
        return [
            'id' => $this->id,
            'api_url' => $this->api_url,
            'secret_key' => $this->secret_key,
            'sgc' => $this->sgc,
            'ti' => $this->ti,
            'krn' => $this->krn,
        ];
    }
}
