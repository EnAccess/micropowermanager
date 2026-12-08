<?php

namespace App\Plugins\TextbeeSmsGateway\Exceptions;

use App\Exceptions\MpmException;

class TextbeeApiResponseException extends MpmException {
    protected int $httpStatusCode = 502;
}
