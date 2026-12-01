<?php

namespace App\Plugins\TextbeeSmsGateway\Models;

use App\Models\Base\BaseModel;
use App\Models\Message;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property      int          $id
 * @property      int          $message_id
 * @property      string       $provider_message_id
 * @property      string       $status
 * @property      string|null  $created_at_textbee
 * @property      Carbon|null  $created_at
 * @property      Carbon|null  $updated_at
 * @property-read Message|null $message
 */
class TextbeeMessage extends BaseModel {
    protected $table = 'textbee_messages';

    /**
     * @return BelongsTo<Message, $this>
     */
    public function message(): BelongsTo {
        return $this->belongsTo(Message::class);
    }
}
