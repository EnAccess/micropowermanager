<?php

namespace App\Plugins\EgoSmsGateway\Models;

use App\Models\BaseProviderMessage;
use Illuminate\Support\Carbon;

/**
 * @property int         $id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class EgoSmsMessage extends BaseProviderMessage {
    public const RELATION_NAME = 'ego_sms_message';

    protected $table = 'ego_sms_messages';
}
