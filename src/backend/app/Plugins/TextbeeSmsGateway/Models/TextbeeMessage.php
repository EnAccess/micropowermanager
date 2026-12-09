<?php

namespace App\Plugins\TextbeeSmsGateway\Models;

use App\Models\Base\BaseModel;
use App\Models\Message;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Carbon;

/**
 * @property      int          $id
 * @property      string       $external_message_id
 * @property      string       $status
 * @property      string|null  $created_at_textbee
 * @property      Carbon|null  $created_at
 * @property      Carbon|null  $updated_at
 * @property-read Message|null $message
 */
class TextbeeMessage extends BaseModel {
    public const RELATION_NAME = 'textbee_message';

    protected $table = 'textbee_messages';

    /**
     * @return MorphOne<Message, $this>
     */
    public function message(): MorphOne {
        return $this->morphOne(Message::class, 'provider_message');
    }
}
