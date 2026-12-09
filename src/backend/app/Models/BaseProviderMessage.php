<?php

namespace App\Models;

use App\Models\Base\BaseModel;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Base class for the record a messaging plugin keeps of each send it hands to its provider.
 *
 * Every plugin stores the provider's ID for the message and the provider's own status
 * wording, so core can read both through Message::providerMessage() without knowing which
 * plugin sent the message.
 *
 * @property      string|null  $external_message_id
 * @property      string       $external_status
 * @property-read Message|null $message
 */
abstract class BaseProviderMessage extends BaseModel {
    /**
     * @return MorphOne<Message, $this>
     */
    public function message(): MorphOne {
        return $this->morphOne(Message::class, 'provider_message');
    }
}
