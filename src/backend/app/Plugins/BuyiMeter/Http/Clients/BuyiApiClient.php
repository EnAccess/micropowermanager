<?php

namespace App\Plugins\BuyiMeter\Http\Clients;

use App\Plugins\BuyiMeter\Exceptions\BuyiApiResponseException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * BuYi wraps every request and every answer in an envelope whose `data` field holds the
 * actual JSON, encrypted with AES-128-ECB and base64 encoded.
 */
class BuyiApiClient {
    private const string CIPHER = 'AES-128-ECB';
    private const int TIMEOUT_SECONDS = 30;

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     *
     * @throws BuyiApiResponseException
     */
    public function post(string $url, array $payload, string $secretKey): array {
        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)
                ->withBody(json_encode([
                    'reqId' => (string) Str::uuid(),
                    'timestamp' => (int) round(microtime(true) * 1000),
                    'data' => $this->encrypt($payload, $secretKey),
                    'lang' => 'en',
                ], JSON_THROW_ON_ERROR), 'application/json;charset=utf-8')
                ->post($url);
        } catch (ConnectionException $e) {
            throw new BuyiApiResponseException('BuYi could not be reached: '.$e->getMessage(), 0, $e);
        }

        $data = $response->json('data');
        if (!is_string($data) || $data === '') {
            throw new BuyiApiResponseException("BuYi answered with HTTP status {$response->status()} and no data.");
        }

        return $this->decrypt($data, $secretKey);
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function encrypt(array $payload, string $secretKey): string {
        $encrypted = openssl_encrypt(
            json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            self::CIPHER,
            $this->key($secretKey),
            OPENSSL_RAW_DATA,
        );
        if ($encrypted === false) {
            throw new BuyiApiResponseException('The request for BuYi could not be encrypted.');
        }

        return base64_encode($encrypted);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws BuyiApiResponseException
     */
    public function decrypt(string $data, string $secretKey): array {
        $decoded = base64_decode($data, true);
        $json = $decoded === false ? false : openssl_decrypt($decoded, self::CIPHER, $this->key($secretKey), OPENSSL_RAW_DATA);
        $payload = $json === false ? null : json_decode($json, true);
        if (!is_array($payload)) {
            throw new BuyiApiResponseException('The answer from BuYi could not be decrypted. Check the secret key.');
        }

        return $payload;
    }

    private function key(string $secretKey): string {
        $key = ctype_xdigit($secretKey) && strlen($secretKey) === 32 ? hex2bin($secretKey) : false;
        if ($key === false) {
            throw new BuyiApiResponseException('The BuYi secret key must be 32 hexadecimal characters.');
        }

        return $key;
    }
}
