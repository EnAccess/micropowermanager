<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ManufacturerMappingStatus;
use App\Events\AppliancePersonCreated;
use App\Events\NewLogEvent;
use App\Events\TransactionSuccessfulEvent;
use App\Jobs\ApplianceTransactionProcessor;
use App\Jobs\ProcessPayment;
use App\Jobs\TokenProcessor;
use App\Models\Appliance;
use App\Models\ApplianceType;
use App\Models\Device;
use App\Models\Manufacturer;
use App\Models\SolarHomeSystem;
use App\Models\Token;
use App\Models\Transaction\Transaction;
use App\Plugins\OpenPaygoManufacturer\Models\OpenPaygoDeviceConfiguration;
use App\Plugins\OpenPaygoManufacturer\Providers\OpenPaygoManufacturerServiceProvider;
use App\Services\PluginsService;
use Database\Factories\ApplianceFactory;
use Database\Factories\ManufacturerFactory;
use Database\Factories\Person\PersonFactory;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\CreateEnvironments;
use Tests\TestCase;

class OpenPaygoDeviceRegistrationTest extends TestCase {
    use CreateEnvironments;

    public function testEnablingThePluginRegistersItsManufacturerOnceWithoutASetupWizardStep(): void {
        $this->createTestData();
        $pluginsService = $this->app->make(PluginsService::class);

        $pluginsService->enablePlugin(OpenPaygoManufacturerServiceProvider::SLUG);
        Artisan::call('openpaygo-manufacturer:install');

        $manufacturers = Manufacturer::query()->where('api_name', 'OpenPaygoTokenIssuer')->get();
        $this->assertCount(1, $manufacturers);
        $this->assertSame('OpenPAYGO-compatible Manufacturer', $manufacturers->first()->name);
        $this->assertSame('shs', $manufacturers->first()->type);
        $this->assertDatabaseMissing('registration_tail', ['component' => OpenPaygoManufacturerServiceProvider::SLUG], 'tenant');
        $this->actingAs($this->user)->getJson('/api/openpaygo-manufacturer/manufacturers')->assertOk()
            ->assertJsonPath('data.0.name', 'OpenPAYGO-compatible Manufacturer');
    }

