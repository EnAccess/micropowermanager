<?php

namespace App\Messaging\Senders;

use App\Messaging\MessageTypes;
use App\Services\SmsBodyService;

abstract class MessageConfigsCore {
    /**
     * @var array<int, string>
     */
    public array $messageTypes = [
        MessageTypes::TRANSACTION_CONFIRMATION => TransactionConfirmation::class,
        MessageTypes::APPLIANCE_RATE => ApplianceRateNotification::class,
        MessageTypes::OVER_DUE_APPLIANCE_RATE => OverDueApplianceRateNotification::class,
        MessageTypes::MANUAL => ManualMessage::class,
        MessageTypes::RESEND_INFORMATION => ResendInformationNotification::class,
    ];
    public string $bodyParsersPath = 'App\\Messaging\\BodyParsers\\';
    public string $servicePath = SmsBodyService::class;
}
