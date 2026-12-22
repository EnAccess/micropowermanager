<?php

namespace App\Exceptions;

/**
 * Thrown when a message is about to be sent but no active messaging provider is
 * configured for the tenant.
 */
class MessagingGatewayNotConfiguredException extends MpmException {
    public function __construct(string $message = 'No active messaging provider is configured. Enable a messaging plugin and select it as the default messaging provider in Main Settings.') {
        parent::__construct($message);
    }
}
