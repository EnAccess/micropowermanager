<?php

namespace App\Plugins\OpenPaygo;

use App\DTO\TransactionDataContainer;
use App\Enums\VendingCapability;
use App\Exceptions\Manufacturer\ApiCallDoesNotSupportedException;
use App\Lib\IPersistsTokenForTransaction;
use App\Lib\ITokenIssuer;
use App\Models\Device;
use App\Models\Token;

class OpenPaygoTokenIssuer implements ITokenIssuer, IPersistsTokenForTransaction {
    public function __construct(private OpenPaygoApi $api) {}

    public function capabilities(): array {
        return [VendingCapability::AddCredit, VendingCapability::UnlockPaygo, VendingCapability::ResetCredit];
    }

    public function issuePersisted(TransactionDataContainer $context, VendingCapability $capability): Token {
        if (!$context->transaction->exists || !$context->transaction->getKey()) {
            throw new ApiCallDoesNotSupportedException('OpenPAYGO requires a persisted transaction.');
        }
        $device = $context->device;
        if (!$device instanceof Device) {
            throw new ApiCallDoesNotSupportedException('OpenPAYGO issuance requires a device.');
        }
        $operation = match ($capability) {
            VendingCapability::AddCredit => 'credit',
            VendingCapability::UnlockPaygo => 'unlock',
            VendingCapability::ResetCredit => 'reset',
            default => throw new ApiCallDoesNotSupportedException('OpenPAYGO does not support this capability.'),
        };

        return $this->api->issueForTransaction($context->transaction, $device, $operation,
            $capability === VendingCapability::AddCredit ? $context->creditDays() : null);
    }

    public function addCredit(TransactionDataContainer $transactionContainer): array {
        throw new ApiCallDoesNotSupportedException('OpenPAYGO requires the persisted-token issuance path.');
    }

    public function unlockPaygo(TransactionDataContainer $transactionContainer): array {
        throw new ApiCallDoesNotSupportedException('OpenPAYGO requires the persisted-token issuance path.');
    }

    public function resetCredit(Device $device): array {
        throw new ApiCallDoesNotSupportedException('OpenPAYGO reset requires a persisted transaction.');
    }

    public function clearCredit(Device $device): array {
        throw new ApiCallDoesNotSupportedException('OpenPAYGO does not support clear credit.');
    }
}
