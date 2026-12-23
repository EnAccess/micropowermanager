<?php

declare(strict_types=1);

namespace App\Plugins\OpenPaygoVending\Tests\Unit;

use App\DTO\TransactionDataContainer;
use App\Enums\DeviceType;
use App\Events\TransactionFailedEvent;
use App\Events\TransactionSuccessfulEvent;
use App\Jobs\TokenProcessor;
use App\Models\Device;
use App\Models\Manufacturer;
use App\Models\Token;
use App\Models\Transaction\CashTransaction;
use App\Models\Transaction\Transaction;
use App\Plugins\OpenPaygoVending\Exceptions\OpenPaygoWebserverException;
use App\Plugins\OpenPaygoVending\Http\Clients\OpenPaygoWebserverClient;
use App\Plugins\OpenPaygoVending\Models\OpenPaygoDeviceConfiguration;
use App\Plugins\OpenPaygoVending\Providers\OpenPaygoVendingServiceProvider;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Tests\TestCase;

class OpenPaygoTokenProcessorTest extends TestCase {
    use MockeryPHPUnitIntegration;

    protected function setUp(): void {
        parent::setUp();
        $this->activatePlugin(OpenPaygoVendingServiceProvider::SLUG);
    }

    public function testFullyPaidTransactionIssuesOneUnlockTokenAndDuplicateJobReusesIt(): void {
        $device = Device::query()->create([
            'person_id' => null,
            'device_type' => DeviceType::SolarHomeSystem->value,
            'vending_plugin_slug' => OpenPaygoVendingServiceProvider::SLUG,
            'device_id' => 1,
            'device_serial' => uniqid('openpaygo-job-', true),
        ]);
        OpenPaygoDeviceConfiguration::query()->create([
            'device_id' => $device->id,
            'secret_key_hex' => Crypt::encryptString('0123456789abcdef0123456789abcdef'),
            'starting_code' => 123,
            'next_counter' => 4,
        ]);
        $transaction = Transaction::query()->create([
            'original_transaction_id' => 1,
            'original_transaction_type' => CashTransaction::class,
            'amount' => 0,
            'type' => Transaction::TYPE_AD_HOC,
            'sender' => '',
            'message' => $device->device_serial,
        ]);
        $container = new TransactionDataContainer();
        $container->transaction = $transaction;
        $container->device = $device;
        $container->manufacturer = new Manufacturer(['name' => 'OpenPAYGO', 'api_name' => 'OpenPaygoTokenIssuer']);
        $container->appliancePerson = null;
        $container->applianceInstallmentsFullFilled = true;
        $container->paidRates = [];
        config()->set('services.openpaygo_webserver.url', 'https://webserver.example');
        Http::fake([
            'https://webserver.example/tokens/generate' => Http::response([
                'token' => '123456789',
                'updated_count' => 5,
            ]),
        ]);
        Event::fake([TransactionSuccessfulEvent::class]);

        new TokenProcessor(1, $container)->executeJob();
        new TokenProcessor(1, $container)->executeJob();

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://webserver.example/tokens/generate'
            && $request->data()['token_type'] === 'DISABLE_PAYG'
            && !array_key_exists('value', $request->data()));
        $this->assertSame(1, Token::query()->where('transaction_id', $transaction->id)->count());
        $this->assertSame(
            Token::TYPE_UNLOCK_PAYGO,
            Token::query()->where('transaction_id', $transaction->id)->value('token_type'),
        );
        $this->assertSame(5, OpenPaygoDeviceConfiguration::query()->where('device_id', $device->id)->value('next_counter'));
        Event::assertDispatched(TransactionSuccessfulEvent::class);
    }

    public function testPartialPaymentIssuesMpmCalculatedDaysAndDuplicateJobReusesToken(): void {
        $device = Device::query()->create([
            'person_id' => null,
            'device_type' => DeviceType::SolarHomeSystem->value,
            'vending_plugin_slug' => OpenPaygoVendingServiceProvider::SLUG,
            'device_id' => 2,
            'device_serial' => uniqid('openpaygo-credit-', true),
        ]);
        OpenPaygoDeviceConfiguration::query()->create([
            'device_id' => $device->id,
            'secret_key_hex' => Crypt::encryptString('0123456789abcdef0123456789abcdef'),
            'starting_code' => 123,
            'next_counter' => 4,
            'time_divider' => 4,
        ]);
        $transaction = Transaction::query()->create([
            'original_transaction_id' => 1,
            'original_transaction_type' => CashTransaction::class,
            'amount' => 50,
            'type' => Transaction::TYPE_AD_HOC,
            'sender' => '',
            'message' => $device->device_serial,
        ]);
        $container = new TransactionDataContainer();
        $container->transaction = $transaction;
        $container->device = $device;
        $container->manufacturer = new Manufacturer(['name' => 'OpenPAYGO', 'api_name' => 'OpenPaygoTokenIssuer']);
        $container->appliancePerson = null;
        $container->amount = 50;
        $container->installmentCost = 100;
        $container->dayDifferenceBetweenTwoInstallments = 30;
        $container->applianceInstallmentsFullFilled = false;
        $container->paidRates = [];
        config()->set('services.openpaygo_webserver.url', 'https://webserver.example');
        Http::fake([
            'https://webserver.example/tokens/generate' => Http::response([
                'token' => '123456789',
                'updated_count' => 6,
            ]),
        ]);
        Event::fake([TransactionSuccessfulEvent::class]);

        new TokenProcessor(1, $container)->executeJob();
        new TokenProcessor(1, $container)->executeJob();

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->data()['token_type'] === 'ADD_TIME'
            && $request->data()['value'] === 60
            && $request->data()['value_divider'] === 1);
        $token = Token::query()->where('transaction_id', $transaction->id)->firstOrFail();
        $this->assertSame(Token::TYPE_TIME, $token->token_type);
        $this->assertSame(Token::UNIT_DAYS, $token->token_unit);
        $this->assertSame(15.0, (float) $token->token_amount);
    }

    public function testWebserverFailureLeavesNoTokenAndKeepsTheCounter(): void {
        $device = Device::query()->create([
            'person_id' => null,
            'device_type' => DeviceType::SolarHomeSystem->value,
            'vending_plugin_slug' => OpenPaygoVendingServiceProvider::SLUG,
            'device_id' => 1,
            'device_serial' => uniqid('openpaygo-timeout-', true),
        ]);
        OpenPaygoDeviceConfiguration::query()->create([
            'device_id' => $device->id,
            'secret_key_hex' => Crypt::encryptString('0123456789abcdef0123456789abcdef'),
            'starting_code' => 123,
            'next_counter' => 4,
        ]);
        $transaction = Transaction::query()->create([
            'original_transaction_id' => 1,
            'original_transaction_type' => CashTransaction::class,
            'amount' => 0,
            'type' => Transaction::TYPE_AD_HOC,
            'sender' => '',
            'message' => $device->device_serial,
        ]);
        $container = new TransactionDataContainer();
        $container->transaction = $transaction;
        $container->device = $device;
        $container->manufacturer = new Manufacturer(['name' => 'OpenPAYGO', 'api_name' => 'OpenPaygoTokenIssuer']);
        $container->appliancePerson = null;
        $container->applianceInstallmentsFullFilled = true;
        $container->paidRates = [];
        $webserver = \Mockery::mock(OpenPaygoWebserverClient::class);
        $webserver->shouldReceive('generateToken')->once()->andThrow(new OpenPaygoWebserverException('timeout'));
        $this->app->instance(OpenPaygoWebserverClient::class, $webserver);
        Event::fake([TransactionSuccessfulEvent::class, TransactionFailedEvent::class]);

        new TokenProcessor(1, $container)->executeJob();

        $this->assertSame(0, Token::query()->where('transaction_id', $transaction->id)->count());
        $this->assertSame(4, OpenPaygoDeviceConfiguration::query()->where('device_id', $device->id)->value('next_counter'));
        Event::assertNotDispatched(TransactionSuccessfulEvent::class);
        Event::assertDispatched(TransactionFailedEvent::class);
    }
}
