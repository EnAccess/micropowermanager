<?php

namespace App\Plugins\ViberMessaging;

use App\Exceptions\MessageNotSentException;
use App\Lib\IMessagingGateway;
use App\Models\Message;
use App\Plugins\ViberMessaging\Models\ViberContact;
use App\Plugins\ViberMessaging\Services\ViberContactService;
use App\Plugins\ViberMessaging\Services\ViberCredentialService;
use App\Plugins\ViberMessaging\Services\ViberMessageService;
use Illuminate\Support\Facades\Log;
use Viber\Api\Message\Text;
use Viber\Api\Sender;
use Viber\Bot;

class ViberGateway implements IMessagingGateway {
    private Bot $bot;
    private Sender $botSender;

    public function __construct(
        private ViberCredentialService $credentialService,
        private ViberMessageService $viberMessageService,
        private ViberContactService $viberContactService,
    ) {
        $credential = $this->credentialService->getCredentials();
        $apiKey = $credential->api_token;
        $this->botSender = new Sender([
            'name' => 'MicroPowerManager',
            'avatar' => 'https://micropowermanager.com/assets/images/Icon_2_5Icon_2_2.png',
        ]);
        $this->bot = new Bot(['token' => $apiKey]);
    }

    public function send(Message $message): void {
        $viberContact = $this->viberContactService->getByReceiverPhoneNumber($message->receiver);

        if (!$viberContact instanceof ViberContact) {
            throw new MessageNotSentException("{$message->receiver} has not registered with the Viber bot.");
        }

        try {
            $response = $this->bot->getClient()->sendMessage(
                new Text()
                    ->setSender($this->botSender)
                    ->setReceiver($viberContact->viber_id)
                    ->setText($message->body)
            );
            Log::info('Message sent to viber id: '.$viberContact->viber_id);
        } catch (\Exception $exception) {
            Log::error('Viber message sending failed', ['message' => $exception->getMessage()]);

            throw new MessageNotSentException('Viber message sending failed: '.$exception->getMessage(), $exception->getCode(), $exception);
        }

        $viberMessage = $this->viberMessageService->create([
            'external_message_id' => (string) $response->getData()['message_token'],
            'external_status' => $response->getData()['status_message'],
        ]);
        $message->providerMessage()->associate($viberMessage)->save();
    }
}
