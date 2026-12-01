<?php

namespace App\Plugins\EgoSmsGateway\Models;

use App\Models\Base\BaseModel;
use App\Models\Message;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property      int          $id
 * @property      int          $message_id
 * @property      string|null  $follow_up_code
 * @property      Carbon|null  $created_at
 * @property      Carbon|null  $updated_at
 * @property-read Message|null $message
 */
class EgoSmsMessage extends BaseModel {
    protected $table = 'ego_sms_messages';

    /**
     * @return BelongsTo<Message, $this>
     */
    public function message(): BelongsTo {
        return $this->belongsTo(Message::class);
    }
}
