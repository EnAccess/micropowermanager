<?php

namespace App\Plugins\ViberMessaging\Models;

use App\Models\Base\BaseModel;
use App\Models\Message;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Carbon;

/**
 * @property      int          $id
 * @property      Carbon|null  $created_at
 * @property      Carbon|null  $updated_at
 * @property-read Message|null $message
 */
class ViberMessage extends BaseModel {
    public const RELATION_NAME = 'viber_message';

    protected $table = 'viber_messages';

    /**
     * @return MorphOne<Message, $this>
     */
    public function message(): MorphOne {
        return $this->morphOne(Message::class, 'provider_message');
    }
}
