<?php

namespace App\Services;

use App\Events\MessageReceivedEvent;
use App\Exceptions\MessageNotSentException;
use App\Exceptions\MessageSenderNotExtendedException;
use App\Exceptions\MessageTypeNotFoundException;
use App\Exceptions\MessagingGatewayNotConfiguredException;
use App\Jobs\MessageProcessor;
use App\Messaging\MessageTypes;
use App\Messaging\Senders\MessageConfigs;
use App\Messaging\Senders\MessageSender;
use App\Models\Address\Address;
use App\Models\Message;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MessageService {
    /** Gateway errors are shown verbatim in the UI; cap them so one runaway message cannot dominate the row. */
    private const int ERROR_MESSAGE_MAX_LENGTH = 1000;

    public function __construct(
        private Message $message,
        private MessagingGatewayResolver $messagingGatewayResolver,
        private AddressesService $addressesService,
        private TicketCommentService $ticketCommentService,
    ) {}

    /**
     * Delivers during the request so the operator sees the provider's answer.
     *
     * @param array<string, mixed> $messageData
     *
     * @throws MessagingGatewayNotConfiguredException
     * @throws MessageNotSentException
     */
    public function createAndSend(array $messageData): Message {
        $data = [
            'message' => $messageData['body'],
            'phone' => $messageData['receiver'],
        ];
        $message = $this->prepare($data, MessageTypes::MANUAL, MessageConfigs::class, $this->create($messageData));

        try {
            $this->deliver($message);
        } catch (MessagingGatewayNotConfiguredException|MessageNotSentException $exception) {
            $this->markFailed($message, $exception);

            throw $exception;
        }

        return $message;
    }

    /**
     * @param array<string, mixed> $messageData
     */
    public function create(array $messageData): Message {
        return $this->message->newQuery()->create($messageData);
    }

    /**
     * @param array<string, mixed>|object $data
     * @param class-string                $messageConfigs
     * @param Message|null                $message        row the caller already persisted; created here when absent
     */
    public function send(array|object $data, int $messageType, string $messageConfigs, ?Message $message = null): void {
        dispatch(new MessageProcessor($this->prepare($data, $messageType, $messageConfigs, $message)));
    }

    /**
     * Hands the message to the primary messaging plugin and, if that one fails, to the secondary.
     *
     * @throws MessagingGatewayNotConfiguredException
     * @throws MessageNotSentException
     */
    public function deliver(Message $message): void {
        $messagingPlugins = $this->messagingGatewayResolver->messagingGateways();

        if ($messagingPlugins === []) {
            throw new MessagingGatewayNotConfiguredException();
        }

        $failureReasons = [];
        foreach ($messagingPlugins as $messagingPlugin) {
            try {
                resolve($messagingPlugin->messagingGateway())->send($message);
            } catch (\Throwable $exception) {
                $failureReasons[] = "{$messagingPlugin->displayName()}: {$exception->getMessage()}";

                continue;
            }

            $this->markSent($message, $messagingPlugin->slug());

            if ($failureReasons !== []) {
                Log::warning('Message sent through the secondary messaging provider.', [
                    'message_id' => $message->getKey(),
                    'reason' => implode('; ', $failureReasons),
                ]);
            }

            return;
        }

        throw new MessageNotSentException(implode('; ', $failureReasons));
    }

    /**
     * Entry point for every message a customer or staff member sends to MPM, whichever
     * plugin received it. Only senders with a known address are logged; the event still
     * fires for the others so listeners like payment parsing can act on them.
     */
    public function receive(string $sender, string $body, ?string $messagingPluginSlug): ?Message {
        $address = $this->addressesService->getAddressByPhoneNumber(str_replace(' ', '', $sender));

        if (!$address instanceof Address) {
            event(new MessageReceivedEvent($sender, $body));

            return null;
        }

        $incomingMessage = $this->create([
            'receiver' => $address->phone,
            'body' => $body,
            'sender_id' => $address->owner?->getKey(),
            'messaging_plugin_slug' => $messagingPluginSlug,
            'direction' => Message::DIRECTION_INCOMING,
            'status' => Message::STATUS_DELIVERED,
        ]);

        if (strtolower(explode(' ', $body)[0]) === 'ticket') {
            $this->ticketCommentService->storeComment($address->phone, $body);
        } else {
            event(new MessageReceivedEvent($sender, $body, $incomingMessage));
        }

        return $incomingMessage;
    }

    /**
     * Record that the gateway accepted the message. Delivery to the handset is a
     * separate, later signal that only some gateways report back.
     */
    public function markSent(Message $message, string $messagingPluginSlug): void {
        $this->message->newQuery()->whereKey($message->getKey())->update([
            'status' => Message::STATUS_SENT,
            'messaging_plugin_slug' => $messagingPluginSlug,
            'error_message' => null,
        ]);
        $message->refresh();
    }

    public function markFailed(Message $message, \Throwable $exception): void {
        $this->message->newQuery()->whereKey($message->getKey())->update([
            'status' => Message::STATUS_FAILED,
            'error_message' => Str::limit($exception->getMessage(), self::ERROR_MESSAGE_MAX_LENGTH),
        ]);
        $message->refresh();
    }

    public function markDelivered(Message $message): void {
        $message->update(['status' => Message::STATUS_DELIVERED]);
    }

    /**
     * The provider accepted the message but reported later that it never arrived.
     */
    public function markDeliveryFailed(Message $message, string $reason): void {
        $message->update([
            'status' => Message::STATUS_FAILED,
            'error_message' => Str::limit($reason, self::ERROR_MESSAGE_MAX_LENGTH),
        ]);
    }

    /**
     * @param array<string, mixed>|object $data
     * @param class-string                $messageConfigs
     * @param Message|null                $message        row the caller already persisted; created here when absent
     */
    private function prepare(array|object $data, int $messageType, string $messageConfigs, ?Message $message): Message {
        try {
            $sender = $this->getSender($data, $messageType, $messageConfigs);
            $receiver = $sender->getReceiver();
            $sender->validateReferences();

            return $this->resolveMessageRecord($sender, $message, Str::uuid()->toString(), $receiver);
        } catch (MessageTypeNotFoundException|MessageSenderNotExtendedException $exception) {
            Log::error('Message send failed.', ['message : ' => $exception->getMessage()]);

            throw $exception;
        }
    }

    /**
     * @param array<string, mixed>|object $data
     * @param class-string                $messageConfigs
     */
    private function getSender(array|object $data, int $messageType, string $messageConfigs): MessageSender {
        $configs = resolve($messageConfigs);

        if (!array_key_exists($messageType, $configs->messageTypes)) {
            throw new MessageTypeNotFoundException('MessageType could not resolve.');
        }

        $bodyService = resolve($configs->servicePath);
        $reflection = new \ReflectionClass($configs->messageTypes[$messageType]);

        if (!$reflection->isSubclassOf(MessageSender::class)) {
            throw new MessageSenderNotExtendedException('MessageSender has not been extended.');
        }

        return $reflection->newInstanceArgs([
            $data,
            $bodyService,
            $configs->bodyParsersPath,
        ]);
    }

    private function resolveMessageRecord(MessageSender $sender, ?Message $message, string $uuid, string $receiver): Message {
        if ($message instanceof Message) {
            $message->update([
                'uuid' => $uuid,
                'receiver' => $receiver,
                'messaging_plugin_slug' => null,
            ]);

            return $message;
        }

        $attributes = [
            'uuid' => $uuid,
            'body' => $sender->body,
            'receiver' => $receiver,
            'messaging_plugin_slug' => null,
            'status' => Message::STATUS_STORED,
            'direction' => Message::DIRECTION_OUTGOING,
        ];
        $trigger = $sender->getTriggerModel();
        if ($trigger instanceof Model) {
            $attributes['trigger_type'] = $trigger->getMorphClass();
            $attributes['trigger_id'] = $trigger->getKey();
        }

        return $this->message->newQuery()->create($attributes);
    }
}
