<?php

declare(strict_types=1);

namespace App\Plugins\OpenPaygoVending\Tests\Unit;

use App\DTO\TransactionDataContainer;
use App\Enums\DeviceType;
use App\Enums\VendingCapability;
use App\Events\NewLogEvent;
use App\Exceptions\Manufacturer\ApiCallDoesNotSupportedException;
use App\Models\AppliancePerson;
use App\Models\Device;
use App\Models\Token;
use App\Models\Transaction\Transaction;
use App\Plugins\OpenPaygoVending\OpenPaygoTokenIssuer;
use App\Plugins\OpenPaygoVending\Services\OpenPaygoIssuanceService;
use Illuminate\Support\Facades\Event;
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

    public function testContainerResolvesTheIssuer(): void {
        $this->assertInstanceOf(OpenPaygoTokenIssuer::class, resolve(OpenPaygoTokenIssuer::class));
    }

    public function testAddCreditReturnsATimeTokenForTheMpmCalculatedCreditDays(): void {
        $container = $this->container(DeviceType::SolarHomeSystem);
        $container->amount = 50;
        $container->installmentCost = 100;
        $container->dayDifferenceBetweenTwoInstallments = 30;
        $issuanceService = \Mockery::mock(OpenPaygoIssuanceService::class);
        $issuanceService->shouldReceive('addTime')->once()
            ->with($container->device, $container->creditDays())
            ->andReturn('123456789');

        $this->assertSame([
            'token' => '123456789',
            'token_type' => Token::TYPE_TIME,
            'token_unit' => Token::UNIT_DAYS,
            'token_amount' => $container->creditDays(),
        ], new OpenPaygoTokenIssuer($issuanceService)->addCredit($container));
    }

    public function testUnlockAndResetReturnTokensWithoutCredit(): void {
        $container = $this->container(DeviceType::EBike);
        $issuanceService = \Mockery::mock(OpenPaygoIssuanceService::class);
        $issuanceService->shouldReceive('disablePayg')->once()->with($container->device)->andReturn('111111111');
        $issuanceService->shouldReceive('setTime')->once()->with($container->device)->andReturn('222222222');
        $issuer = new OpenPaygoTokenIssuer($issuanceService);

        $this->assertSame(
            ['token' => '111111111', 'token_type' => Token::TYPE_UNLOCK_PAYGO, 'token_unit' => null, 'token_amount' => null],
            $issuer->unlockPaygo($container),
        );
        $this->assertSame(
            ['token' => '222222222', 'token_type' => Token::TYPE_RESET_CREDIT, 'token_unit' => null, 'token_amount' => null],
            $issuer->resetCredit($container->device),
        );
    }

    public function testUnlockingASoldDeviceIsLoggedOnTheSale(): void {
        Event::fake([NewLogEvent::class]);
        $container = $this->container(DeviceType::SolarHomeSystem);
        $container->appliancePerson = new AppliancePerson();
        $issuanceService = \Mockery::mock(OpenPaygoIssuanceService::class);
        $issuanceService->shouldReceive('disablePayg')->once()->andReturn('111111111');

        new OpenPaygoTokenIssuer($issuanceService)->unlockPaygo($container);

        Event::assertDispatched(fn (NewLogEvent $event): bool => $event->logData['affected'] === $container->appliancePerson
            && $event->logData['action'] === 'Token: 111111111 created for unlocking device.');
    }

    public function testMetersAreRejectedWithoutAttemptingIssuance(): void {
        $issuanceService = \Mockery::mock(OpenPaygoIssuanceService::class);
        $issuanceService->shouldNotReceive('addTime');

        $this->expectException(ApiCallDoesNotSupportedException::class);
        $this->expectExceptionMessage('vends solar home systems and e-bikes only');
        new OpenPaygoTokenIssuer($issuanceService)->addCredit($this->container(DeviceType::Meter));
    }

    public function testClearCreditIsNotSupported(): void {
        $issuer = new OpenPaygoTokenIssuer(\Mockery::mock(OpenPaygoIssuanceService::class));

        $this->expectException(ApiCallDoesNotSupportedException::class);
        $issuer->clearCredit(new Device());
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
