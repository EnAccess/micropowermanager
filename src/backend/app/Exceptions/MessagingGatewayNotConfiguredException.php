<?php

namespace App\Exceptions;

/**
 * Thrown when a message is about to be sent but no active messaging gateway is
 * configured for the tenant.
 */
class MessagingGatewayNotConfiguredException extends MpmException {
    public function __construct(string $message = 'No active messaging gateway is configured. Please enable a messaging plugin and select it as the SMS gateway in Main Settings.') {
        parent::__construct($message);
    }
}
