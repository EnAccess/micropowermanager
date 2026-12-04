<?php

declare(strict_types=1);

namespace App\Plugins\TextbeeSmsGateway\Console\Commands;

use App\Console\Commands\AbstractSharedCommand;
use App\Events\MessageStoredEvent;
use App\Models\Address\Address;
use App\Models\Message;
use App\Plugins\TextbeeSmsGateway\Providers\TextbeeSmsGatewayServiceProvider;
use App\Plugins\TextbeeSmsGateway\Services\TextbeeSmsPollingService;
use App\Services\AddressesService;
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
        private AddressesService $addressesService,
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
            $phoneNumber = $message['sender'];
            $body = $message['body'];

            $address = $this->addressesService->getAddressByPhoneNumber(str_replace(' ', '', $phoneNumber));

            if (!$address instanceof Address) {
                event(new MessageStoredEvent($phoneNumber, $body));
                continue;
            }

            $incomingMessage = $this->messageService->create([
                'receiver' => $address->phone,
                'body' => $body,
                'sender_id' => $address->owner->getKey(),
                'direction' => Message::DIRECTION_INCOMING,
                'status' => Message::STATUS_DELIVERED,
            ]);

            event(new MessageStoredEvent($phoneNumber, $body, $incomingMessage));
        }

        $timeEnd = microtime(true);
        $totalTime = $timeEnd - $timeStart;
        $this->info('Processed: '.count($messages).' messages');
        $this->info('Took '.$totalTime.' seconds.');
        $this->info('#############################');
    }
}
