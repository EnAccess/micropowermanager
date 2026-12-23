<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\DeviceType;
use App\Enums\ManufacturerMappingStatus;
use App\Events\AppliancePersonCreated;
use App\Events\TransactionSuccessfulEvent;
use App\Jobs\ApplianceTransactionProcessor;
use App\Jobs\ProcessPayment;
use App\Jobs\TokenProcessor;
use App\Models\Appliance;
use App\Models\ApplianceType;
use App\Models\Device;
use App\Models\EBike;
use App\Models\Manufacturer;
use App\Models\Meter\Meter;
use App\Models\Plugins;
use App\Models\SolarHomeSystem;
use App\Models\Token;
use App\Models\Transaction\Transaction;
use App\Plugins\OpenPaygoVending\Models\OpenPaygoDeviceConfiguration;
use App\Plugins\OpenPaygoVending\Providers\OpenPaygoVendingServiceProvider;
use App\Plugins\SparkShs\Providers\SparkShsServiceProvider;
use App\Services\PluginsService;
use Database\Factories\ApplianceFactory;
use Database\Factories\DeviceFactory;
use Database\Factories\ManufacturerFactory;
use Database\Factories\Meter\MeterFactory;
use Database\Factories\Meter\MeterTypeFactory;
use Database\Factories\Person\PersonFactory;
use Database\Factories\TariffFactory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Tests\CreateEnvironments;
use Tests\TestCase;

class OpenPaygoVendingTest extends TestCase {
    use CreateEnvironments;

    private const string SECRET_KEY = '0123456789abcdef0123456789abcdef';
    private const string OTHER_SECRET_KEY = 'fedcba9876543210fedcba9876543210';

    protected function setUp(): void {
        parent::setUp();
        config()->set('services.openpaygo_webserver.url', 'https://webserver.example');
        $this->activatePlugin(OpenPaygoVendingServiceProvider::SLUG);
    }

    public function testEnablingThePluginAddsAPlaceholderManufacturerPerDeviceTypeAndNoSetupWizardStep(): void {
        $this->createTestData();
        Plugins::query()->where('mpm_plugin_slug', OpenPaygoVendingServiceProvider::SLUG)->delete();

        $this->app->make(PluginsService::class)->enablePlugin(OpenPaygoVendingServiceProvider::SLUG);
        $this->artisan('openpaygo-vending:install')->assertSuccessful();

        $this->assertSame([
            ['name' => 'OpenPAYGO-compatible SHS Manufacturer', 'type' => 'shs', 'api_name' => null],
            ['name' => 'OpenPAYGO-compatible E-Bike Manufacturer', 'type' => 'e-bike', 'api_name' => null],
        ], $this->placeholderManufacturers());
        $this->assertDatabaseMissing('registration_tail', ['component' => OpenPaygoVendingServiceProvider::SLUG], 'tenant');
    }

    public function testStatusReportsTheWebserver(): void {
        $this->createTestData();
        Http::fake(['https://webserver.example/openapi.json' => Http::response([
            'info' => ['title' => 'OpenPAYGO webserver', 'version' => '0.8.1', 'description' => 'Stateless HTTP API.'],
        ])]);

        $this->actingAs($this->user)->getJson('/api/openpaygo-vending/status')
            ->assertOk()
            ->assertJsonPath('data.name', 'OpenPAYGO webserver')
            ->assertJsonPath('data.version', '0.8.1');
    }

    public function testStatusReportsAnUnreachableWebserverAsBadGateway(): void {
        $this->createTestData();
        Http::fake(fn () => Http::failedConnection());

        $this->actingAs($this->user)->getJson('/api/openpaygo-vending/status')
            ->assertStatus(502)
            ->assertJsonPath('message', 'OpenPAYGO webserver request failed.');
    }

    public function testTheKeyFileTemplateImportsAsIs(): void {
        $this->createTestData();
        $this->seedSolarHomeSystem('SHS00000001');

        $download = $this->actingAs($this->user)->get('/api/openpaygo-vending/keys/template');

        $download->assertOk();
        $download->assertDownload('openpaygo-vending-keys-template.csv');
        $this->import($download->streamedContent())->assertJsonPath('data.imported', 1);
    }

