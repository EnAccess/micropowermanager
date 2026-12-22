<?php

namespace App\Plugins\OpenPaygoVending\Http\Clients;

use App\Plugins\OpenPaygoVending\Exceptions\OpenPaygoWebserverException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class OpenPaygoWebserverClient {
    /**
     * @param array<string, mixed> $payload
     *
     * @return array{token: string, nextCounter: int}
     */
    public function generateToken(array $payload): array {
        $webserverPayload = [
            'secret_key' => $payload['secretKeyHex'] ?? null,
            'starting_code' => $payload['startingCode'] ?? null,
            'count' => $payload['counter'] ?? null,
            'token_type' => $payload['tokenType'] ?? null,
            'value_divider' => 1,
            'restricted_digit_set' => $payload['restrictedDigitSet'] ?? false,
            'extended_token' => false,
        ];
        if (array_key_exists('value', $payload)) {
            $webserverPayload['value'] = $payload['value'];
        }

        $responseData = $this->send(fn (PendingRequest $request) => $request->post('/tokens/generate', $webserverPayload));

        if (!array_key_exists('token', $responseData)
            || !is_string($responseData['token'])
            || preg_match('/\A\d{9}\z/', $responseData['token']) !== 1
            || !array_key_exists('updated_count', $responseData)
            || !is_int($responseData['updated_count'])) {
            throw new OpenPaygoWebserverException('OpenPAYGO webserver returned an invalid response.');
        }

        return [
            'token' => $responseData['token'],
            'nextCounter' => $responseData['updated_count'],
        ];
    }

    /**
     * The webserver has no status endpoint that names its version, so it is read from
     * the API description it serves.
     *
     * @return array{name: string, version: string, description: string}
     */
    public function serviceInfo(): array {
        $info = $this->send(fn (PendingRequest $request) => $request->get('/openapi.json'))['info'] ?? null;

        if (!is_array($info)) {
            throw new OpenPaygoWebserverException('OpenPAYGO webserver returned an invalid response.');
        }

        return [
            'name' => (string) ($info['title'] ?? ''),
            'version' => (string) ($info['version'] ?? ''),
            'description' => (string) ($info['description'] ?? ''),
        ];
    }

    /**
     * Requests carry a device's secret key, so failures are reported without the
     * request or the response body.
     *
     * @param \Closure(PendingRequest): Response $call
     *
     * @return array<string, mixed>
     */
    private function send(\Closure $call): array {
        $baseUrl = trim((string) config('services.openpaygo_webserver.url'));
        if ($baseUrl === '') {
            throw new OpenPaygoWebserverException('OpenPAYGO webserver URL is not configured.');
        }

        try {
            $response = $call(Http::baseUrl($baseUrl)->asJson()->acceptJson()->connectTimeout(2)->timeout(8));
        } catch (ConnectionException) {
            throw new OpenPaygoWebserverException('OpenPAYGO webserver request failed.');
        }

        if (!$response->successful()) {
            throw new OpenPaygoWebserverException('OpenPAYGO webserver returned HTTP '.$response->status().'.');
        }

        $responseData = json_decode($response->body(), true);
        if (!is_array($responseData)) {
            throw new OpenPaygoWebserverException('OpenPAYGO webserver returned invalid JSON.');
        }

        return $responseData;
    }
}
