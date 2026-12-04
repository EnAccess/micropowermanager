<?php

namespace App\Messaging\Senders;

class ApplianceRateNotification extends MessageSender {
    protected ?array $references = [
        'header' => 'SmsReminderHeader',
        'body' => 'ApplianceRateReminder',
        'footer' => 'SmsReminderFooter',
    ];
}
