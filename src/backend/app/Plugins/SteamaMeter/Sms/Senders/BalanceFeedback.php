<?php

namespace App\Plugins\SteamaMeter\Sms\Senders;

use App\Messaging\Senders\MessageSender;

class BalanceFeedback extends MessageSender {
    /** @var array<string, string>|null */
    protected ?array $references = [
        'header' => 'SteamaSmsBalanceFeedbackHeader',
        'body' => 'SteamaSmsBalanceFeedbackBody',
        'footer' => 'SteamaSmsBalanceFeedbackFooter',
    ];
}
