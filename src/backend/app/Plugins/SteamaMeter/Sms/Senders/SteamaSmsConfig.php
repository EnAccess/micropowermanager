<?php

namespace App\Plugins\SteamaMeter\Sms\Senders;

use App\Messaging\Senders\MessageConfigsCore;
use App\Plugins\SteamaMeter\Services\SteamaSmsBodyService;
use App\Plugins\SteamaMeter\Sms\SteamaSmsTypes;

class SteamaSmsConfig extends MessageConfigsCore {
    public array $messageTypes = [
        SteamaSmsTypes::LOW_BALANCE_LIMIT_NOTIFIER => LowBalanceLimitNotifier::class,
        SteamaSmsTypes::BALANCE_FEEDBACK => BalanceFeedback::class,
    ];
    public string $bodyParsersPath = 'App\\Plugins\\SteamaMeter\\Sms\\BodyParsers\\';
    public string $servicePath = SteamaSmsBodyService::class;
}
