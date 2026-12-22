<?php

namespace App\Exceptions;

/**
 * Thrown when a configured message type does not resolve to a MessageSender subclass.
 */
class MessageSenderNotExtendedException extends MpmException {
    protected int $httpStatusCode = 500;
}
