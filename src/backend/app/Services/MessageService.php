<?php

namespace App\Services;

use App\Enums\MessageChannel;
use App\Exceptions\MessageSenderNotExtendedException;
use App\Exceptions\MessageTypeNotFoundException;
use App\Exceptions\NoActiveSmsProviderException;
use App\Jobs\MessageProcessor;
use App\Messaging\MessageTypes;
use App\Messaging\Senders\MessageConfigs;
use App\Messaging\Senders\MessageSender;
use App\Models\Message;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MessageService {
    public const TICKET = 1;
    public const FEEDBACK = 2;

    /** Gateway errors are shown verbatim in the UI; cap them so one runaway message cannot dominate the row. */
    private const int ERROR_MESSAGE_MAX_LENGTH = 1000;

    public function __construct(
        private Message $message,
    ) {}

    public function checkMessageType(string $message): int {
        $wordsInMessage = explode(' ', $message);
        $firstWord = $wordsInMessage[0];

        return match (strtolower($firstWord)) {
            'ticket' => self::TICKET,
            default => self::FEEDBACK,
        };
    }

    /**
     * @param array<string, mixed> $messageData
     */
    public function createAndSend(array $messageData): Message {
        $message = $this->create($messageData);

        $data = [
            'message' => $messageData['body'],
            'phone' => $messageData['receiver'],
        ];
        $this->send($data, MessageTypes::MANUAL, MessageConfigs::class, $message);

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
        $uuid = Str::uuid()->toString();

        try {
            $sender = $this->getSender($data, $messageType, $messageConfigs);
            $receiver = $sender->getReceiver();
            $sender->validateReferences();

            $sender->setMessage($this->resolveMessageRecord($sender, $message, $uuid, $receiver));
            dispatch(new MessageProcessor($sender));
        } catch (
            MessageTypeNotFoundException|
            MessageSenderNotExtendedException|
            NoActiveSmsProviderException $exception) {
                Log::error('Message send failed.', ['message : ' => $exception->getMessage()]);

                throw $exception;
            }
    }

    /**
     * Record that the gateway accepted the message. Delivery to the handset is a
     * separate, later signal that only some gateways report back.
     */
    public function markSent(Message $message, string $messagingPluginSlug, MessageChannel $channel): void {
        $this->message->newQuery()->whereKey($message->getKey())->update([
            'status' => Message::STATUS_SENT,
            'messaging_plugin_slug' => $messagingPluginSlug,
            'channel' => $channel,
            'error_message' => null,
            'attempts' => DB::raw('attempts + 1'),
        ]);
        $message->refresh();
    }

    public function markFailed(Message $message, \Throwable $exception): void {
        $this->message->newQuery()->whereKey($message->getKey())->update([
            'status' => Message::STATUS_FAILED,
            'error_message' => Str::limit($exception->getMessage(), self::ERROR_MESSAGE_MAX_LENGTH),
            'attempts' => DB::raw('attempts + 1'),
        ]);
        $message->refresh();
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
