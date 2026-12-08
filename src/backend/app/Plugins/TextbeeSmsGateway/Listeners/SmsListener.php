<?php

namespace App\Plugins\TextbeeSmsGateway\Listeners;

use App\Events\MessageStoredEvent;
use App\Listeners\MessageListener;
use App\Plugins\TextbeeSmsGateway\Providers\TextbeeSmsGatewayServiceProvider;
use App\Services\MainSettingsService;

class SmsListener {
    public function __construct(
        private MessageListener $messageListener,
        private MainSettingsService $mainSettingsService,
    ) {}

    public function handle(MessageStoredEvent $event): void {
        $mainSettings = $this->mainSettingsService->getAll()->first();

        if ($mainSettings?->sms_gateway_plugin_slug !== TextbeeSmsGatewayServiceProvider::SLUG) {
            return;
        }

        $this->messageListener->handle($event);
    }
}
