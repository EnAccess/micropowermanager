<?php

namespace App\Jobs;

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

    /**
     * A failed send is retried by the scheduled `messages:resend-rejected` command,
     * so the queue worker only needs a single attempt before marking it failed.
     */
    public int $tries = 1;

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
        try {
            app()->make(MessageService::class)->deliver($this->message());
        } catch (MessagingGatewayNotConfiguredException $exception) {
            Log::critical('Message send failed.', ['message : ' => $exception->getMessage()]);
            $this->handleFailure($exception);
        }
    }

    protected function handleFailure(\Throwable $throwable): void {
        app()->make(MessageService::class)->markFailed($this->message(), $throwable);
    }

    private function message(): Message {
        return Message::query()->findOrFail($this->messageId);
    }
}
