<?php

namespace App\Services\Sms;

use App\Contracts\SmsGateway;
use App\Enums\SmsStatus;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Development driver: writes messages to the log instead of sending them.
 */
class LogSmsGateway implements SmsGateway
{
    public function send(string $mobileNumber, string $content): SmsResult
    {
        Log::channel(config('sms.log_channel'))->info("[SMS to {$mobileNumber}] {$content}");

        return new SmsResult(SmsStatus::Sent, 'log_'.Str::uuid());
    }
}
