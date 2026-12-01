<?php

namespace App\Console\Commands;

use App\Models\Message;
use App\Services\MessageService;
use App\Services\SmsGatewayResolverService;
use Illuminate\Support\Facades\Log;

class ResendRejectedMessages extends AbstractSharedCommand {
    /** Counts every hand-off to a gateway, the original send included, so two means one resend. */
    public const MAX_ATTEMPTS = 2;

    /**
     * The name and signature of the console command.
     */
    protected $signature = 'messages:resend-rejected {amount}';

    /**
     * The console command description.
     */
    protected $description = 'Takes failed outgoing messages and resends them via the configured messaging provider';

    /**
     * Create a new command instance.
     */
    public function __construct(
        private Message $message,
        private SmsGatewayResolverService $gatewayResolver,
        private MessageService $messageService,
    ) {
        parent::__construct();
    }

    public function handle(): void {
        if (!$this->gatewayResolver->isSmsGatewayConfigured()) {
            return;
        }

        $amountToSend = (int) $this->argument('amount');
        $this->message
            ->where('direction', Message::DIRECTION_OUTGOING)
            ->where('status', Message::STATUS_FAILED)
            ->where('attempts', '<', self::MAX_ATTEMPTS)
            ->orderBy('id')
            ->take($amountToSend)
            ->get()->each(function (Message $message) {
                try {
                    Log::info("Resending rejected message {$message->id} to {$message->receiver}");
                    [$gateway, $viberId] = $this->gatewayResolver->determineGateway($message->receiver);

                    $resolved = $this->gatewayResolver->resolveGatewayAndArgs($gateway, $message, [
                        'viberId' => $viberId,
                    ]);

                    $resolved['gateway']->sendSms(...$resolved['args']);

                    $this->messageService->markSent($message, $gateway, $this->gatewayResolver->channelFor($gateway));
                } catch (\Throwable $exception) {
                    $this->messageService->markFailed($message, $exception);
                    $logMessage = "Failed to resend message {$message->id}: {$exception->getMessage()}";

                    if ($message->attempts >= self::MAX_ATTEMPTS) {
                        Log::error($logMessage);
                    } else {
                        Log::warning($logMessage);
                    }

                    $this->error($logMessage);
                }
            });
    }
}
