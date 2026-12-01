<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTO\TransactionDataContainer;
use App\Models\Device;
use App\Models\Meter\Meter;
use App\Models\Token;
use App\Models\Transaction\CashTransaction;
use App\Models\Transaction\Transaction;
use App\Plugins\BuyiMeter\BuyiMeterApi;
use App\Plugins\BuyiMeter\Exceptions\BuyiApiResponseException;
use App\Plugins\BuyiMeter\Http\Clients\BuyiApiClient;
use App\Plugins\BuyiMeter\Models\BuyiCredential;
use App\Plugins\BuyiMeter\Models\BuyiTransaction;
use App\Plugins\BuyiMeter\Services\BuyiCredentialService;
use Database\Factories\DeviceFactory;
use Database\Factories\ManufacturerFactory;
use Database\Factories\Meter\MeterFactory;
use Database\Factories\Meter\MeterTypeFactory;
use Database\Factories\Person\PersonFactory;
use Database\Factories\TariffFactory;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\CreateEnvironments;
use Tests\RefreshMultipleDatabases;
use Tests\TestCase;

class BuyiMeterTest extends TestCase {
    use CreateEnvironments;
    use RefreshMultipleDatabases;

    private const string SECRET_KEY = '000102030405060708090A0B0C0D0E0F';
    private const array CREDENTIALS = [
        'api_url' => 'http://buyi.example.com:8000/api/',
        'secret_key' => self::SECRET_KEY,
        'sgc' => 600123,
        'ti' => 1,
        'krn' => 2,
    ];

    public function testAddCreditSendsTheEnergyAndReturnsTheTokenBuyiGenerated(): void {
        $this->saveCredentials();
        $this->fakeBuyiAnswer(['Result' => true, 'Msg' => 'Success', 'Token' => '1796 9070 0525 7169 9975']);
        $container = $this->transactionContainer(amount: 1000, tariffPrice: 300);

        $result = $this->app->make(BuyiMeterApi::class)->addCredit($container);

        $this->assertSame([
            'token' => '1796 9070 0525 7169 9975',
            'token_type' => Token::TYPE_ENERGY,
            'token_unit' => Token::UNIT_KWH,
            'token_amount' => 3.3,
        ], $result);
        $this->assertSame(3.3, $container->chargeAmount);
        Http::assertSent(function (Request $request) use ($container): bool {
            $payload = $this->app->make(BuyiApiClient::class)->decrypt($request['data'], self::SECRET_KEY);

            return $request->url() === 'http://buyi.example.com:8000/api/GenerateToken'
                && is_string($request['reqId']) && $request['reqId'] !== ''
                && is_int($request['timestamp'])
                && $request['lang'] === 'en'
                && $payload === [
                    'MeterNo' => $container->device?->device->serial_number,
                    'TokenType' => 0,
                    'CreditType' => 1,
                    'SGC' => 600123,
                    'TI' => 1,
                    'KRN' => 2,
                    'Val' => 3.3,
                ];
        });
        $cashTransaction = CashTransaction::query()->findOrFail($container->transaction->original_transaction_id);
        $this->assertSame(BuyiTransaction::RELATION_NAME, $cashTransaction->manufacturer_transaction_type);
        $this->assertSame(BuyiTransaction::query()->firstOrFail()->id, $cashTransaction->manufacturer_transaction_id);
    }

    public function testAPayloadSurvivesEncryptionAndDecryption(): void {
        $client = $this->app->make(BuyiApiClient::class);
        $payload = ['MeterNo' => '79230510202', 'Val' => 3.3, 'Msg' => 'Başarılı'];

        $encrypted = $client->encrypt($payload, self::SECRET_KEY);

        $this->assertNotFalse(base64_decode($encrypted, true));
        $this->assertStringNotContainsString('79230510202', $encrypted);
        $this->assertSame($payload, $client->decrypt($encrypted, self::SECRET_KEY));
    }

