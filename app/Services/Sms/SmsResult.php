<?php

namespace App\Services\Sms;

use App\Enums\SmsStatus;

final readonly class SmsResult
{
    public function __construct(
        public SmsStatus $status,
        public ?string $reference = null,
        public ?string $failReason = null,
    ) {}

    public static function failed(string $reason): self
    {
        return new self(SmsStatus::Failed, failReason: $reason);
    }

    public function successful(): bool
    {
        return $this->status !== SmsStatus::Failed;
    }
}
