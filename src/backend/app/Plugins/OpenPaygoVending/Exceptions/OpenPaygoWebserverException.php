<?php

namespace App\Plugins\OpenPaygoVending\Exceptions;

use App\Exceptions\MpmException;

class OpenPaygoWebserverException extends MpmException {
    protected int $httpStatusCode = 502;
}
