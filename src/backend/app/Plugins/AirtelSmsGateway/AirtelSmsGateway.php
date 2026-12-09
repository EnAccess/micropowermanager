<?php

namespace App\Plugins\AirtelSmsGateway;

use App\Exceptions\MessageNotSentException;
use App\Lib\IMessagingGateway;
use App\Models\Message;
use App\Plugins\AirtelSmsGateway\Models\AirtelSmsCredential;
use App\Plugins\AirtelSmsGateway\Models\AirtelSmsMessage;
use App\Plugins\AirtelSmsGateway\Services\AirtelSmsCredentialService;
use App\Plugins\AirtelSmsGateway\Smpp\SmppTransmitter;

class AirtelSmsGateway implements IMessagingGateway {
    public function __construct(
        private AirtelSmsCredentialService $credentialService,
        private AirtelSmsMessage $airtelSmsMessage,
        private SmppTransmitter $smppTransmitter,
    ) {}

    public function send(Message $message): void {
        $body = $message->body;
        $phoneNumber = $message->receiver;

        $credentials = $this->credentialService->getCredentials();

        if (!$credentials instanceof AirtelSmsCredential
            || empty($credentials->host) || empty($credentials->port) || empty($credentials->system_id)
            || empty($credentials->password) || empty($credentials->source_address)) {
            throw new MessageNotSentException('Airtel SMS credentials are not configured.');
        }

        // SMPP takes the international number as digits, without the leading plus sign.
        $destinationNumber = (string) preg_replace('/\D/', '', $phoneNumber);

        if ($destinationNumber === '') {
            throw new MessageNotSentException('Invalid phone number');
        }

        $externalMessageId = $this->smppTransmitter->send(
            $credentials->host,
            $credentials->port,
            $credentials->system_id,
            $credentials->password,
            $credentials->source_address,
            $destinationNumber,
            $body,
        );

        $airtelSmsMessage = $this->airtelSmsMessage->newQuery()->create([
            'external_message_id' => $externalMessageId,
            'external_status' => 'ESME_ROK',
        ]);
        $message->providerMessage()->associate($airtelSmsMessage)->save();
    }
}
