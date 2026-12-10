<?php

namespace App\Jobs;

use App\Exceptions\MessageNotSentException;
use App\Exceptions\MessagingGatewayNotConfiguredException;
use App\Models\Message;
use App\Services\MessageService;
use Illuminate\Bus\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class MessageProcessor extends AbstractJob {
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    private const int RETRY_DELAY_SECONDS = 300;

    /**
     * A message the providers refused is delivered once more, five minutes later.
     */
    public int $tries = 2;

    private int $messageId;

    /**
     * Only the id travels with the job. A serialized model would be loaded again while the
     * worker unserializes the job, which is before the tenant database connection exists.
     */
    public function __construct(Message $message) {
        $this->messageId = $message->getKey();

        $this->onConnection('redis');
        $this->onQueue('messages');

        parent::__construct();
    }

    /**
     * Execute the job.
     */
    public function executeJob(): void {
        $messageService = app()->make(MessageService::class);
        $message = $this->message();

        try {
            $messageService->deliver($message);
        } catch (MessageNotSentException|MessagingGatewayNotConfiguredException $exception) {
            $messageService->markFailed($message, $exception);

            if ($this->attempts() < $this->tries) {
                $this->release(self::RETRY_DELAY_SECONDS);

                return;
            }

            Log::warning('Message could not be sent.', ['message_id' => $message->getKey(), 'reason' => $exception->getMessage()]);
        }
    }

    protected function handleFailure(\Throwable $throwable): void {
        app()->make(MessageService::class)->markFailed($this->message(), $throwable);
    }

    private function message(): Message {
        return Message::query()->findOrFail($this->messageId);
    }
}