    public function testImportingAKeyMakesOpenPaygoTheDevicesVendingProvider(): void {
        $this->createTestData();
        $device = $this->seedSolarHomeSystem('MPMIMPORT001');
        $manufacturerId = $device->device->manufacturer_id;
        $this->assertSame(SparkShsServiceProvider::SLUG, $device->vending_plugin_slug);

        $this->import("serial,secret_key,starting_code\nMPMIMPORT001,nothex,321\n")
            ->assertJsonPath('data.imported', 0)
            ->assertJsonPath('data.skipped.0.reason', 'The secret key must be exactly 32 hexadecimal characters.');
        $this->assertSame(SparkShsServiceProvider::SLUG, $device->refresh()->vending_plugin_slug);

        $response = $this->import("serial,secret_key,starting_code\nMPMIMPORT001,".self::SECRET_KEY.",321\n");

        $response->assertJsonPath('data.imported', 1)->assertJsonPath('data.created', 0);
        $this->assertStringNotContainsString(self::SECRET_KEY, $response->getContent());
        $this->assertSame(OpenPaygoVendingServiceProvider::SLUG, $device->refresh()->vending_plugin_slug);
        $this->assertSame(ManufacturerMappingStatus::Mapped, $device->manufacturer_mapping_status);
        $this->assertSame($manufacturerId, $device->device->manufacturer_id);

        $configuration = $this->configurationOf($device);
        $this->assertNotSame(self::SECRET_KEY, $configuration->secret_key_hex);
        $this->assertSame(self::SECRET_KEY, Crypt::decryptString($configuration->secret_key_hex));
        $this->assertArrayNotHasKey('secret_key_hex', $configuration->toArray());
        $this->assertSame(321, $configuration->starting_code);
        $this->assertSame(0, $configuration->next_counter);
        $this->assertSame(1, $configuration->time_divider);
    }

    public function testImportingTheSameKeyAgainKeepsTheTokenCount(): void {
        $this->createTestData();
        $device = $this->seedSolarHomeSystem('MPMIMPORT002');
        $file = "serial,secret_key,starting_code,token_count\nMPMIMPORT002,".self::SECRET_KEY.",321,4\n";
        $this->import($file)->assertJsonPath('data.imported', 1);
        $this->configurationOf($device)->update(['next_counter' => 12]);

        $this->import(str_replace(self::SECRET_KEY, strtoupper(self::SECRET_KEY), $file))->assertJsonPath('data.imported', 1);

        $this->assertSame(12, $this->configurationOf($device)->next_counter);
    }

    public function testImportingADifferentKeyStartsFromTheFilesTokenCount(): void {
        $this->createTestData();
        $device = $this->seedSolarHomeSystem('MPMIMPORT003');
        $this->import("serial,secret_key,starting_code,token_count\nMPMIMPORT003,".self::SECRET_KEY.",321,40\n");

        $this->import("serial,secret_key,starting_code,token_count\nMPMIMPORT003,".self::OTHER_SECRET_KEY.",654,2\n");

        $configuration = $this->configurationOf($device);
        $this->assertSame(2, $configuration->next_counter);
        $this->assertSame(654, $configuration->starting_code);
        $this->assertSame(self::OTHER_SECRET_KEY, Crypt::decryptString($configuration->secret_key_hex));
    }

    public function testImportingAgainRecoversAKeyThatCanNoLongerBeDecrypted(): void {
        $this->createTestData();
        $device = $this->seedSolarHomeSystem('MPMIMPORT004');
        $this->import("serial,secret_key,starting_code\nMPMIMPORT004,".self::SECRET_KEY.",321\n");
        $this->configurationOf($device)->update(['secret_key_hex' => 'encrypted-with-another-app-key', 'next_counter' => 8]);

        $this->import("serial,secret_key,starting_code\nMPMIMPORT004,".self::SECRET_KEY.",321\n")->assertJsonPath('data.imported', 1);

        $configuration = $this->configurationOf($device);
        $this->assertSame(self::SECRET_KEY, Crypt::decryptString($configuration->secret_key_hex));
        $this->assertSame(8, $configuration->next_counter);
    }

