<?php

namespace App\Plugins\EgoSmsGateway\Models;

use App\Models\Base\BaseModel;
use App\Models\Message;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Carbon;

/**
 * @property      int          $id
 * @property      string|null  $follow_up_code
 * @property      Carbon|null  $created_at
 * @property      Carbon|null  $updated_at
 * @property-read Message|null $message
 */
class EgoSmsMessage extends BaseModel {
    public const RELATION_NAME = 'ego_sms_message';

    protected $table = 'ego_sms_messages';

    /**
     * @return MorphOne<Message, $this>
     */
    public function message(): MorphOne {
        return $this->morphOne(Message::class, 'provider_message');
    }
}
