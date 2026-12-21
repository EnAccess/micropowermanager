<?php

declare(strict_types=1);

namespace App\Plugins\OpenPaygoManufacturer\Tests\Unit;

use App\DTO\TransactionDataContainer;
use App\Enums\DeviceType;
use App\Enums\VendingCapability;
use App\Exceptions\Manufacturer\ApiCallDoesNotSupportedException;
use App\Models\Device;
use App\Models\Token;
use App\Models\Transaction\Transaction;
use App\Plugins\OpenPaygoManufacturer\OpenPaygoTokenIssuer;
use App\Plugins\OpenPaygoManufacturer\Services\OpenPaygoIssuanceService;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Tests\TestCase;

class OpenPaygoTokenIssuerTest extends TestCase {
    use MockeryPHPUnitIntegration;

    public function testCapabilitiesAdvertiseOnlyVerifiedProtocolOperations(): void {
        $issuer = new OpenPaygoTokenIssuer(\Mockery::mock(OpenPaygoIssuanceService::class));

        $this->assertSame([
            VendingCapability::AddCredit,
            VendingCapability::UnlockPaygo,
            VendingCapability::ResetCredit,
        ], $issuer->capabilities());
    }

    public function testContainerResolvesTheReservationBackedIssuer(): void {
        $this->assertInstanceOf(OpenPaygoTokenIssuer::class, resolve(OpenPaygoTokenIssuer::class));
    }

    public function testAddCreditUsesTheMpmCalculatedCreditDays(): void {
        $container = $this->container(DeviceType::SolarHomeSystem);
        $container->amount = 50;
        $container->installmentCost = 100;
        $container->dayDifferenceBetweenTwoInstallments = 30;
        $token = new Token(['token' => '123456789', 'token_type' => Token::TYPE_TIME]);
        $issuanceService = \Mockery::mock(OpenPaygoIssuanceService::class);
        $issuanceService->shouldReceive('issue')->once()
            ->with($container->transaction, $container->device, 'credit', $container->creditDays())
            ->andReturn($token);

        $result = new OpenPaygoTokenIssuer($issuanceService)->issuePersisted($container, VendingCapability::AddCredit);

        $this->assertSame($token, $result);
    }

    public function testUnlockAndResetIssueWithoutCreditDays(): void {
        foreach ([VendingCapability::UnlockPaygo->value => 'unlock', VendingCapability::ResetCredit->value => 'reset'] as $capability => $operation) {
            $container = $this->container(DeviceType::EBike);
            $token = new Token(['token' => '123456789']);
            $issuanceService = \Mockery::mock(OpenPaygoIssuanceService::class);
            $issuanceService->shouldReceive('issue')->once()
                ->with($container->transaction, $container->device, $operation, null)
                ->andReturn($token);

            $result = new OpenPaygoTokenIssuer($issuanceService)->issuePersisted($container, VendingCapability::from($capability));

            $this->assertSame($token, $result);
        }
    }

    public function testMetersAreRejectedWithoutAttemptingIssuance(): void {
        $issuanceService = \Mockery::mock(OpenPaygoIssuanceService::class);
        $issuanceService->shouldNotReceive('issue');

        $this->expectException(ApiCallDoesNotSupportedException::class);
        $this->expectExceptionMessage('not supported for this device type');
        new OpenPaygoTokenIssuer($issuanceService)->issuePersisted($this->container(DeviceType::Meter), VendingCapability::AddCredit);
    }

    public function testUnpersistedTransactionsAreRejectedWithoutAttemptingIssuance(): void {
        $container = $this->container(DeviceType::SolarHomeSystem);
        $container->transaction = new Transaction();
        $issuanceService = \Mockery::mock(OpenPaygoIssuanceService::class);
        $issuanceService->shouldNotReceive('issue');

        $this->expectException(ApiCallDoesNotSupportedException::class);
        $this->expectExceptionMessage('requires a persisted transaction');
        new OpenPaygoTokenIssuer($issuanceService)->issuePersisted($container, VendingCapability::UnlockPaygo);
    }

    public function testDirectCallsRequireThePersistedIssuancePath(): void {
        $issuer = new OpenPaygoTokenIssuer(\Mockery::mock(OpenPaygoIssuanceService::class));

        $this->expectException(ApiCallDoesNotSupportedException::class);
        $issuer->addCredit($this->container(DeviceType::SolarHomeSystem));
    }

    private function container(DeviceType $deviceType): TransactionDataContainer {
        $transaction = new Transaction();
        $transaction->id = 1;
        $transaction->exists = true;
        $device = new Device();
        $device->device_type = $deviceType->value;
        $container = new TransactionDataContainer();
        $container->transaction = $transaction;
        $container->device = $device;

        return $container;
    }
}
