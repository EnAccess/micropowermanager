<?php

namespace App\Lib;

use App\DTO\TransactionDataContainer;
use App\Enums\VendingCapability;
use App\Models\Token;

/** Issuers implementing this contract require a committed transaction and persist the token themselves. */
interface IPersistsTokenForTransaction {
    public function issuePersisted(TransactionDataContainer $context, VendingCapability $capability): Token;
}
