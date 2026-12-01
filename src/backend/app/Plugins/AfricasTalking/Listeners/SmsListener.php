<?php

namespace App\Plugins\AfricasTalking\Listeners;

use App\Events\MessageStoredEvent;
use App\Listeners\MessageListener;
use App\Plugins\AfricasTalking\Providers\AfricasTalkingServiceProvider;
use App\Services\MainSettingsService;

class SmsListener {
    public function __construct(
        private MessageListener $messageListener,
        private MainSettingsService $mainSettingsService,
    ) {}

    public function handle(MessageStoredEvent $event): void {
        $mainSettings = $this->mainSettingsService->getAll()->first();

        if ($mainSettings?->sms_gateway_plugin_slug !== AfricasTalkingServiceProvider::SLUG) {
            return;
        }

        $this->messageListener->handle($event);
    }
}