    public function testImportReportsUnknownSerialsInvalidRowsAndMeters(): void {
        $this->createTestData();
        $this->seedSolarHomeSystem('MPMIMPORT005');
        $this->seedMeter('METER0000001');
        $key = self::SECRET_KEY;

        $response = $this->import(
            "serial,secret_key,starting_code,token_count,time_divider\n"
            ."UNKNOWN00001,{$key},321,0,1\n"
            ."METER0000001,{$key},321,0,1\n"
            ."MPMIMPORT005,{$key},,0,1\n"
            ."MPMIMPORT005,{$key},321,65534,1\n"
            ."MPMIMPORT005,{$key},321,0,256\n",
        );

        $response->assertJsonPath('data.imported', 0)
            ->assertJsonPath('data.unregistered', ['UNKNOWN00001'])
            ->assertJsonPath('data.skipped.0.reason', 'No device registered with this serial.')
            ->assertJsonPath('data.skipped.1.reason', 'Not a solar home system or e-bike.')
            ->assertJsonCount(5, 'data.skipped');
        $this->assertStringContainsString('starting code', $response->json('data.skipped.2.reason'));
        $this->assertStringContainsString('token count', $response->json('data.skipped.3.reason'));
        $this->assertStringContainsString('time divider', $response->json('data.skipped.4.reason'));
        $this->assertSame(0, OpenPaygoDeviceConfiguration::query()->count());
    }

    public function testImportCreatesUnregisteredDevicesOfTheAppliancesKind(): void {
        $this->createTestData();
        $manufacturer = ManufacturerFactory::new()->isShsManufacturer()->create();
        $kinds = [
            'MPMCREATE001' => [ApplianceType::APPLIANCE_TYPE_SHS, DeviceType::SolarHomeSystem, SolarHomeSystem::class],
            'MPMCREATE002' => [ApplianceType::APPLIANCE_TYPE_E_BIKE, DeviceType::EBike, EBike::class],
        ];

        foreach ($kinds as $serial => [$applianceTypeId, $deviceType, $unitClass]) {
            $appliance = $this->appliance($applianceTypeId);

            $this->import("serial,secret_key,starting_code\n{$serial},".self::SECRET_KEY.",321\n", [
                'manufacturer_id' => $manufacturer->id,
                'appliance_id' => $appliance->id,
            ])->assertJsonPath('data.imported', 1)->assertJsonPath('data.created', 1)->assertJsonPath('data.unregistered', []);

            $device = Device::query()->where('device_serial', $serial)->firstOrFail();
            $this->assertSame($deviceType->value, $device->device_type);
            $this->assertInstanceOf($unitClass, $device->device);
            $this->assertNull($device->person_id);
            $this->assertSame($manufacturer->id, $device->device->manufacturer_id);
            $this->assertSame($appliance->id, $device->device->appliance_id);
            $this->assertSame(OpenPaygoVendingServiceProvider::SLUG, $device->vending_plugin_slug);
        }
    }

    public function testImportCreatesNoDeviceForARejectedRow(): void {
        $this->createTestData();
        $newDevices = [
            'manufacturer_id' => ManufacturerFactory::new()->isShsManufacturer()->create()->id,
            'appliance_id' => $this->appliance()->id,
        ];

        $response = $this->import("serial,secret_key,starting_code\nMPMCREATE003,nothex,321\nSHORT,".self::SECRET_KEY.",321\n", $newDevices);

        $response->assertJsonPath('data.created', 0)->assertJsonCount(2, 'data.skipped');
        $this->assertFalse(Device::query()->whereIn('device_serial', ['MPMCREATE003', 'SHORT'])->exists());
        $this->assertFalse(SolarHomeSystem::query()->whereIn('serial_number', ['MPMCREATE003', 'SHORT'])->exists());
    }

