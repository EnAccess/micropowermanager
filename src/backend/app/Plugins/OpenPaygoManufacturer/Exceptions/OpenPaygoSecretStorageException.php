<?php

namespace App\Plugins\OpenPaygoManufacturer\Exceptions;

use App\Exceptions\MpmException;

class OpenPaygoSecretStorageException extends MpmException {
    protected int $httpStatusCode = 500;
}
