<?php

namespace App\Plugins\OpenPaygo\Http\Clients;

use App\Plugins\OpenPaygo\Exceptions\OpenPaygoGeneratorException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class OpenPaygoGeneratorClient {
    public function assertConfigured(): void {
        $baseUrl = config('services.openpaygo_generator.url');
        if (!is_string($baseUrl) || trim($baseUrl) === '') {
            throw new OpenPaygoGeneratorException('OpenPAYGO generator URL is not configured.');
        }
        if ((int) config('services.openpaygo_generator.connect_timeout') < 1
            || (int) config('services.openpaygo_generator.timeout') < 1) {
            throw new OpenPaygoGeneratorException('OpenPAYGO generator timeouts must be positive.');
        }
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array{token: string, nextCounter: int}
     */
    public function generateToken(array $payload): array {
        $this->assertConfigured();
        $baseUrl = trim((string) config('services.openpaygo_generator.url'));
        $connectTimeout = (int) config('services.openpaygo_generator.connect_timeout');
        $timeout = (int) config('services.openpaygo_generator.timeout');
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
            throw new OpenPaygoGeneratorException('OpenPAYGO generator request failed.');
        }

        if (!$response->successful()) {
            throw new OpenPaygoGeneratorException('OpenPAYGO generator returned HTTP '.$response->status().'.');
        }

        try {
            $responseData = json_decode($response->body(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new OpenPaygoGeneratorException('OpenPAYGO generator returned invalid JSON.');
        }

        if (!is_array($responseData)
            || !array_key_exists('token', $responseData)
            || !is_string($responseData['token'])
            || preg_match('/\A[0-9]{9}\z/', $responseData['token']) !== 1
            || !array_key_exists('updated_count', $responseData)
            || !is_int($responseData['updated_count'])) {
            throw new OpenPaygoGeneratorException('OpenPAYGO generator returned an invalid response.');
        }

        return [
            'token' => $responseData['token'],
            'nextCounter' => $responseData['updated_count'],
        ];
    }
}
