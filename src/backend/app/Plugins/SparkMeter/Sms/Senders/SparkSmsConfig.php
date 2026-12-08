<?php

namespace App\Plugins\SparkMeter\Sms\Senders;

use App\Messaging\Senders\MessageConfigsCore;
use App\Plugins\SparkMeter\Services\SmSmsBodyService;
use App\Plugins\SparkMeter\Sms\SparkSmsTypes;

class SparkSmsConfig extends MessageConfigsCore {
    /**
     * @var array<int, string>
     */
    public array $messageTypes = [
        SparkSmsTypes::LOW_BALANCE_LIMIT_NOTIFIER => LowBalanceLimitNotifier::class,
        SparkSmsTypes::BALANCE_FEEDBACK => BalanceFeedback::class,
        SparkSmsTypes::METER_RESET_FEEDBACK => MeterResetFeedback::class,
    ];
    public string $bodyParsersPath = 'App\\Plugins\\SparkMeter\\Sms\\BodyParsers\\';
    public string $servicePath = SmSmsBodyService::class;
}
