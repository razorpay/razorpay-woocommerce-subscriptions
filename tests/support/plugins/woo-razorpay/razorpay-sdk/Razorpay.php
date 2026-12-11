<?php

namespace Razorpay\Api\Errors;

class ErrorCode
{
}

class Error extends \Exception
{
    public function __construct($message, $code, $httpStatusCode, $field = null)
    {
        parent::__construct($message);
    }
}
