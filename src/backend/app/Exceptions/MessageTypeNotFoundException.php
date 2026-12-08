<?php

namespace App\Exceptions;

/**
 * Thrown when the requested message type cannot be resolved.
 */
class MessageTypeNotFoundException extends MpmException {
    protected int $httpStatusCode = 404;
}
