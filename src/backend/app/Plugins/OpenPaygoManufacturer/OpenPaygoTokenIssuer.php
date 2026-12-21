<?php

namespace App\Plugins\OpenPaygoManufacturer;

use App\DTO\TransactionDataContainer;
use App\Enums\DeviceType;
use App\Enums\VendingCapability;
use App\Exceptions\Manufacturer\ApiCallDoesNotSupportedException;
use App\Lib\IManufacturerDeviceControl;
use App\Lib\ITokenIssuer;
use App\Models\Device;
use App\Models\Token;
use App\Plugins\OpenPaygoManufacturer\Models\OpenPaygoDeviceConfiguration;
use App\Plugins\OpenPaygoManufacturer\Services\OpenPaygoIssuanceService;

class OpenPaygoTokenIssuer implements ITokenIssuer, IManufacturerDeviceControl {
    public function __construct(private OpenPaygoIssuanceService $issuanceService) {}

    public function capabilities(): array {
        return [VendingCapability::AddCredit, VendingCapability::UnlockPaygo, VendingCapability::ResetCredit];
    }

    /**
     * OpenPAYGO has no manufacturer-side registry: a device can be vended once its
     * provisioning values are stored, so that configuration is its mapping.
     *
     * @return array{mapped: bool, device: array<string, mixed>|null}
     */
    public function getDeviceInfo(Device $device): array {
        $configuration = OpenPaygoDeviceConfiguration::query()->where('device_id', $device->id)->first();

        if ($configuration === null) {
            return ['mapped' => false, 'device' => null];
        }

        return [
            'mapped' => true,
            'device' => [
                'starting_code' => $configuration->starting_code,
                'next_counter' => $configuration->next_counter,
                'time_divider' => $configuration->time_divider,
            ],
        ];
    }

    public function addCredit(TransactionDataContainer $transactionContainer): array {
        $device = $this->timeTokenDevice($transactionContainer->device);
        $creditDays = $transactionContainer->creditDays();

        return [
            'token' => $this->issuanceService->addTime($device, $creditDays),
            'token_type' => Token::TYPE_TIME,
            'token_unit' => Token::UNIT_DAYS,
            'token_amount' => $creditDays,
        ];
    }

    public function unlockPaygo(TransactionDataContainer $transactionContainer): array {
        return [
            'token' => $this->issuanceService->disablePayg($this->timeTokenDevice($transactionContainer->device)),
            'token_type' => Token::TYPE_UNLOCK_PAYGO,
            'token_unit' => null,
            'token_amount' => null,
        ];
    }

    public function resetCredit(Device $device): array {
        return [
            'token' => $this->issuanceService->setTime($this->timeTokenDevice($device)),
            'token_type' => Token::TYPE_RESET_CREDIT,
            'token_unit' => null,
            'token_amount' => null,
        ];
    }

    public function clearCredit(Device $device): array {
        throw new ApiCallDoesNotSupportedException('OpenPAYGO does not support clear credit.');
    }

    private function timeTokenDevice(?Device $device): Device {
        if (!$device instanceof Device
            || !in_array($device->device_type, [DeviceType::SolarHomeSystem->value, DeviceType::EBike->value], true)) {
            throw new ApiCallDoesNotSupportedException('OpenPAYGO time tokens are not supported for this device type.');
        }

        return $device;
    }
}
