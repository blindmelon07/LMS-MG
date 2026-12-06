<?php

namespace App\Jobs;

use App\Contracts\SmsGateway;
use App\Enums\SmsStatus;
use App\Models\SmsMessage;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Submits a recorded SMS message to the gateway and stores the result.
 *
 * The content to transmit is passed separately so that sensitive messages
 * (e.g. temporary credentials) can be stored redacted in the database. The
 * queued payload is encrypted so the override never sits in readable form.
 */
class SendSmsMessage implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [30, 120];

    public function __construct(
        public SmsMessage $smsMessage,
        #[\SensitiveParameter] public ?string $contentOverride = null,
    ) {}

    public function handle(SmsGateway $gateway): void
    {
        $result = $gateway->send(
            $this->smsMessage->mobile_number,
            $this->contentOverride ?? $this->smsMessage->content,
        );

        $this->smsMessage->update([
            'status' => $result->status,
            'gateway_reference' => $result->reference,
            'fail_reason' => $result->failReason,
            'sent_at' => $result->status === SmsStatus::Failed ? null : now(),
        ]);
    }
}
