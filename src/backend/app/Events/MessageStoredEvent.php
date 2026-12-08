<?php

namespace App\Events;

use App\Models\Message;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Dispatched by gateway callback controllers when an incoming message is received.
 *
 * Listeners react to inbound messages (e.g. transaction parsing, resend-information
 * replies, gateway-specific routing). The event carries the raw sender and body
 * so listeners can act even when the sender is not a known MPM customer.
 *
 * @property string       $sender  Raw sender phone number as reported by the gateway (not normalized).
 * @property string       $body    Body of the incoming message.
 * @property Message|null $message Persisted message record when the sender matches an MPM customer address; null otherwise.
 */
class MessageStoredEvent {
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public string $sender,
        public string $body,
        public ?Message $message = null,
    ) {}
}
