<?php

namespace App\Plugins\AirtelSmsGateway\Models;

use App\Models\Base\BaseModel;
use App\Models\Message;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Carbon;

/**
 * @property      int          $id
 * @property      string|null  $external_message_id the ID the SMSC assigned to the message
 * @property      Carbon|null  $created_at
 * @property      Carbon|null  $updated_at
 * @property-read Message|null $message
 */
class AirtelSmsMessage extends BaseModel {
    public const RELATION_NAME = 'airtel_sms_message';

    protected $table = 'airtel_sms_messages';

    /**
     * @return MorphOne<Message, $this>
     */
    public function message(): MorphOne {
        return $this->morphOne(Message::class, 'provider_message');
    }
}
