<?php

namespace App\Contracts;

use App\Services\Sms\SmsResult;

interface SmsGateway
{
    /**
     * Submit a single SMS to the gateway.
     */
    public function send(string $mobileNumber, string $content): SmsResult;
}
