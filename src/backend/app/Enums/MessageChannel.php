<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The medium a message travelled through.
 * Stored in `messages.channel`.
 */
enum MessageChannel: string {
    case Sms = 'sms';
    case Viber = 'viber';
}
