<?php

namespace App\Messaging\Senders;

class OverDueApplianceRateNotification extends MessageSender {
    protected ?array $references = [
        'header' => 'SmsReminderHeader',
        'body' => 'OverDueApplianceRateReminder',
        'footer' => 'SmsReminderFooter',
    ];
}
