<?php

namespace App\Plugins\AfricasTalking\Models;

use App\Models\Base\BaseModel;
use App\Models\Message;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Carbon;

/**
 * @property      int          $id
 * @property      string       $external_message_id
 * @property      string       $status
 * @property      int          $status_code
 * @property      Carbon|null  $created_at
 * @property      Carbon|null  $updated_at
 * @property-read Message|null $message
 */
class AfricasTalkingMessage extends BaseModel {
    public const RELATION_NAME = 'africas_talking_message';

    protected $table = 'africas_talking_messages';

    /**
     * @return MorphOne<Message, $this>
     */
    public function message(): MorphOne {
        return $this->morphOne(Message::class, 'provider_message');
    }
}
