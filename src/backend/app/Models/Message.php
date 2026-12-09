<?php

namespace App\Models;

use App\Models\Address\Address;
use App\Models\Base\BaseModel;
use Database\Factories\MessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property      int          $id
 * @property      string       $receiver
 * @property      string|null  $trigger_type
 * @property      int|null     $trigger_id
 * @property      string       $body
 * @property      int          $status
 * @property      string|null  $uuid
 * @property      int|null     $sender_id
 * @property      Carbon|null  $created_at
 * @property      Carbon|null  $updated_at
 * @property      int          $direction
 * @property      string|null  $messaging_plugin_slug
 * @property      string|null  $provider_message_type
 * @property      int|null     $provider_message_id
 * @property      string|null  $error_message
 * @property      int          $attempts
 * @property-read Address|null $address
 * @property-read Model|null   $trigger
 * @property-read Model|null   $providerMessage
 */
class Message extends BaseModel {
    /** @use HasFactory<MessageFactory> */
    use HasFactory;

    public const DIRECTION_INCOMING = 0;
    public const DIRECTION_OUTGOING = 1;

    public const STATUS_STORED = 0;
    public const STATUS_SENT = 1;
    public const STATUS_DELIVERED = 2;
    public const STATUS_FAILED = -1;

    /**
     * @return MorphTo<Model, $this>
     */
    public function trigger(): MorphTo {
        return $this->morphTo();
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function providerMessage(): MorphTo {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<Address, $this>
     */
    public function address(): BelongsTo {
        return $this->belongsTo(Address::class, 'receiver', 'phone');
    }
}
