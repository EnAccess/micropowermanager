<?php

namespace App\Exceptions;

/**
 * Thrown when a messaging gateway's provider does not accept an outgoing message.
 */
class MessageNotSentException extends MpmException {
    protected int $httpStatusCode = 502;
}
