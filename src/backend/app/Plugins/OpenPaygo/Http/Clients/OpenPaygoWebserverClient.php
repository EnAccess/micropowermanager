<?php

namespace App\Plugins\OpenPaygo\Http\Clients;

use App\Plugins\OpenPaygo\Exceptions\OpenPaygoWebserverException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class OpenPaygoWebserverClient {
    public function assertConfigured(): void {
        $baseUrl = config('services.openpaygo_webserver.url');
        if (!is_string($baseUrl) || trim($baseUrl) === '') {
            throw new OpenPaygoWebserverException('OpenPAYGO webserver URL is not configured.');
        }
        if ((int) config('services.openpaygo_webserver.connect_timeout') < 1
            || (int) config('services.openpaygo_webserver.timeout') < 1) {
            throw new OpenPaygoWebserverException('OpenPAYGO webserver timeouts must be positive.');
        }
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array{token: string, nextCounter: int}
     */
    public function generateToken(array $payload): array {
        $this->assertConfigured();
        $baseUrl = trim((string) config('services.openpaygo_webserver.url'));
        $connectTimeout = (int) config('services.openpaygo_webserver.connect_timeout');
        $timeout = (int) config('services.openpaygo_webserver.timeout');
        $pythonPayload = [
            'secret_key' => $payload['secretKeyHex'] ?? null,
            'starting_code' => $payload['startingCode'] ?? null,
            'count' => $payload['counter'] ?? null,
            'token_type' => $payload['tokenType'] ?? null,
            'value_divider' => 1,
            'restricted_digit_set' => $payload['restrictedDigitSet'] ?? false,
            'extended_token' => false,
        ];
        if (array_key_exists('value', $payload)) {
            $pythonPayload['value'] = $payload['value'];
        }

        try {
            $response = Http::asJson()
                ->acceptJson()
                ->connectTimeout($connectTimeout)
                ->timeout($timeout)
                ->post(rtrim($baseUrl, '/').'/tokens/generate', $pythonPayload);
        } catch (ConnectionException) {
            throw new OpenPaygoWebserverException('OpenPAYGO webserver request failed.');
        }

        if (!$response->successful()) {
            throw new OpenPaygoWebserverException('OpenPAYGO webserver returned HTTP '.$response->status().'.');
        }

        try {
            $responseData = json_decode($response->body(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new OpenPaygoWebserverException('OpenPAYGO webserver returned invalid JSON.');
        }

        if (!is_array($responseData)
            || !array_key_exists('token', $responseData)
            || !is_string($responseData['token'])
            || preg_match('/\A[0-9]{9}\z/', $responseData['token']) !== 1
            || !array_key_exists('updated_count', $responseData)
            || !is_int($responseData['updated_count'])) {
            throw new OpenPaygoWebserverException('OpenPAYGO webserver returned an invalid response.');
        }

        return [
            'token' => $responseData['token'],
            'nextCounter' => $responseData['updated_count'],
        ];
    }
}
