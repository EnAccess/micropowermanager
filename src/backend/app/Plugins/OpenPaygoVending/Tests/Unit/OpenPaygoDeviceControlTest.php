<?php

declare(strict_types=1);

namespace App\Plugins\OpenPaygoVending\Tests\Unit;

use App\Events\NewLogEvent;
use App\Models\Token;
use App\Models\Transaction\CashTransaction;
use App\Models\Transaction\Transaction;
use App\Plugins\OpenPaygoVending\Models\OpenPaygoDeviceConfiguration;
use App\Plugins\OpenPaygoVending\Providers\OpenPaygoVendingServiceProvider;
use App\Services\AppliancePaymentService;
use App\Services\CashTransactionService;
use App\Services\DeviceControlService;
use Database\Factories\ApplianceFactory;
use Database\Factories\ApplianceTypeFactory;
use Database\Factories\DeviceFactory;
use Database\Factories\ManufacturerFactory;
use Database\Factories\SolarHomeSystemFactory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Tests\TestCase;

class OpenPaygoDeviceControlTest extends TestCase {
    use MockeryPHPUnitIntegration;

    public function testResetCreatesTokenThroughTransactionAwareIssuancePath(): void {
        $manufacturer = ManufacturerFactory::new()->create([
            'type' => 'shs',
        ]);
        $appliance = ApplianceFactory::new()->create([
            'appliance_type_id' => ApplianceTypeFactory::new()->create()->id,
        ]);
        $solarHomeSystem = SolarHomeSystemFactory::new()->create([
            'manufacturer_id' => $manufacturer->id,
            'appliance_id' => $appliance->id,
        ]);
        $device = DeviceFactory::new()->create([
            'person_id' => null,
            'device_id' => $solarHomeSystem->id,
            'device_type' => 'solar_home_system',
            'vending_plugin_slug' => OpenPaygoVendingServiceProvider::SLUG,
        ]);
        $configuration = OpenPaygoDeviceConfiguration::query()->create([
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
        $cashTransactionService = \Mockery::mock(CashTransactionService::class);
        $cashTransactionService->shouldReceive('createTransaction')->once()->andReturn($transaction);
        $appliancePaymentService = \Mockery::mock(AppliancePaymentService::class);
        config()->set('services.openpaygo_webserver.url', 'https://webserver.example');
        Http::fake([
            'https://webserver.example/tokens/generate' => Http::response([
                'token' => '123456789',
                'updated_count' => 5,
            ]),
        ]);
        Event::fake([NewLogEvent::class]);

        $this->app->instance(CashTransactionService::class, $cashTransactionService);
        $this->app->instance(AppliancePaymentService::class, $appliancePaymentService);
        $this->activatePlugin(OpenPaygoVendingServiceProvider::SLUG);

        $token = resolve(DeviceControlService::class)->generateResetCreditToken($device, 1);

        $this->assertSame(Token::TYPE_RESET_CREDIT, $token->token_type);
        $this->assertSame($transaction->id, $token->transaction_id);
        $this->assertSame(5, $configuration->fresh()->next_counter);
        Event::assertDispatched(NewLogEvent::class);
        Http::assertSent(fn (Request $request): bool => $request->data()['token_type'] === 'SET_TIME'
            && $request->data()['value'] === 0
            && $request->data()['value_divider'] === 1);
        Http::assertSentCount(1);
    }
}
