<?php

declare(strict_types=1);

namespace App\Plugins\TextbeeSmsGateway\Console\Commands;

use App\Console\Commands\AbstractSharedCommand;
use App\Plugins\TextbeeSmsGateway\Providers\TextbeeSmsGatewayServiceProvider;
use App\Plugins\TextbeeSmsGateway\Services\TextbeeSmsPollingService;
use App\Services\MessageService;
use App\Traits\ScheduledPluginCommand;
use Carbon\Carbon;

class FetchIncomingSms extends AbstractSharedCommand {
    use ScheduledPluginCommand;

    protected $signature = 'textbee-sms-gateway:fetch-incoming-sms';
    protected $description = 'Poll TextBee gateway for incoming SMS';

    public function __construct(
        private TextbeeSmsPollingService $pollingService,
        private MessageService $messageService,
    ) {
        parent::__construct();
    }

    public function handle(): void {
        if (!$this->checkForPluginStatusIsActive(TextbeeSmsGatewayServiceProvider::SLUG)) {
            return;
        }

        $timeStart = microtime(true);
        $this->info('#############################');
        $this->info('# TextBee SMS Polling #');
        $startedAt = Carbon::now()->toIso8601ZuluString();
        $this->info('fetch-incoming-sms command started at '.$startedAt);

        $messages = $this->pollingService->fetchNewMessages();

        foreach ($messages as $message) {
            $this->messageService->receive($message['sender'], $message['body'], TextbeeSmsGatewayServiceProvider::SLUG);
        }

        $timeEnd = microtime(true);
        $totalTime = $timeEnd - $timeStart;
        $this->info('Processed: '.count($messages).' messages');
        $this->info('Took '.$totalTime.' seconds.');
        $this->info('#############################');
    }
}