    public function testItRegistersAndConfiguresAnUnassignedOpenPaygoDevice(): void {
        $this->createTestData();
        $this->activatePlugin(OpenPaygoManufacturerServiceProvider::SLUG);
        $manufacturer = ManufacturerFactory::new()->isShsManufacturer()->create([
            'name' => 'OpenPAYGO',
            'api_name' => 'OpenPaygoTokenIssuer',
        ]);
        $applianceType = ApplianceType::query()->findOrFail(1);
        $appliance = ApplianceFactory::new()->create(['appliance_type_id' => $applianceType->id]);
        $secretKey = '0123456789abcdef0123456789abcdef';

        $response = $this->actingAs($this->user)->postJson('/api/openpaygo-manufacturer/devices', [
            'serial_number' => 'MPMOPENPAYGO01',
            'manufacturer_id' => $manufacturer->id,
            'appliance_id' => $appliance->id,
            'secretKeyHex' => $secretKey,
            'startingCode' => 321,
            'nextCounter' => 0,
            'timeDivider' => 4,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.serial_number', 'MPMOPENPAYGO01')
            ->assertJsonPath('data.manufacturer_id', $manufacturer->id);

        $device = Device::query()->where('device_serial', 'MPMOPENPAYGO01')->firstOrFail();
        $configuration = OpenPaygoDeviceConfiguration::query()
            ->where('device_id', $device->id)
            ->firstOrFail();

        $this->assertNull($device->person_id);
        $this->assertSame(ManufacturerMappingStatus::Mapped, $device->manufacturer_mapping_status);
        $this->assertNotSame($secretKey, $configuration->getRawOriginal('secret_key_hex'));
        $this->assertSame(321, $configuration->starting_code);
        $this->assertSame(0, $configuration->next_counter);
        $this->assertSame(4, $configuration->time_divider);
        $this->assertInstanceOf(Appliance::class, $device->device->appliance);
    }

    public function testItRejectsDuplicateSerialNumbers(): void {
        $this->createTestData();
        $manufacturer = ManufacturerFactory::new()->isShsManufacturer()->create([
            'name' => 'OpenPAYGO',
            'api_name' => 'OpenPaygoTokenIssuer',
        ]);
        $applianceType = ApplianceType::query()->findOrFail(1);
        $appliance = ApplianceFactory::new()->create(['appliance_type_id' => $applianceType->id]);
        $serialNumber = 'MPMOPENPAYGO02';
        $this->actingAs($this->user)->postJson('/api/openpaygo-manufacturer/devices', [
            'serial_number' => $serialNumber,
            'manufacturer_id' => $manufacturer->id,
            'appliance_id' => $appliance->id,
            'secretKeyHex' => '0123456789abcdef0123456789abcdef',
            'startingCode' => 321,
            'nextCounter' => 0,
            'timeDivider' => 4,
        ])->assertCreated();

        $duplicate = $this->actingAs($this->user)->postJson('/api/openpaygo-manufacturer/devices', [
            'serial_number' => $serialNumber,
            'manufacturer_id' => $manufacturer->id,
            'appliance_id' => $appliance->id,
            'secretKeyHex' => '0123456789abcdef0123456789abcdef',
            'startingCode' => 321,
            'nextCounter' => 0,
            'timeDivider' => 4,
        ]);

        $duplicate->assertUnprocessable()
            ->assertJsonValidationErrors(['serial_number']);
        $this->assertSame(1, Device::query()->where('device_serial', $serialNumber)->count());
        $this->assertSame(1, Manufacturer::query()->where('api_name', 'OpenPaygoTokenIssuer')->count());
    }

    public function testItRejectsMissingAndInvalidProvisioningValuesBeforeCreatingADevice(): void {
        $this->createTestData();
        $manufacturer = ManufacturerFactory::new()->isShsManufacturer()->create([
            'name' => 'OpenPAYGO',
            'api_name' => 'OpenPaygoTokenIssuer',
        ]);
        $applianceType = ApplianceType::query()->findOrFail(1);
        $appliance = ApplianceFactory::new()->create(['appliance_type_id' => $applianceType->id]);

        $missingValues = $this->actingAs($this->user)->postJson('/api/openpaygo-manufacturer/devices', [
            'serial_number' => 'MPMOPENPAYGO03',
            'manufacturer_id' => $manufacturer->id,
            'appliance_id' => $appliance->id,
        ]);
        $missingValues->assertUnprocessable()
            ->assertJsonValidationErrors([
                'secretKeyHex',
                'startingCode',
                'nextCounter',
                'timeDivider',
            ]);

        $response = $this->actingAs($this->user)->postJson('/api/openpaygo-manufacturer/devices', [
            'serial_number' => 'MPMOPENPAYGO03',
            'manufacturer_id' => $manufacturer->id,
            'appliance_id' => $appliance->id,
            'secretKeyHex' => 'not-hex',
            'startingCode' => 0,
            'nextCounter' => 65534,
            'timeDivider' => 0,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'secretKeyHex',
                'startingCode',
                'nextCounter',
                'timeDivider',
            ]);
        $this->assertDatabaseMissing('devices', ['device_serial' => 'MPMOPENPAYGO03'], 'tenant');
    }

    public function testRegisteredDeviceSoldThroughTheCoreSaleGetsItsFirstTokenFromItsConfiguration(): void {
        Queue::fake([ProcessPayment::class, TokenProcessor::class]);
        Event::fake([AppliancePersonCreated::class, NewLogEvent::class, TransactionSuccessfulEvent::class]);
        $this->createTestData();
        $this->activatePlugin(OpenPaygoManufacturerServiceProvider::SLUG);
        config()->set('services.openpaygo_webserver.url', 'https://webserver.example');
        Http::fake(['https://webserver.example/tokens/generate' => Http::response(['token' => '123456789', 'updated_count' => 2])]);
        $customer = PersonFactory::new()->isCustomer()->create();
        $applianceType = ApplianceType::query()->findOrFail(1);
        $applianceType->update(['paygo_enabled' => true]);
        $appliance = ApplianceFactory::new()->create(['appliance_type_id' => $applianceType->id, 'price' => 1000]);
        $manufacturer = ManufacturerFactory::new()->isShsManufacturer()->create([
            'name' => 'OpenPAYGO',
            'api_name' => 'OpenPaygoTokenIssuer',
        ]);

        $this->actingAs($this->user)->postJson('/api/openpaygo-manufacturer/devices', [
            'serial_number' => 'MPMSELECT0008',
            'manufacturer_id' => $manufacturer->id,
            'appliance_id' => $appliance->id,
            'secretKeyHex' => '0123456789abcdef0123456789abcdef',
            'startingCode' => 321,
            'nextCounter' => 0,
            'timeDivider' => 4,
        ])->assertCreated();
        $device = Device::query()->where('device_serial', 'MPMSELECT0008')->firstOrFail();

        $saleId = $this->postJson(sprintf('/api/appliances/person/%d/people/%d', $appliance->id, $customer->id), [
            'user_id' => $this->user->id,
            'cost' => 1000,
            'rate' => 5,
            'rate_type' => 'weekly',
            'device_serial' => $device->device_serial,
        ])->assertOk()->json('data.appliance_person.id');
        $this->assertSame($customer->id, $device->fresh()->person_id);

        $transactionId = $this->postJson('/api/appliances/payment/'.$saleId, [
            'amount' => 200,
            'payment_provider' => 0,
        ])->assertOk()->json('data.transaction_id');
        new ApplianceTransactionProcessor($this->companyId, $transactionId)->executeJob();
        Queue::pushed(TokenProcessor::class)->first()->executeJob();

        $token = Transaction::query()->findOrFail($transactionId)->token()->firstOrFail();
        $this->assertSame('123456789', $token->token);
        $this->assertSame(Token::TYPE_TIME, $token->token_type);
        $this->assertSame(7, (int) $token->token_amount);
        $this->assertSame(2, OpenPaygoDeviceConfiguration::query()->where('device_id', $device->id)->value('next_counter'));
        Http::assertSent(fn ($request): bool => $request['count'] === 0 && $request['value'] === 28);
        Event::assertDispatchedTimes(TransactionSuccessfulEvent::class, 1);
    }

    public function testADeviceIsMappedOnlyOnceItsOpenPaygoConfigurationIsStored(): void {
        $this->createTestData();
        $this->activatePlugin(OpenPaygoManufacturerServiceProvider::SLUG);
        $manufacturer = ManufacturerFactory::new()->isShsManufacturer()->create(['api_name' => 'OpenPaygoTokenIssuer']);
        $solarHomeSystem = SolarHomeSystem::query()->create([
            'serial_number' => 'MPMUNMAPPED01',
            'appliance_id' => ApplianceFactory::new()->create(['appliance_type_id' => 1])->id,
            'manufacturer_id' => $manufacturer->id,
        ]);
        $device = Device::query()->create([
            'device_type' => SolarHomeSystem::RELATION_NAME,
            'device_id' => $solarHomeSystem->id,
            'device_serial' => $solarHomeSystem->serial_number,
        ]);

        $this->actingAs($this->user)->getJson('/api/devices/'.$device->id.'/device-info')->assertOk()
            ->assertJsonPath('data.supported', true)
            ->assertJsonPath('data.mapped', false);
        $this->assertSame(ManufacturerMappingStatus::NotMapped, $device->fresh()->manufacturer_mapping_status);

        $this->postJson('/api/openpaygo-manufacturer/devices/'.$device->id.'/configuration', [
            'secretKeyHex' => '0123456789abcdef0123456789abcdef',
            'startingCode' => 321,
            'nextCounter' => 4,
            'timeDivider' => 2,
        ])->assertCreated();

        $this->assertSame(ManufacturerMappingStatus::Mapped, $device->fresh()->manufacturer_mapping_status);
        $this->getJson('/api/devices/'.$device->id.'/device-info')->assertOk()
            ->assertJsonPath('data.mapped', true)
            ->assertExactJson([
                'data' => [
                    'supported' => true,
                    'mapped' => true,
                    'device' => ['starting_code' => 321, 'next_counter' => 4, 'time_divider' => 2],
                ],
            ]);
    }
}
