<?php

declare(strict_types=1);

namespace App\Plugins\OpenPaygoManufacturer\Tests\Unit;

use App\Enums\DeviceType;
use App\Exceptions\Manufacturer\ApiCallDoesNotSupportedException;
use App\Models\Device;
use App\Plugins\OpenPaygoManufacturer\Exceptions\OpenPaygoDeviceConfigurationException;
use App\Plugins\OpenPaygoManufacturer\Exceptions\OpenPaygoWebserverException;
use App\Plugins\OpenPaygoManufacturer\Http\Clients\OpenPaygoWebserverClient;
use App\Plugins\OpenPaygoManufacturer\Models\OpenPaygoDeviceConfiguration;
use App\Plugins\OpenPaygoManufacturer\Services\OpenPaygoIssuanceService;
use Illuminate\Support\Facades\Crypt;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use Tests\TestCase;

class OpenPaygoIssuanceServiceTest extends TestCase {
    use MockeryPHPUnitIntegration;

    private const string SECRET = '0123456789abcdef0123456789abcdef';

    public function testAddTimeSendsCreditTimesDividerAndAdvancesTheCounter(): void {
        $device = $this->createDevice();
        $this->saveConfiguration($device, 6, 4);
        $webserver = $this->webserver();
        $webserver->shouldReceive('generateToken')->once()->with([
            'secretKeyHex' => self::SECRET,
            'startingCode' => 123,
            'counter' => 6,
            'tokenType' => 'ADD_TIME',
            'value' => 60,
        ])->andReturn(['token' => '111111111', 'nextCounter' => 8]);

        $this->assertSame('111111111', new OpenPaygoIssuanceService($webserver)->addTime($device, 15));
        $this->assertSame(8, $this->nextCounter($device));
    }

    public function testSetTimeSendsZeroAndDisablePaygSendsNoValue(): void {
        $device = $this->createDevice();
        $this->saveConfiguration($device, 6);
        $webserver = $this->webserver();
        $webserver->shouldReceive('generateToken')->once()
            ->withArgs(fn (array $payload): bool => $payload['tokenType'] === 'SET_TIME' && $payload['value'] === 0 && $payload['counter'] === 6)
            ->andReturn(['token' => '222222222', 'nextCounter' => 7]);
        $webserver->shouldReceive('generateToken')->once()
            ->withArgs(fn (array $payload): bool => $payload['tokenType'] === 'DISABLE_PAYG' && !array_key_exists('value', $payload) && $payload['counter'] === 7)
            ->andReturn(['token' => '333333333', 'nextCounter' => 9]);
        $service = new OpenPaygoIssuanceService($webserver);

        $this->assertSame('222222222', $service->setTime($device));
        $this->assertSame('333333333', $service->disablePayg($device));
        $this->assertSame(9, $this->nextCounter($device));
    }

    public function testCounterAdvancementMatchesPythonParityAlgorithmAtBoundaries(): void {
        /** @var list<array{'ADD_TIME'|'SET_TIME'|'DISABLE_PAYG', int, int|null}> $cases */
        $cases = [
            ['ADD_TIME', 65533, 65534],
            ['ADD_TIME', 65534, null],
            ['ADD_TIME', 65535, null],
            ['SET_TIME', 65533, 65535],
            ['SET_TIME', 65534, 65535],
            ['SET_TIME', 65535, null],
            ['DISABLE_PAYG', 65533, 65535],
            ['DISABLE_PAYG', 65534, 65535],
            ['DISABLE_PAYG', 65535, null],
        ];

        foreach ($cases as [$tokenType, $counter, $expectedCounter]) {
            $device = $this->createDevice();
            $this->saveConfiguration($device, $counter, 1);
            $webserver = $this->webserver();
            $service = new OpenPaygoIssuanceService($webserver);

            if ($expectedCounter === null) {
                $webserver->shouldNotReceive('generateToken');
                try {
                    $this->generate($service, $device, $tokenType);
                    $this->fail("{$tokenType} at counter {$counter} must be rejected before generation.");
                } catch (OpenPaygoDeviceConfigurationException $exception) {
                    $this->assertSame('OpenPAYGO counter is exhausted for this device.', $exception->getMessage());
                }
                $this->assertSame($counter, $this->nextCounter($device));

                continue;
            }

            $webserver->shouldReceive('generateToken')->once()
                ->withArgs(fn (array $payload): bool => $payload['tokenType'] === $tokenType && $payload['counter'] === $counter)
                ->andReturn(['token' => '444444444', 'nextCounter' => $expectedCounter]);
            $this->generate($service, $device, $tokenType);
            $this->assertSame($expectedCounter, $this->nextCounter($device));
        }
    }

