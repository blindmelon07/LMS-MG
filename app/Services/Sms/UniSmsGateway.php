<?php

namespace App\Services\Sms;

use App\Contracts\SmsGateway;
use App\Enums\SmsStatus;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * UniSMS (unismsapi.com) Philippine SMS gateway driver.
 */
class UniSmsGateway implements SmsGateway
{
    public function __construct(
        private string $secretKey,
        private ?string $senderId,
        private string $baseUrl,
    ) {}

    public function send(string $mobileNumber, string $content): SmsResult
    {
        try {
            $response = $this->client()->post('/sms', array_filter([
                'recipient' => $mobileNumber,
                'content' => $content,
                'sender_id' => $this->senderId,
            ]));
        } catch (ConnectionException $exception) {
            return SmsResult::failed('Gateway unreachable: '.$exception->getMessage());
        }

        if ($response->failed()) {
            $errors = $response->json('errors') ?? $response->json('message') ?? $response->reason();

            return SmsResult::failed(mb_substr(is_string($errors) ? $errors : json_encode($errors, JSON_THROW_ON_ERROR), 0, 250));
        }

        return new SmsResult(
            self::mapStatus($response->json('message.status')),
            $response->json('message.reference_id'),
            $response->json('message.fail_reason'),
        );
    }

    /**
     * Fetch the current status of a previously submitted message.
     */
    public function status(string $reference): ?SmsResult
    {
        $response = $this->client()->get('/sms/'.$reference);

        if ($response->failed()) {
            return null;
        }

        return new SmsResult(
            self::mapStatus($response->json('message.status')),
            $reference,
            $response->json('message.fail_reason'),
        );
    }

    public static function mapStatus(?string $status): SmsStatus
    {
        return match ($status) {
            'sent' => SmsStatus::Sent,
            'failed' => SmsStatus::Failed,
            default => SmsStatus::Pending,
        };
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl($this->baseUrl)
            ->withBasicAuth($this->secretKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout(15);
    }
}
