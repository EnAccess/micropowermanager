<?php

namespace App\Plugins\SparkMeter\Sms\Senders;

use App\Messaging\Senders\MessageSender;

class BalanceFeedback extends MessageSender {
    /** @var array<string, string>|null */
    protected ?array $references = [
        'header' => 'SparkSmsBalanceFeedbackHeader',
        'body' => 'SparkSmsBalanceFeedbackBody',
        'footer' => 'SparkSmsBalanceFeedbackFooter',
    ];
}
