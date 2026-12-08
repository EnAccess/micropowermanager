<?php

namespace App\Plugins\TextbeeSmsGateway;

use App\Exceptions\MessageNotSentException;
use App\Lib\IMessagingGateway;
use App\Models\Message;
use App\Plugins\TextbeeSmsGateway\Exceptions\TextbeeApiResponseException;
use App\Plugins\TextbeeSmsGateway\Http\Clients\TextbeeApiClient;
use App\Plugins\TextbeeSmsGateway\Models\TextbeeCredential;
use App\Plugins\TextbeeSmsGateway\Services\TextbeeCredentialService;
use App\Plugins\TextbeeSmsGateway\Services\TextbeeMessageService;

class TextbeeSmsGateway implements IMessagingGateway {
    private TextbeeCredential $credentials;

    public function __construct(
        private TextbeeCredentialService $credentialService,
        private TextbeeMessageService $textbeeMessageService,
        private TextbeeApiClient $apiClient,
    ) {
        $this->credentials = $this->credentialService->getCredentials();
    }

    public function send(Message $message): void {
        $phoneNumber = str_replace(' ', '', $message->receiver);

        if ($phoneNumber === '') {
            throw new MessageNotSentException('Invalid phone number');
        }

        if (empty($this->credentials->api_key) || empty($this->credentials->device_id)) {
            throw new MessageNotSentException('TextBee credentials not configured');
        }

        $route = $this->routeFor($phoneNumber);
        $body = [
            'recipients' => [$phoneNumber],
            'message' => $message->body,
            'deviceId' => $route['device_id'],
        ];

        if ($route['sim_slot_index'] !== null) {
            $body['simSlotIndex'] = $route['sim_slot_index'];
        }

        try {
            $data = $this->apiClient->sendSms($this->credentials->api_key, $body, 'mpm-message-'.$message->id);
        } catch (TextbeeApiResponseException $exception) {
            throw new MessageNotSentException($exception->getMessage(), 0, $exception);
        }

        if ($data === []) {
            throw new MessageNotSentException('TextBee response missing data field');
        }

        $textbeeMessage = $this->textbeeMessageService->create([
            'external_status' => 'pending',
            'external_message_id' => $data['smsBatchId'] ?? '',
            'created_at_textbee' => null,
        ]);

        $message->providerMessage()->associate($textbeeMessage)->save();
    }

    /**
     * Messages sent from one mobile network to another often never arrive, so each
     * route sends the prefixes of one network through a SIM on that network.
     *
     * @return array{device_id: string, sim_slot_index: int|null}
     */
    private function routeFor(string $phoneNumber): array {
        $matchedRoute = ['device_id' => (string) $this->credentials->device_id, 'sim_slot_index' => null];
        $matchedPrefixLength = 0;

        foreach ($this->credentials->routes ?? [] as $route) {
            foreach ($route['prefixes'] as $prefix) {
                if (strlen($prefix) > $matchedPrefixLength && str_starts_with($phoneNumber, $prefix)) {
                    $matchedRoute = ['device_id' => $route['device_id'], 'sim_slot_index' => $route['sim_slot_index']];
                    $matchedPrefixLength = strlen($prefix);
                }
            }
        }

        return $matchedRoute;
    }
}