    public function testClearCreditReturnsAClearCreditTokenForTheMeter(): void {
        $this->saveCredentials();
        $this->fakeBuyiAnswer(['Result' => true, 'Msg' => 'Success', 'Token' => '5555 6666 7777 8888 9999']);
        $device = $this->transactionContainer(amount: 1000, tariffPrice: 100)->device;

        $result = $this->app->make(BuyiMeterApi::class)->clearCredit($device);

        $this->assertSame([
            'token' => '5555 6666 7777 8888 9999',
            'token_type' => Token::TYPE_CLEAR_CREDIT,
            'token_unit' => null,
            'token_amount' => null,
        ], $result);
        Http::assertSent(fn (Request $request): bool => $this->app->make(BuyiApiClient::class)->decrypt($request['data'], self::SECRET_KEY) === [
            'MeterNo' => $device->device_serial,
            'TokenType' => 3,
            'CreditType' => 0,
            'SGC' => 600123,
            'TI' => 1,
            'KRN' => 2,
            'Val' => 0,
        ]);
        $this->assertSame(0, BuyiTransaction::query()->count());
    }

    public function testClearCreditFailsWithTheReasonBuyiGave(): void {
        $this->saveCredentials();
        $this->fakeBuyiAnswer(['Result' => false, 'Msg' => 'Meter does not exist']);

        $this->expectException(BuyiApiResponseException::class);
        $this->expectExceptionMessage('Meter does not exist');

        $this->app->make(BuyiMeterApi::class)->clearCredit($this->transactionContainer(amount: 1000, tariffPrice: 100)->device);
    }

    public function testAddCreditFailsWithTheReasonBuyiGave(): void {
        $this->saveCredentials();
        $this->fakeBuyiAnswer(['Result' => false, 'Msg' => 'Meter does not exist']);

        $this->expectException(BuyiApiResponseException::class);
        $this->expectExceptionMessage('Meter does not exist');

        $this->app->make(BuyiMeterApi::class)->addCredit($this->transactionContainer(amount: 1000, tariffPrice: 100));
    }

    public function testAddCreditFailsWhenBuyiReturnsNoToken(): void {
        $this->saveCredentials();
        $this->fakeBuyiAnswer(['Result' => true, 'Msg' => 'Success']);

        $this->expectException(BuyiApiResponseException::class);
        $this->expectExceptionMessage('returned no token');

        $this->app->make(BuyiMeterApi::class)->addCredit($this->transactionContainer(amount: 1000, tariffPrice: 100));
    }

    public function testAddCreditFailsWhenBuyiCannotBeReached(): void {
        $this->saveCredentials();
        Http::fake(fn () => throw new ConnectionException('Connection timed out'));

        $this->expectException(BuyiApiResponseException::class);
        $this->expectExceptionMessage('BuYi could not be reached');

        $this->app->make(BuyiMeterApi::class)->addCredit($this->transactionContainer(amount: 1000, tariffPrice: 100));
    }

    public function testAddCreditFailsWhenTheAnswerCannotBeDecrypted(): void {
        $this->saveCredentials();
        // An answer encrypted with another key, as when the stored secret key is wrong.
        Http::fake(['buyi.example.com:8000/*' => Http::response([
            'data' => $this->app->make(BuyiApiClient::class)->encrypt(['Result' => true, 'Token' => '1'], 'FFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFF'),
        ])]);

        $this->expectException(BuyiApiResponseException::class);
        $this->expectExceptionMessage('could not be decrypted');

        $this->app->make(BuyiMeterApi::class)->addCredit($this->transactionContainer(amount: 1000, tariffPrice: 100));
    }

    public function testAddCreditFailsWhenBuyiAnswersWithoutData(): void {
        $this->saveCredentials();
        Http::fake(['buyi.example.com:8000/*' => Http::response('Bad Gateway', 502)]);

        $this->expectException(BuyiApiResponseException::class);
        $this->expectExceptionMessage('HTTP status 502');

        $this->app->make(BuyiMeterApi::class)->addCredit($this->transactionContainer(amount: 1000, tariffPrice: 100));
    }