    public function testWebserverFailureLeavesTheCounterForAnIdenticalRetry(): void {
        $device = $this->createDevice();
        $this->saveConfiguration($device, 6, 1);
        $webserver = $this->webserver();
        $webserver->shouldReceive('generateToken')->once()->andThrow(new OpenPaygoWebserverException('OpenPAYGO webserver request failed.'));
        $webserver->shouldReceive('generateToken')->once()
            ->withArgs(fn (array $payload): bool => $payload['counter'] === 6)
            ->andReturn(['token' => '555555555', 'nextCounter' => 8]);
        $service = new OpenPaygoIssuanceService($webserver);

        try {
            $service->addTime($device, 3);
            $this->fail('A webserver failure must propagate.');
        } catch (OpenPaygoWebserverException) {
        }
        $this->assertSame(6, $this->nextCounter($device));

        $this->assertSame('555555555', $service->addTime($device, 3));
        $this->assertSame(8, $this->nextCounter($device));
    }

    public function testUnexpectedNextCounterIsRejectedAndNotStored(): void {
        $device = $this->createDevice();
        $this->saveConfiguration($device, 6);
        $webserver = $this->webserver();
        $webserver->shouldReceive('generateToken')->once()->andReturn(['token' => '666666666', 'nextCounter' => 20]);

        $this->expectException(OpenPaygoWebserverException::class);
        try {
            new OpenPaygoIssuanceService($webserver)->disablePayg($device);
        } finally {
            $this->assertSame(6, $this->nextCounter($device));
        }
    }

    public function testCreditValueMustBeWholeDaysWithinTheWebserverRange(): void {
        foreach ([[1.0, 1, 1], [995.0, 1, 995]] as [$days, $divider, $expectedValue]) {
            $device = $this->createDevice();
            $this->saveConfiguration($device, 6, $divider);
            $webserver = $this->webserver();
            $webserver->shouldReceive('generateToken')->once()
                ->withArgs(fn (array $payload): bool => $payload['value'] === $expectedValue)
                ->andReturn(['token' => '777777777', 'nextCounter' => 8]);
            new OpenPaygoIssuanceService($webserver)->addTime($device, $days);
        }

        foreach ([[0.0, 1], [1.5, 1], [996.0, 1], [250.0, 4]] as [$days, $divider]) {
            $device = $this->createDevice();
            $this->saveConfiguration($device, 6, $divider);
            $webserver = $this->webserver();
            $webserver->shouldNotReceive('generateToken');
            try {
                new OpenPaygoIssuanceService($webserver)->addTime($device, $days);
                $this->fail("{$days} days with divider {$divider} must be rejected.");
            } catch (ApiCallDoesNotSupportedException) {
            }
            $this->assertSame(6, $this->nextCounter($device));
        }
    }

    public function testMissingConfigurationOrDividerIsRejectedBeforeTheWebserverCall(): void {
        $webserver = $this->webserver();
        $webserver->shouldNotReceive('generateToken');
        $service = new OpenPaygoIssuanceService($webserver);

        try {
            $service->disablePayg($this->createDevice());
            $this->fail('A device without configuration must be rejected.');
        } catch (OpenPaygoDeviceConfigurationException $exception) {
            $this->assertSame('OpenPAYGO configuration is missing for this device.', $exception->getMessage());
        }

        $device = $this->createDevice();
        $this->saveConfiguration($device, 6);
        $this->expectException(OpenPaygoDeviceConfigurationException::class);
        $this->expectExceptionMessage('OpenPAYGO time divider is missing or invalid');
        $service->addTime($device, 3);
    }

    /**
     * @param 'ADD_TIME'|'SET_TIME'|'DISABLE_PAYG' $tokenType
     */
    private function generate(OpenPaygoIssuanceService $service, Device $device, string $tokenType): string {
        return match ($tokenType) {
            'ADD_TIME' => $service->addTime($device, 1),
            'SET_TIME' => $service->setTime($device),
            'DISABLE_PAYG' => $service->disablePayg($device),
        };
    }

    private function webserver(): OpenPaygoWebserverClient&MockInterface {
        return \Mockery::mock(OpenPaygoWebserverClient::class);
    }

    private function nextCounter(Device $device): int {
        return OpenPaygoDeviceConfiguration::query()->where('device_id', $device->id)->value('next_counter');
    }

    private function createDevice(): Device {
        return Device::query()->create([
            'person_id' => null,
            'device_type' => DeviceType::SolarHomeSystem->value,
            'device_id' => random_int(1, 100000000),
            'device_serial' => uniqid('openpaygo-issuance-', true),
        ]);
    }

    private function saveConfiguration(Device $device, int $counter, ?int $timeDivider = null): void {
        // Counters above the provisioning limit are only reached through issuance, so write them directly.
        OpenPaygoDeviceConfiguration::query()->create([
            'device_id' => $device->id,
            'secret_key_hex' => Crypt::encryptString(self::SECRET),
            'starting_code' => 123,
            'next_counter' => $counter,
            'time_divider' => $timeDivider,
        ]);
    }
}
