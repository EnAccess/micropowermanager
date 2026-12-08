<?php

declare(strict_types=1);

namespace App\Plugins\TextbeeSmsGateway\Services;

use App\Plugins\TextbeeSmsGateway\Exceptions\TextbeeApiResponseException;
use App\Plugins\TextbeeSmsGateway\Http\Clients\TextbeeApiClient;
use App\Plugins\TextbeeSmsGateway\Models\TextbeeCredential;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class TextbeeSmsPollingService {
    private const string CACHE_KEY_CREATED_AFTER = 'textbee_last_polled_at';
    private const string CACHE_KEY_IDS_AT_LAST_POLL = 'textbee_recent_message_ids';

    public function __construct(
        private TextbeeCredentialService $credentialService,
        private TextbeeApiClient $apiClient,
    ) {}

    /**
     * @return list<array{sender: string, body: string}>
     */
    public function fetchNewMessages(): array {
        $credentials = $this->credentialService->getCredentials();

        if (!$credentials instanceof TextbeeCredential || empty($credentials->api_key) || empty($credentials->device_id)) {
            Log::warning('TextBee credentials not configured for SMS polling');

            return [];
        }

        $lastCreatedAt = Cache::get(self::CACHE_KEY_CREATED_AFTER);
        $idsAtLastCreatedAt = Cache::get(self::CACHE_KEY_IDS_AT_LAST_POLL, []);

        $deviceIds = array_values(array_unique([$credentials->device_id, ...array_column($credentials->routes ?? [], 'device_id')]));

        try {
            $received = $this->apiClient->receivedMessages($credentials->api_key, $deviceIds, $lastCreatedAt);
        } catch (TextbeeApiResponseException $exception) {
            Log::error('TextBee SMS polling failed', ['message' => $exception->getMessage()]);

            return [];
        }

        $messages = [];

        foreach ($received as $sms) {
            $id = (string) ($sms['_id'] ?? '');
            $createdAt = (string) ($sms['createdAt'] ?? '');

            if (in_array($id, $idsAtLastCreatedAt, true)) {
                continue;
            }

            $messages[] = [
                'sender' => (string) ($sms['sender'] ?? ''),
                'body' => (string) ($sms['message'] ?? ''),
            ];

            if ($lastCreatedAt === null || $createdAt > $lastCreatedAt) {
                $lastCreatedAt = $createdAt;
                $idsAtLastCreatedAt = [$id];
            } elseif ($createdAt === $lastCreatedAt) {
                $idsAtLastCreatedAt[] = $id;
            }
        }

        if ($lastCreatedAt !== null) {
            Cache::put(self::CACHE_KEY_CREATED_AFTER, $lastCreatedAt);
            Cache::put(self::CACHE_KEY_IDS_AT_LAST_POLL, $idsAtLastCreatedAt);
        }

        return $messages;
    }
}
