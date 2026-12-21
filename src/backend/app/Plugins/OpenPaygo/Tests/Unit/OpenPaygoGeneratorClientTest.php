<?php

declare(strict_types=1);

namespace App\Plugins\OpenPaygo\Tests\Unit;

use App\Plugins\OpenPaygo\Exceptions\OpenPaygoGeneratorException;
use App\Plugins\OpenPaygo\Http\Clients\OpenPaygoGeneratorClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OpenPaygoGeneratorClientTest extends TestCase {
    private const string BASE_URL = 'http://openpaygo-webserver:8000';

    protected function setUp(): void {
        parent::setUp();

        config()->set('services.openpaygo_generator.url', self::BASE_URL);
        config()->set('services.openpaygo_generator.connect_timeout', 2);
        config()->set('services.openpaygo_generator.timeout', 8);
    }

    public function testItSendsThePythonJsonRequestAndMapsTheReturnedCount(): void {
        $payload = [
            'secretKeyHex' => 'bc41ec9530f6dac86b1a29ab82edc5fb',
            'startingCode' => 516959010,
            'counter' => 1,
            'tokenType' => 'ADD_TIME',
            'value' => 1,
            'restrictedDigitSet' => false,
        ];
        Http::fake([
            self::BASE_URL.'/tokens/generate' => Http::response([
                'token' => '588224011',
                'updated_count' => 2,
            ]),
        ]);

        $result = new OpenPaygoGeneratorClient()->generateToken($payload);

        $this->assertSame(['token' => '588224011', 'nextCounter' => 2], $result);
        Http::assertSent(fn (Request $request): bool => $request->url() === self::BASE_URL.'/tokens/generate'
            && $request->method() === 'POST'
            && !$request->hasHeader('Authorization')
            && $request->hasHeader('Accept', 'application/json')
            && $request->hasHeader('Content-Type', 'application/json')
            && $request->data() === [
                'secret_key' => 'bc41ec9530f6dac86b1a29ab82edc5fb',
                'starting_code' => 516959010,
                'count' => 1,
                'token_type' => 'ADD_TIME',
                'value_divider' => 1,
                'restricted_digit_set' => false,
                'extended_token' => false,
                'value' => 1,
            ]);
    }

    public function testDisablePaygOmitsValueFromThePythonRequest(): void {
        Http::fake([
            self::BASE_URL.'/tokens/generate' => Http::response([
                'token' => '588224011',
                'updated_count' => 3,
            ]),
        ]);

        new OpenPaygoGeneratorClient()->generateToken([
            'secretKeyHex' => str_repeat('b', 32),
            'startingCode' => 516959010,
            'counter' => 1,
            'tokenType' => 'DISABLE_PAYG',
            'restrictedDigitSet' => false,
        ]);

        Http::assertSent(fn (Request $request): bool => $request->data() === [
            'secret_key' => str_repeat('b', 32),
            'starting_code' => 516959010,
            'count' => 1,
            'token_type' => 'DISABLE_PAYG',
            'value_divider' => 1,
            'restricted_digit_set' => false,
            'extended_token' => false,
        ]);
    }

    public function testItPreservesIntegerValuesAndCounterAdvancementByTwo(): void {
        Http::fake([
            self::BASE_URL.'/tokens/generate' => Http::response([
                'token' => '588224011',
                'updated_count' => 8,
            ]),
        ]);

        $result = new OpenPaygoGeneratorClient()->generateToken([
            'secretKeyHex' => 'bc41ec9530f6dac86b1a29ab82edc5fb',
            'startingCode' => 516959010,
            'counter' => 6,
            'tokenType' => 'ADD_TIME',
            'restrictedDigitSet' => false,
            'value' => 60,
        ]);

        $this->assertSame(['token' => '588224011', 'nextCounter' => 8], $result);
        Http::assertSent(fn (Request $request): bool => $request->data()['count'] === 6
            && $request->data()['value'] === 60
            && $request->data()['value_divider'] === 1);
    }

    public function testItPreservesZeroForSetTimeRequests(): void {
        Http::fake([
            self::BASE_URL.'/tokens/generate' => Http::response([
                'token' => '588224011',
                'updated_count' => 7,
            ]),
        ]);

        new OpenPaygoGeneratorClient()->generateToken([
            'secretKeyHex' => 'bc41ec9530f6dac86b1a29ab82edc5fb',
            'startingCode' => 516959010,
            'counter' => 6,
            'tokenType' => 'SET_TIME',
            'restrictedDigitSet' => false,
            'value' => 0,
        ]);

        Http::assertSent(fn (Request $request): bool => $request->data()['token_type'] === 'SET_TIME'
            && $request->data()['value'] === 0
            && $request->data()['value_divider'] === 1);
    }

    public function testItMapsGeneratorValidationErrorsWithoutReturningTheResponseBody(): void {
        Http::fake([
            self::BASE_URL.'/tokens/generate' => Http::response(['detail' => 'secret-bearing validation detail'], 422),
        ]);

        try {
            new OpenPaygoGeneratorClient()->generateToken(['secretKeyHex' => str_repeat('b', 32)]);
            $this->fail('Expected the generator validation response to fail.');
        } catch (OpenPaygoGeneratorException $exception) {
            $this->assertSame('OpenPAYGO generator returned HTTP 422.', $exception->getMessage());
            $this->assertSame(502, $exception->render(HttpRequest::create('/'))->getStatusCode());
            $this->assertStringNotContainsString('secret-bearing', $exception->getMessage());
        }
    }

    public function testItMapsServerErrorsWithoutReturningTheResponseBody(): void {
        Http::fake([
            self::BASE_URL.'/tokens/generate' => Http::response(['detail' => 'internal details'], 503),
        ]);

        try {
            new OpenPaygoGeneratorClient()->generateToken([]);
            $this->fail('Expected the generator server response to fail.');
        } catch (OpenPaygoGeneratorException $exception) {
            $this->assertSame('OpenPAYGO generator returned HTTP 503.', $exception->getMessage());
            $this->assertStringNotContainsString('internal details', $exception->getMessage());
        }
    }

    public function testItMapsConnectionFailuresWithoutExposingRequestData(): void {
        Http::fake(static function (): never {
            throw new ConnectionException('Connection refused');
        });

        try {
            new OpenPaygoGeneratorClient()->generateToken(['secretKeyHex' => str_repeat('c', 32)]);
            $this->fail('Expected the connection failure to be mapped.');
        } catch (OpenPaygoGeneratorException $exception) {
            $this->assertSame('OpenPAYGO generator request failed.', $exception->getMessage());
            $this->assertStringNotContainsString(str_repeat('c', 32), $exception->getMessage());
        }
    }

    public function testItMapsTimeoutsWithoutExposingRequestData(): void {
        Http::fake(static function (): never {
            throw new ConnectionException('Connection timed out');
        });

        try {
            new OpenPaygoGeneratorClient()->generateToken(['secretKeyHex' => str_repeat('d', 32)]);
            $this->fail('Expected the timeout to be mapped.');
        } catch (OpenPaygoGeneratorException $exception) {
            $this->assertSame('OpenPAYGO generator request failed.', $exception->getMessage());
            $this->assertStringNotContainsString(str_repeat('d', 32), $exception->getMessage());
        }
    }

    public function testItRejectsMalformedJsonResponses(): void {
        Http::fake([
            self::BASE_URL.'/tokens/generate' => Http::response('{invalid-json', 200),
        ]);

        $this->expectException(OpenPaygoGeneratorException::class);
        $this->expectExceptionMessage('OpenPAYGO generator returned invalid JSON.');

        new OpenPaygoGeneratorClient()->generateToken([]);
    }

    public function testItRejectsMissingOrIncorrectResponseFields(): void {
        Http::fakeSequence(self::BASE_URL.'/tokens/generate')
            ->push(['updated_count' => 2], 200)
            ->push(['token' => 123, 'updated_count' => 2], 200)
            ->push(['token' => '000123456', 'updated_count' => '2'], 200)
            ->push(['token' => '000123456'], 200);

        foreach (range(1, 4) as $_) {
            try {
                new OpenPaygoGeneratorClient()->generateToken([]);
                $this->fail('Expected malformed generator response fields to fail.');
            } catch (OpenPaygoGeneratorException $exception) {
                $this->assertSame('OpenPAYGO generator returned an invalid response.', $exception->getMessage());
            }
        }
    }

    public function testItRejectsTokensThatDoNotMatchTheUpstreamStandardTokenFormat(): void {
        Http::fake([
            self::BASE_URL.'/tokens/generate' => Http::response([
                'token' => '12345678',
                'updated_count' => 2,
            ]),
        ]);

        $this->expectExceptionMessage('OpenPAYGO generator returned an invalid response.');
        new OpenPaygoGeneratorClient()->generateToken([]);
    }
}