    public function testCreatingDevicesRequiresAnApplianceThatIsADevice(): void {
        $this->createTestData();
        $manufacturerId = ManufacturerFactory::new()->isShsManufacturer()->create()->id;
        $csv = fn (): UploadedFile => $this->csv("serial,secret_key,starting_code\nMPMCREATE004,".self::SECRET_KEY.",321\n");

        $this->actingAs($this->user)
            ->postJson('/api/openpaygo-vending/keys/import', ['csv' => $csv(), 'manufacturer_id' => $manufacturerId])
            ->assertUnprocessable()->assertJsonValidationErrors('appliance_id');
        $this->postJson('/api/openpaygo-vending/keys/import', [
            'csv' => $csv(),
            'manufacturer_id' => $manufacturerId,
            'appliance_id' => $this->appliance(ApplianceType::APPLIANCE_TYPE_ELECTRONICS)->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('appliance_id');
    }

    public function testImportSkipsEveryRowWhileThePluginIsInactive(): void {
        $this->createTestData();
        $device = $this->seedSolarHomeSystem('MPMIMPORT006');
        Plugins::query()->where('mpm_plugin_slug', OpenPaygoVendingServiceProvider::SLUG)->update(['status' => Plugins::INACTIVE]);

        $this->import("serial,secret_key,starting_code\nMPMIMPORT006,".self::SECRET_KEY.",321\n")
            ->assertJsonPath('data.imported', 0)
            ->assertJsonPath('data.skipped.0.reason', 'This vending provider cannot vend this device.');
        $this->assertSame(SparkShsServiceProvider::SLUG, $device->refresh()->vending_plugin_slug);
        $this->assertDatabaseMissing('openpaygo_device_configurations', ['device_id' => $device->id], 'tenant');
    }

    public function testItListsManagedDevicesWithTheirKeyStatus(): void {
        $this->createTestData();
        $withKey = $this->seedSolarHomeSystem('MPMLIST00001');
        $withoutKey = $this->seedSolarHomeSystem('MPMLIST00002');
        $withoutKey->update(['vending_plugin_slug' => OpenPaygoVendingServiceProvider::SLUG]);
        $this->seedSolarHomeSystem('MPMLIST00003');
        $this->seedMeter('METER0000002')->update(['vending_plugin_slug' => OpenPaygoVendingServiceProvider::SLUG]);
        $this->import("serial,secret_key,starting_code,token_count,time_divider\nMPMLIST00001,".self::SECRET_KEY.",321,6,4\n");

        $response = $this->actingAs($this->user)->getJson('/api/openpaygo-vending/devices');

        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('total', 3)
            ->assertJsonPath('data.0.serial_number', 'METER0000002')
            ->assertJsonPath('data.0.appliance', null)
            ->assertJsonPath('data.1.serial_number', 'MPMLIST00002')
            ->assertJsonPath('data.1.starting_code', null)
            ->assertJsonPath('data.1.token_count', null)
            ->assertJsonPath('data.2.serial_number', 'MPMLIST00001')
            ->assertJsonPath('data.2.device_type', 'solar_home_system')
            ->assertJsonPath('data.2.unit_id', $withKey->device_id)
            ->assertJsonPath('data.2.owner', trim($withKey->person->name.' '.$withKey->person->surname))
            ->assertJsonPath('data.2.appliance', $withKey->device->appliance->name)
            ->assertJsonPath('data.2.manufacturer', $withKey->device->manufacturer->name)
            ->assertJsonPath('data.2.manufacturer_mapping_status', 'mapped')
            ->assertJsonPath('data.2.starting_code', 321)
            ->assertJsonPath('data.2.time_divider', 4)
            ->assertJsonPath('data.2.token_count', 6);
        $this->assertStringNotContainsString('secret', $response->getContent());
    }

    public function testTheFormRegistersAnUnassignedDeviceUnderItsOwnManufacturer(): void {
        $this->createTestData();
        $appliance = $this->appliance();
        $registration = $this->registration('MPMREGISTER01', $appliance, ['starting_code' => 321, 'time_divider' => 4]);

        $response = $this->actingAs($this->user)->postJson('/api/openpaygo-vending/devices', $registration);

        $response->assertCreated()->assertJsonPath('data.device_serial', 'MPMREGISTER01');
        $this->assertStringNotContainsString(self::SECRET_KEY, $response->getContent());
        $device = Device::query()->where('device_serial', 'MPMREGISTER01')->firstOrFail();
        $this->assertNull($device->person_id);
        $this->assertSame($registration['manufacturer_id'], $device->device->manufacturer_id);
        $this->assertSame($appliance->id, $device->device->appliance_id);
        $this->assertSame(OpenPaygoVendingServiceProvider::SLUG, $device->vending_plugin_slug);
        $this->assertSame(ManufacturerMappingStatus::Mapped, $device->manufacturer_mapping_status);
        $this->assertSame(321, $this->configurationOf($device)->starting_code);

        $this->postJson('/api/openpaygo-vending/devices', $registration)
            ->assertUnprocessable()->assertJsonValidationErrors(['serial_number']);
        $this->assertSame(1, Device::query()->where('device_serial', 'MPMREGISTER01')->count());
    }

    public function testTheFormRejectsMissingAndInvalidValuesBeforeCreatingADevice(): void {
        $this->createTestData();
        $appliance = $this->appliance();

        $this->actingAs($this->user)->postJson('/api/openpaygo-vending/devices', ['serial_number' => 'MPMREGISTER02'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['manufacturer_id', 'appliance_id', 'secret_key', 'starting_code', 'token_count', 'time_divider']);
        $this->postJson('/api/openpaygo-vending/devices', $this->registration('MPMREGISTER02', $appliance, [
            'secret_key' => 'not-hex',
            'starting_code' => 0,
            'token_count' => 65534,
            'time_divider' => 0,
        ]))->assertUnprocessable()->assertJsonValidationErrors(['secret_key', 'starting_code', 'token_count', 'time_divider']);
        $this->assertDatabaseMissing('devices', ['device_serial' => 'MPMREGISTER02'], 'tenant');
    }

    public function testADeviceIsMappedOnlyOnceItsKeyIsStored(): void {
        $this->createTestData();
        $device = $this->seedSolarHomeSystem('MPMUNMAPPED01');
        $device->update(['vending_plugin_slug' => OpenPaygoVendingServiceProvider::SLUG]);

        $this->actingAs($this->user)->getJson('/api/devices/'.$device->id.'/device-info')->assertOk()
            ->assertJsonPath('data.supported', true)
            ->assertJsonPath('data.mapped', false);
        $this->assertSame(ManufacturerMappingStatus::NotMapped, $device->fresh()->manufacturer_mapping_status);

        $this->import("serial,secret_key,starting_code,token_count,time_divider\nMPMUNMAPPED01,".self::SECRET_KEY.",321,4,2\n");

        $this->getJson('/api/devices/'.$device->id.'/device-info')->assertOk()->assertExactJson([
            'data' => [
                'supported' => true,
                'mapped' => true,
                'device' => ['starting_code' => 321, 'next_counter' => 4, 'time_divider' => 2],
            ],
        ]);
    }

    public function testRegisteredDeviceSoldThroughTheCoreSaleGetsItsFirstTokenFromItsConfiguration(): void {
        Queue::fake([ProcessPayment::class, TokenProcessor::class]);
        Event::fake([AppliancePersonCreated::class, TransactionSuccessfulEvent::class]);
        $this->createTestData();
        Http::fake(['https://webserver.example/tokens/generate' => Http::response(['token' => '123456789', 'updated_count' => 2])]);
        $customer = PersonFactory::new()->isCustomer()->create();
        $applianceType = ApplianceType::query()->findOrFail(1);
        $applianceType->update(['paygo_enabled' => true]);
        $appliance = ApplianceFactory::new()->create(['appliance_type_id' => $applianceType->id, 'price' => 1000]);

        $this->actingAs($this->user)
            ->postJson('/api/openpaygo-vending/devices', $this->registration('MPMSELECT0008', $appliance, ['starting_code' => 321, 'time_divider' => 4]))
            ->assertCreated();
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
        $this->assertContains(
            'Token: 123456789 created for 7 days usage.',
            $this->getJson("/api/appliances/person/{$saleId}/logs")->assertOk()->json('data.*.action'),
        );
    }

    public function testTheMigrationMovesTenantsToTheVendingPlugin(): void {
        $this->createTestData();
        $tenant = DB::connection('tenant');
        $manufacturer = ManufacturerFactory::new()->isShsManufacturer()->create([
            'name' => 'OpenPAYGO-compatible Manufacturer',
            'api_name' => 'OpenPaygoTokenIssuer',
        ]);
        $device = $this->seedSolarHomeSystem('MPMMIGRATE001', $manufacturer);
        $device->update(['vending_plugin_slug' => 'openpaygo_manufacturer']);
        $otherDevice = $this->seedSolarHomeSystem('MPMMIGRATE002');
        $tenant->table('plugins')->where('mpm_plugin_slug', OpenPaygoVendingServiceProvider::SLUG)->update(['mpm_plugin_slug' => 'openpaygo_manufacturer']);
        $migration = require database_path('migrations/tenant/2026_12_22_000000_convert_openpaygo_manufacturer_to_vending_plugin.php');

        $migration->up();

        $this->assertSame(OpenPaygoVendingServiceProvider::SLUG, $device->refresh()->vending_plugin_slug);
        $this->assertSame(SparkShsServiceProvider::SLUG, $otherDevice->refresh()->vending_plugin_slug);
        $this->assertTrue($this->app->make(PluginsService::class)->isPluginActive(OpenPaygoVendingServiceProvider::SLUG));
        $this->assertSame('OpenPAYGO-compatible SHS Manufacturer', $manufacturer->refresh()->name);
        $this->assertSame([
            ['name' => 'OpenPAYGO-compatible SHS Manufacturer', 'type' => 'shs', 'api_name' => null],
            ['name' => 'OpenPAYGO-compatible E-Bike Manufacturer', 'type' => 'e-bike', 'api_name' => null],
        ], $this->placeholderManufacturers());

        $migration->down();

        $this->assertSame('openpaygo_manufacturer', $device->refresh()->vending_plugin_slug);
        $this->assertSame('OpenPaygoTokenIssuer', $manufacturer->refresh()->api_name);
        $this->assertSame('OpenPAYGO-compatible Manufacturer', $manufacturer->name);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function placeholderManufacturers(): array {
        return Manufacturer::query()
            ->where('name', 'like', 'OpenPAYGO-compatible%')
            ->orderBy('id')
            ->get()
            ->map(fn (Manufacturer $manufacturer): array => [
                'name' => $manufacturer->name,
                'type' => $manufacturer->type,
                'api_name' => $manufacturer->api_name,
            ])
            ->all();
    }

    private function appliance(int $applianceTypeId = ApplianceType::APPLIANCE_TYPE_SHS): Appliance {
        return ApplianceFactory::new()->create(['appliance_type_id' => $applianceTypeId]);
    }

    private function seedSolarHomeSystem(string $serial, ?Manufacturer $manufacturer = null): Device {
        $manufacturer ??= Manufacturer::query()->firstWhere('api_name', 'SparkShsApi')
            ?? ManufacturerFactory::new()->isShsManufacturer()->create(['api_name' => 'SparkShsApi']);
        $solarHomeSystem = SolarHomeSystem::query()->create([
            'serial_number' => $serial,
            'manufacturer_id' => $manufacturer->id,
            'appliance_id' => $this->appliance()->id,
        ]);

        return DeviceFactory::new()->create([
            'person_id' => PersonFactory::new()->create()->id,
            'device_id' => $solarHomeSystem->id,
            'device_type' => SolarHomeSystem::RELATION_NAME,
            'device_serial' => $serial,
        ]);
    }

    private function seedMeter(string $serial): Device {
        $meter = MeterFactory::new()->create([
            'manufacturer_id' => ManufacturerFactory::new()->create(['type' => 'meter'])->id,
            'meter_type_id' => MeterTypeFactory::new()->create()->id,
            'tariff_id' => TariffFactory::new()->create()->id,
            'serial_number' => $serial,
        ]);

        return DeviceFactory::new()->create([
            'person_id' => PersonFactory::new()->create()->id,
            'device_id' => $meter->id,
            'device_type' => Meter::RELATION_NAME,
            'device_serial' => $serial,
        ]);
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private function registration(string $serial, Appliance $appliance, array $overrides = []): array {
        return [
            'serial_number' => $serial,
            'manufacturer_id' => ManufacturerFactory::new()->isShsManufacturer()->create()->id,
            'appliance_id' => $appliance->id,
            'secret_key' => self::SECRET_KEY,
            'starting_code' => 1,
            'token_count' => 0,
            'time_divider' => 1,
            ...$overrides,
        ];
    }

    private function configurationOf(Device $device): OpenPaygoDeviceConfiguration {
        return OpenPaygoDeviceConfiguration::query()->where('device_id', $device->id)->firstOrFail();
    }

    /**
     * @param array<string, mixed> $newDevices
     */
    private function import(string $content, array $newDevices = []): TestResponse {
        return $this->actingAs($this->user)
            ->postJson('/api/openpaygo-vending/keys/import', ['csv' => $this->csv($content), ...$newDevices])
            ->assertOk();
    }

    private function csv(string $content): UploadedFile {
        return UploadedFile::fake()->createWithContent('keys.csv', $content);
    }
}
