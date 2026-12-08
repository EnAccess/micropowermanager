<?php

namespace App\Plugins\SparkMeter\Sms\Senders;

use App\Messaging\Senders\MessageSender;

class LowBalanceLimitNotifier extends MessageSender {
    /** @var array<string, string>|null */
    protected ?array $references = [
        'header' => 'SparkSmsLowBalanceHeader',
        'body' => 'SparkSmsLowBalanceBody',
        'footer' => 'SparkSmsLowBalanceFooter',
    ];
}
