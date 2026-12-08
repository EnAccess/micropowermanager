<?php

namespace App\Plugins\SteamaMeter\Sms\Senders;

use App\Messaging\Senders\MessageSender;

class LowBalanceLimitNotifier extends MessageSender {
    /** @var array<string, string>|null */
    protected ?array $references = [
        'header' => 'SteamaSmsLowBalanceHeader',
        'body' => 'SteamaSmsLowBalanceBody',
        'footer' => 'SteamaSmsLowBalanceFooter',
    ];
}
