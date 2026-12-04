<?php

namespace App\Jobs;

use App\Exceptions\MessageSenderNotExtendedException;
use App\Exceptions\MessageTypeNotFoundException;
use App\Exceptions\NoActiveSmsProviderException;
use App\Messaging\Senders\MessageSender;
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

    /**
     * Create a new job instance.
     */
    public function __construct(private MessageSender $messageSender) {
        $this->onConnection('redis');
        $this->onQueue('messages');

        parent::__construct();
    }

    /**
     * Execute the job.
     */
    public function executeJob(): void {
        try {
            $this->messageSender->send();
        } catch (MessageTypeNotFoundException|MessageSenderNotExtendedException|NoActiveSmsProviderException $exception) {
            Log::critical('Message send failed.', ['message : ' => $exception->getMessage()]);
            $this->recordFailure($exception);
        }
    }

    protected function handleFailure(\Throwable $throwable): void {
        $this->recordFailure($throwable);
    }

    private function recordFailure(\Throwable $throwable): void {
        $message = $this->messageSender->getMessage();

        if ($message instanceof Message) {
            app()->make(MessageService::class)->markFailed($message, $throwable);
        }
    }
}
