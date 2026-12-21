<?php

namespace App\Plugins\OpenPaygo\Exceptions;

use App\Exceptions\MpmException;

class OpenPaygoWebserverException extends MpmException {
    protected int $httpStatusCode = 502;
}
