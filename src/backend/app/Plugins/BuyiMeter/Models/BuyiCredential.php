<?php

namespace App\Plugins\BuyiMeter\Models;

use App\Models\Base\BaseModel;
use Illuminate\Support\Carbon;

/**
 * @property int         $id
 * @property string|null $api_url
 * @property string|null $secret_key AES-128 key as 32 hexadecimal characters
 * @property int|null    $sgc        STS supply group code
 * @property int|null    $ti         STS tariff index
 * @property int|null    $krn        STS key revision number
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class BuyiCredential extends BaseModel {
    protected $table = 'buyi_api_credentials';

    protected function casts(): array {
        return [
            'sgc' => 'integer',
            'ti' => 'integer',
            'krn' => 'integer',
        ];
    }
}
