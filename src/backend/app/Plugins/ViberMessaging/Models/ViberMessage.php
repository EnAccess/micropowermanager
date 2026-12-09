<?php

namespace App\Plugins\ViberMessaging\Models;

use App\Models\BaseProviderMessage;
use Illuminate\Support\Carbon;

/**
 * @property int         $id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ViberMessage extends BaseProviderMessage {
    public const RELATION_NAME = 'viber_message';

    protected $table = 'viber_messages';
}
