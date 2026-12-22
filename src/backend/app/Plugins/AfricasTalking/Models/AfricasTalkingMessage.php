<?php

namespace App\Plugins\AfricasTalking\Models;

use App\Models\BaseProviderMessage;
use Illuminate\Support\Carbon;

/**
 * @property int         $id
 * @property int         $status_code
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class AfricasTalkingMessage extends BaseProviderMessage {
    public const RELATION_NAME = 'africas_talking_message';

    protected $table = 'africas_talking_messages';
}