    public function testAddCreditFailsWithoutCredentials(): void {
        Http::fake();

        try {
            $this->app->make(BuyiMeterApi::class)->addCredit($this->transactionContainer(amount: 1000, tariffPrice: 100));
            $this->fail('Expected the vend to fail without credentials.');
        } catch (BuyiApiResponseException $e) {
            $this->assertSame('BuYi credentials are not configured.', $e->getMessage());
        }
        Http::assertNothingSent();
    }

    public function testCredentialsAreSavedWithTheSecretKeyEncrypted(): void {
        $this->createTestData();

        $response = $this->actingAs($this->user)->put('/api/buyi-meter/credential', self::CREDENTIALS);

        $response->assertOk();
        $response->assertJsonPath('data.secret_key', self::SECRET_KEY);
        $response->assertJsonPath('data.sgc', 600123);
        $stored = BuyiCredential::query()->firstOrFail();
        $this->assertNotSame(self::SECRET_KEY, $stored->getRawOriginal('secret_key'));
        $this->assertSame(self::SECRET_KEY, $this->app->make(BuyiCredentialService::class)->getCredentials()?->secret_key);
        $this->actingAs($this->user)->get('/api/buyi-meter/credential')->assertJsonPath('data.secret_key', self::SECRET_KEY);
    }

    public function testCredentialsThatCannotWorkAreRejected(): void {
        $this->createTestData();

        $invalid = [
            'api_url' => 'not a url',
            'secret_key' => '0001020304',
            'sgc' => 'abc',
            'ti' => -1,
            'krn' => null,
        ];
        foreach ($invalid as $field => $value) {
            $response = $this->actingAs($this->user)->putJson('/api/buyi-meter/credential', [$field => $value] + self::CREDENTIALS);

            $response->assertStatus(422);
            $response->assertJsonValidationErrors($field);
        }
        $this->assertSame(0, BuyiCredential::query()->count());
    }

    private function saveCredentials(): void {
        $this->app->make(BuyiCredentialService::class)->updateCredentials(self::CREDENTIALS);
    }

    /**
     * @param array<string, mixed> $answer
     */
    private function fakeBuyiAnswer(array $answer): void {
        Http::fake(['buyi.example.com:8000/*' => Http::response([
            'reqId' => 'answer',
            'timestamp' => 1689264807979,
            'data' => $this->app->make(BuyiApiClient::class)->encrypt($answer, self::SECRET_KEY),
            'lang' => 'en',
        ])]);
    }

    private function transactionContainer(float $amount, float $tariffPrice): TransactionDataContainer {
        $manufacturer = ManufacturerFactory::new()->create(['type' => 'meter', 'api_name' => 'BuyiMeterApi']);
        $tariff = TariffFactory::new()->create(['price' => $tariffPrice]);
        $meter = MeterFactory::new()->create([
            'manufacturer_id' => $manufacturer->id,
            'meter_type_id' => MeterTypeFactory::new()->create()->id,
            'tariff_id' => $tariff->id,
        ]);
        /** @var Device $device */
        $device = DeviceFactory::new()->create([
            'person_id' => PersonFactory::new()->create()->id,
            'device_id' => $meter->id,
            'device_type' => Meter::RELATION_NAME,
            'device_serial' => $meter->serial_number,
        ]);
        $cashTransaction = CashTransaction::query()->create(['user_id' => 1]);
        $transaction = Transaction::query()->create([
            'amount' => $amount,
            'sender' => '+255000000000',
            'message' => $meter->serial_number,
            'type' => 'energy',
            'original_transaction_id' => $cashTransaction->id,
            'original_transaction_type' => CashTransaction::RELATION_NAME,
        ]);

        $container = new TransactionDataContainer();
        $container->transaction = $transaction;
        $container->device = $device;
        $container->tariff = $tariff->fresh();
        $container->amount = $amount;
        $container->chargeAmount = 0;

        return $container;
    }
}
