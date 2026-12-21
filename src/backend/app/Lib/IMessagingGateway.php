<?php

namespace App\Lib;

use App\Exceptions\MessageNotSentException;
use App\Models\Message;

/**
 * Hands an outgoing message to one external provider. Core owns the message row and
 * its status, so a gateway only links the provider record it creates and reports a
 * refusal by throwing; incoming messages and delivery reports flow back the other way,
 * through MessageService::receive() and the delivery marks.
 */
interface IMessagingGateway {
    /**
     * @throws MessageNotSentException
     */
    public function send(Message $message): void;
}
