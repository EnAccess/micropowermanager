<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The channel a messaging plugin carries messages over. The UI picks the message icon from it.
 */
enum MessagingChannel: string {
    case Sms = 'sms';
    case Viber = 'viber';
    case WhatsApp = 'whatsapp';
}
