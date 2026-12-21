<?php

namespace App\Plugins\OpenPaygoManufacturer\Exceptions;

use App\Exceptions\MpmException;

class OpenPaygoWebserverException extends MpmException {
    protected int $httpStatusCode = 502;
}
