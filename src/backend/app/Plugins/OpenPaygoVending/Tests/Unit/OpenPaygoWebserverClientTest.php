<?php

declare(strict_types=1);

namespace App\Plugins\OpenPaygoVending\Tests\Unit;

use App\Plugins\OpenPaygoVending\Exceptions\OpenPaygoWebserverException;
use App\Plugins\OpenPaygoVending\Http\Clients\OpenPaygoWebserverClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OpenPaygoWebserverClientTest extends TestCase {
    private const string BASE_URL = 'http://openpaygo-webserver:8000';

    protected function setUp(): void {
        parent::setUp();

        config()->set('services.openpaygo_webserver.url', self::BASE_URL);
    }

    public function testItSendsTheWebserverJsonRequestAndMapsTheReturnedCount(): void {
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

        $result = new OpenPaygoWebserverClient()->generateToken($payload);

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

    public function testDisablePaygOmitsValueFromTheWebserverRequest(): void {
        Http::fake([
            self::BASE_URL.'/tokens/generate' => Http::response([
                'token' => '588224011',
                'updated_count' => 3,
            ]),
        ]);

        new OpenPaygoWebserverClient()->generateToken([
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

        $result = new OpenPaygoWebserverClient()->generateToken([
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

        new OpenPaygoWebserverClient()->generateToken([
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

    public function testItMapsWebserverValidationErrorsWithoutReturningTheResponseBody(): void {
        Http::fake([
            self::BASE_URL.'/tokens/generate' => Http::response(['detail' => 'secret-bearing validation detail'], 422),
        ]);

        try {
            new OpenPaygoWebserverClient()->generateToken(['secretKeyHex' => str_repeat('b', 32)]);
            $this->fail('Expected the webserver validation response to fail.');
        } catch (OpenPaygoWebserverException $exception) {
            $this->assertSame('OpenPAYGO webserver returned HTTP 422.', $exception->getMessage());
            $this->assertSame(502, $exception->render(HttpRequest::create('/'))->getStatusCode());
            $this->assertStringNotContainsString('secret-bearing', $exception->getMessage());
        }
    }

    public function testItMapsServerErrorsWithoutReturningTheResponseBody(): void {
        Http::fake([
            self::BASE_URL.'/tokens/generate' => Http::response(['detail' => 'internal details'], 503),
        ]);

        try {
            new OpenPaygoWebserverClient()->generateToken([]);
            $this->fail('Expected the webserver server response to fail.');
        } catch (OpenPaygoWebserverException $exception) {
            $this->assertSame('OpenPAYGO webserver returned HTTP 503.', $exception->getMessage());
            $this->assertStringNotContainsString('internal details', $exception->getMessage());
        }
    }

    public function testItMapsConnectionFailuresWithoutExposingRequestData(): void {
        Http::fake(static function (): never {
            throw new ConnectionException('Connection refused');
        });

        try {
            new OpenPaygoWebserverClient()->generateToken(['secretKeyHex' => str_repeat('c', 32)]);
            $this->fail('Expected the connection failure to be mapped.');
        } catch (OpenPaygoWebserverException $exception) {
            $this->assertSame('OpenPAYGO webserver request failed.', $exception->getMessage());
            $this->assertStringNotContainsString(str_repeat('c', 32), $exception->getMessage());
        }
    }

    public function testItMapsTimeoutsWithoutExposingRequestData(): void {
        Http::fake(static function (): never {
            throw new ConnectionException('Connection timed out');
        });

        try {
            new OpenPaygoWebserverClient()->generateToken(['secretKeyHex' => str_repeat('d', 32)]);
            $this->fail('Expected the timeout to be mapped.');
        } catch (OpenPaygoWebserverException $exception) {
            $this->assertSame('OpenPAYGO webserver request failed.', $exception->getMessage());
            $this->assertStringNotContainsString(str_repeat('d', 32), $exception->getMessage());
        }
    }

    public function testItRejectsMalformedJsonResponses(): void {
        Http::fake([
            self::BASE_URL.'/tokens/generate' => Http::response('{invalid-json', 200),
        ]);

        $this->expectException(OpenPaygoWebserverException::class);
        $this->expectExceptionMessage('OpenPAYGO webserver returned invalid JSON.');

        new OpenPaygoWebserverClient()->generateToken([]);
    }

    public function testItRejectsMissingOrIncorrectResponseFields(): void {
        Http::fakeSequence(self::BASE_URL.'/tokens/generate')
            ->push(['updated_count' => 2], 200)
            ->push(['token' => 123, 'updated_count' => 2], 200)
            ->push(['token' => '000123456', 'updated_count' => '2'], 200)
            ->push(['token' => '000123456'], 200);

        foreach (range(1, 4) as $_) {
            try {
                new OpenPaygoWebserverClient()->generateToken([]);
                $this->fail('Expected malformed webserver response fields to fail.');
            } catch (OpenPaygoWebserverException $exception) {
                $this->assertSame('OpenPAYGO webserver returned an invalid response.', $exception->getMessage());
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

        $this->expectExceptionMessage('OpenPAYGO webserver returned an invalid response.');
        new OpenPaygoWebserverClient()->generateToken([]);
    }

    public function testServiceInfoIsReadFromTheApiDescription(): void {
        Http::fake([
            self::BASE_URL.'/openapi.json' => Http::response([
                'openapi' => '3.1.0',
                'info' => ['title' => 'OpenPAYGO webserver', 'version' => '0.8.1', 'description' => 'Stateless HTTP API.'],
            ]),
        ]);

        $this->assertSame(
            ['name' => 'OpenPAYGO webserver', 'version' => '0.8.1', 'description' => 'Stateless HTTP API.'],
            new OpenPaygoWebserverClient()->serviceInfo(),
        );
    }
}
