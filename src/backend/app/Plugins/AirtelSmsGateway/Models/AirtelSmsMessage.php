<?php

namespace App\Plugins\AirtelSmsGateway\Models;

use App\Models\Base\BaseModel;
use App\Models\Message;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property      int          $id
 * @property      int          $message_id
 * @property      string|null  $provider_message_id the ID the SMSC assigned to the message
 * @property      Carbon|null  $created_at
 * @property      Carbon|null  $updated_at
 * @property-read Message|null $message
 */
class AirtelSmsMessage extends BaseModel {
    protected $table = 'airtel_sms_messages';

    /**
     * @return BelongsTo<Message, $this>
     */
    public function message(): BelongsTo {
        return $this->belongsTo(Message::class);
    }
}
