<?php

namespace App\Plugins\TextbeeSmsGateway;

use App\Exceptions\MessageNotSentException;
use App\Lib\IMessagingGateway;
use App\Models\Message;
use App\Plugins\TextbeeSmsGateway\Models\TextbeeCredential;
use App\Plugins\TextbeeSmsGateway\Services\TextbeeCredentialService;
use App\Plugins\TextbeeSmsGateway\Services\TextbeeMessageService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TextbeeSmsGateway implements IMessagingGateway {
    private const string BASE_URL = 'https://api.textbee.dev/api/v1';
    private TextbeeCredential $credentials;

    public function __construct(
        private TextbeeCredentialService $credentialService,
        private TextbeeMessageService $textbeeMessageService,
    ) {
        $this->credentials = $this->credentialService->getCredentials();
    }

    public function send(Message $message): void {
        $body = $message->body;
        $phoneNumber = $message->receiver;

        try {
            $phoneNumber = str_replace(' ', '', $phoneNumber);

            if (empty($phoneNumber)) {
                throw new MessageNotSentException('Invalid phone number');
            }

            if (empty($this->credentials->api_key) || empty($this->credentials->device_id)) {
                throw new MessageNotSentException('TextBee credentials not configured');
            }

            $url = self::BASE_URL.'/gateway/devices/'.$this->credentials->device_id.'/send-sms';

            $response = Http::withHeaders([
                'x-api-key' => $this->credentials->api_key,
                'Accept' => 'application/json',
            ])->post($url, [
                'recipients' => [$phoneNumber],
                'message' => $body,
            ]);

            if (!$response->successful()) {
                $errorMessage = $response->json('message') ?? 'Unknown error';
                Log::error('TextBee API error', [
                    'status' => $response->status(),
                    'message' => $errorMessage,
                    'body' => $response->body(),
                ]);

                throw new MessageNotSentException('TextBee message sending failed: '.$errorMessage);
            }

            $data = $response->json('data');

            if (!$data) {
                throw new MessageNotSentException('TextBee response missing data field');
            }

            $messageId = $data['smsBatchId'] ?? '';
            $status = $data['success'] ?? 'PENDING';

            $textbeeMessage = [
                'external_status' => $status,
                'external_message_id' => $messageId,
                'created_at_textbee' => null,
            ];

            $message->providerMessage()->associate($this->textbeeMessageService->create($textbeeMessage))->save();
        } catch (MessageNotSentException $exception) {
            throw $exception;
        } catch (\Exception $exception) {
            Log::error('TextBee message sending failed', [
                'message' => $exception->getMessage(),
                'trace' => $exception->getTraceAsString(),
            ]);

            throw new MessageNotSentException('TextBee message sending failed: '.$exception->getMessage(), $exception->getCode(), $exception);
        }
    }
}
