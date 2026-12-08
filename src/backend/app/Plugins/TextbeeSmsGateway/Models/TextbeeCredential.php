<?php

namespace App\Plugins\TextbeeSmsGateway\Models;

use App\Models\Base\BaseModel;
use Illuminate\Support\Carbon;

/**
 * @property int                                                                                   $id
 * @property string|null                                                                           $api_key
 * @property string|null                                                                           $device_id
 * @property list<array{prefixes: list<string>, device_id: string, sim_slot_index: int|null}>|null $routes
 * @property string|null                                                                           $webhook_secret
 * @property Carbon|null                                                                           $created_at
 * @property Carbon|null                                                                           $updated_at
 */
class TextbeeCredential extends BaseModel {
    protected $table = 'textbee_credentials';

    protected function casts(): array {
        return [
            'routes' => 'array',
        ];
    }
}
