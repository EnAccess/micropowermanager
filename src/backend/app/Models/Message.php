<?php

namespace App\Models;

use App\Lib\IMessagingPluginProvider;
use App\Models\Address\Address;
use App\Models\Base\BaseModel;
use App\Services\MessagingGatewayResolver;
use Database\Factories\MessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * General purpose message exchanged with a customer or staff member.
 *
 * Serves as the channel-neutral log of every message MPM sends or receives, whichever
 * messaging plugin (SMS gateway, Viber, WhatsApp, …) carried it. Core owns this record and its
 * status; plugins keep their provider-specific details in their own tables.
 *
 * `direction` tells the two flows apart:
 * - Outgoing messages are created as stored, handed to the primary and then the secondary
 *   messaging plugin by MessageService::deliver(), and then move to sent, delivered or
 *   failed. A queued send that failed is retried once, five minutes later.
 * - Incoming messages are created as delivered by MessageService::receive(), and only
 *   for senders with a known address.
 *
 * `messaging_plugin_slug` records the plugin that sent or received the message, and
 * `messaging_provider` exposes that plugin's slug, name and channel to the UI.
 *
 * The `trigger()` method links the message to the record that caused it, e.g. the
 * Transaction a token confirmation was sent for, which keeps that confirmation from
 * being sent twice. The `providerMessage()` method links it to the plugin's record of
 * the latest accepted send, which holds the provider's message ID and status.
 *
 * @property      int                                                             $id
 * @property      string                                                          $receiver
 * @property      string|null                                                     $trigger_type
 * @property      int|null                                                        $trigger_id
 * @property      string                                                          $body
 * @property      int                                                             $status
 * @property      string|null                                                     $uuid
 * @property      int|null                                                        $sender_id
 * @property      Carbon|null                                                     $created_at
 * @property      Carbon|null                                                     $updated_at
 * @property      int                                                             $direction
 * @property      string|null                                                     $messaging_plugin_slug
 * @property      string|null                                                     $provider_message_type
 * @property      int|null                                                        $provider_message_id
 * @property      string|null                                                     $error_message
 * @property-read Address|null                                                    $address
 * @property-read Model|null                                                      $trigger
 * @property-read BaseProviderMessage|null                                        $providerMessage
 * @property-read array{slug: string, display_name: string, channel: string}|null $messaging_provider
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

    protected $appends = ['messaging_provider'];

    /**
     * @return MorphTo<Model, $this>
     */
    public function trigger(): MorphTo {
        return $this->morphTo();
    }

    /**
     * @return MorphTo<BaseProviderMessage, $this>
     */
    public function providerMessage(): MorphTo {
        /** @var MorphTo<BaseProviderMessage, $this> $relation */
        $relation = $this->morphTo();

        return $relation;
    }

    /**
     * Looked up among the installed plugins, active or not, so a message keeps its provider after the plugin is deactivated.
     *
     * @return array{slug: string, display_name: string, channel: string}|null
     */
    protected function getMessagingProviderAttribute(): ?array {
        $slug = $this->messaging_plugin_slug;
        $provider = $slug === null ? null : resolve(MessagingGatewayResolver::class)->messagingPlugins()[$slug] ?? null;

        if (!$provider instanceof IMessagingPluginProvider) {
            return null;
        }

        return ['slug' => $provider->slug(), 'display_name' => $provider->displayName(), 'channel' => $provider->messagingChannel()->value];
    }

    /**
     * @return BelongsTo<Address, $this>
     */
    public function address(): BelongsTo {
        return $this->belongsTo(Address::class, 'receiver', 'phone');
    }
}
