<?php

namespace App\Plugins\EgoSmsGateway;

use App\Exceptions\MessageNotSentException;
use App\Lib\IMessagingGateway;
use App\Models\Message;
use App\Plugins\EgoSmsGateway\Models\EgoSmsCredential;
use App\Plugins\EgoSmsGateway\Models\EgoSmsMessage;
use App\Plugins\EgoSmsGateway\Services\EgoSmsCredentialService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class EgoSmsGateway implements IMessagingGateway {
    private const string API_URL = 'https://www.egosms.co/api/v1/json/';
    private const int TIMEOUT_SECONDS = 30;

    public function __construct(
        private EgoSmsCredentialService $credentialService,
        private EgoSmsMessage $egoSmsMessage,
    ) {}

    public function send(Message $message): void {
        $body = $message->body;
        $phoneNumber = $message->receiver;

        $credentials = $this->credentialService->getCredentials();

        if (!$credentials instanceof EgoSmsCredential || empty($credentials->username) || empty($credentials->password) || empty($credentials->sender_id)) {
            throw new MessageNotSentException('EgoSMS credentials are not configured.');
        }

        // EgoSMS expects the international number without the leading plus sign.
        $number = ltrim(str_replace(' ', '', $phoneNumber), '+');

        if ($number === '') {
            throw new MessageNotSentException('Invalid phone number');
        }

        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)->asJson()->post(self::API_URL, [
                'method' => 'SendSms',
                'userdata' => [
                    'username' => $credentials->username,
                    'password' => $credentials->password,
                ],
                'msgdata' => [
                    [
                        'number' => $number,
                        'message' => $body,
                        'senderid' => $credentials->sender_id,
                        'priority' => '0',
                    ],
                ],
            ]);
        } catch (ConnectionException $exception) {
            throw new MessageNotSentException('Could not reach EgoSMS: '.$exception->getMessage(), $exception->getCode(), $exception);
        }

        if ($response->json('Status') !== 'OK') {
            $reason = $response->json('Message') ?? "unexpected response (HTTP {$response->status()})";

            throw new MessageNotSentException('EgoSMS message sending failed: '.$reason);
        }

        $egoSmsMessage = $this->egoSmsMessage->newQuery()->create([
            'external_message_id' => $response->json('MsgFollowUpUniqueCode'),
            'external_status' => $response->json('Status'),
        ]);
        $message->providerMessage()->associate($egoSmsMessage)->save();
    }
}
