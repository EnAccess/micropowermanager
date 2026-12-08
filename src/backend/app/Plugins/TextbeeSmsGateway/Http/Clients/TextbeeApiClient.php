<?php

namespace App\Plugins\TextbeeSmsGateway\Http\Clients;

use App\Plugins\TextbeeSmsGateway\Exceptions\TextbeeApiResponseException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class TextbeeApiClient {
    private const string BASE_URL = 'https://api.textbee.dev/api/v1';
    private const int MESSAGES_PAGE_LIMIT = 100;

    /**
     * TextBee answers a repeated idempotency key from its store for 24 hours, so a retry
     * after a lost reply does not send the SMS a second time.
     *
     * @param array<string, mixed> $body
     *
     * @return array<array-key, mixed>
     *
     * @throws TextbeeApiResponseException
     */
    public function sendSms(string $apiKey, array $body, string $idempotencyKey): array {
        return $this->data($this->call(fn (): Response => $this->request($apiKey)
            ->withHeaders(['Idempotency-Key' => $idempotencyKey])
            ->post('/gateway/send-sms', $body)));
    }

    /**
     * TextBee's `from` filter is inclusive and applies to `createdAt`, so callers resume from
     * the last `createdAt` they processed and skip the ids they already saw at that time.
     *
     * @param list<string> $deviceIds
     *
     * @return list<array<string, mixed>>
     *
     * @throws TextbeeApiResponseException
     */
    public function receivedMessages(string $apiKey, array $deviceIds, ?string $from): array {
        $query = array_filter([
            'direction' => 'received',
            'order' => 'asc',
            'limit' => self::MESSAGES_PAGE_LIMIT,
            'deviceIds' => implode(',', $deviceIds),
            'from' => $from,
        ]);
        $messages = [];

        do {
            $response = $this->call(fn (): Response => $this->request($apiKey)->get('/gateway/messages', $query));
            $messages = [...$messages, ...$this->data($response)];
            $query['cursor'] = $response->json('meta.nextCursor');
        } while ($response->json('meta.hasMore') === true && $query['cursor'] !== null);

        return $messages;
    }

    /**
     * @return list<array{id: string, name: string, model: string, enabled: bool, is_default: bool, last_heartbeat: string|null, sims: list<array{slot_index: int, carrier_name: string|null, display_name: string|null}>}>
     *
     * @throws TextbeeApiResponseException
     */
    public function devices(string $apiKey): array {
        $devices = $this->data($this->call(fn (): Response => $this->request($apiKey)->get('/gateway/devices')));

        return array_map(static fn (array $device): array => [
            'id' => (string) $device['_id'],
            'name' => (string) ($device['name'] ?? ''),
            'model' => trim(($device['brand'] ?? '').' '.($device['model'] ?? '')),
            'enabled' => (bool) ($device['enabled'] ?? false),
            'is_default' => (bool) ($device['isDefault'] ?? false),
            'last_heartbeat' => $device['lastHeartbeat'] ?? null,
            'sims' => array_map(static fn (array $sim): array => [
                'slot_index' => (int) $sim['simSlotIndex'],
                'carrier_name' => $sim['carrierName'] ?? null,
                'display_name' => $sim['displayName'] ?? null,
            ], array_values($device['simInfo']['sims'] ?? [])),
        ], array_values($devices));
    }

    private function request(string $apiKey): PendingRequest {
        return Http::baseUrl(self::BASE_URL)->acceptJson()->withHeaders(['x-api-key' => $apiKey]);
    }

    /**
     * @param callable(): Response $send
     */
    private function call(callable $send): Response {
        try {
            return $send();
        } catch (ConnectionException $exception) {
            throw new TextbeeApiResponseException('TextBee could not be reached: '.$exception->getMessage(), 0, $exception);
        }
    }

    /**
     * @return array<array-key, mixed>
     */
    private function data(Response $response): array {
        if (!$response->successful()) {
            $reason = $response->json('error') ?? $response->json('message');

            throw new TextbeeApiResponseException(sprintf('TextBee refused the request (%d): %s', $response->status(), is_string($reason) ? $reason : $response->body()));
        }

        $data = $response->json('data');

        return is_array($data) ? $data : [];
    }
}
