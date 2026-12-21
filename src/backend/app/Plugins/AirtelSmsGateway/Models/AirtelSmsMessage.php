<?php

namespace App\Plugins\AirtelSmsGateway\Models;

use App\Models\BaseProviderMessage;
use Illuminate\Support\Carbon;

/**
 * @property int         $id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class AirtelSmsMessage extends BaseProviderMessage {
    public const RELATION_NAME = 'airtel_sms_message';

    protected $table = 'airtel_sms_messages';
}
