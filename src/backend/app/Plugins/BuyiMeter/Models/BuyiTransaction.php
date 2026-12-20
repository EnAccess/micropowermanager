<?php

namespace App\Plugins\BuyiMeter\Models;

use App\Models\Transaction\BaseManufacturerTransaction;
use Illuminate\Support\Carbon;

/**
 * @property int         $id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class BuyiTransaction extends BaseManufacturerTransaction {
    public const string RELATION_NAME = 'buyi_transaction';

    protected $table = 'buyi_transactions';
}
