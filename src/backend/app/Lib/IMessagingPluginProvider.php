<?php

namespace App\Lib;

use App\Enums\MessagingChannel;

/**
 * Implemented by the service provider of a plugin that sends messages. Core finds the
 * messaging plugins by asking Laravel for the registered providers of this type, so a
 * new channel is a new plugin and core never lists the gateways it can send through.
 */
interface IMessagingPluginProvider extends IMpmPluginProvider {
    /**
     * @return class-string<IMessagingGateway>
     */
    public function messagingGateway(): string;

    public function messagingChannel(): MessagingChannel;
}
