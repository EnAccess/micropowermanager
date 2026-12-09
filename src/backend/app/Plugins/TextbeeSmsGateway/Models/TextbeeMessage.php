<?php

namespace App\Plugins\TextbeeSmsGateway\Models;

use App\Models\BaseProviderMessage;
use Illuminate\Support\Carbon;

/**
 * @property int         $id
 * @property string|null $created_at_textbee
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class TextbeeMessage extends BaseProviderMessage {
    public const RELATION_NAME = 'textbee_message';

    protected $table = 'textbee_messages';
}
