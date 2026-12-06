<?php

use App\Enums\SmsStatus;
use App\Jobs\SendSmsMessage;
use App\Models\SmsMessage;
use App\Services\Sms\UniSmsGateway;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();
    config([
        'sms.driver' => 'unisms',
        'services.unisms.secret_key' => 'sk_test',
        'services.unisms.sender_id' => 'LAMEDALLA',
        'services.unisms.base_url' => 'https://unismsapi.com/api',
    ]);
});

test('messages are submitted to unisms with basic authentication', function () {
    Http::fake([
        'unismsapi.com/api/sms' => Http::response([
            'message' => ['status' => 'pending', 'reference_id' => 'msg_123', 'fail_reason' => null],
        ], 201),
    ]);

    $smsMessage = SmsMessage::factory()->create(['mobile_number' => '09171234567', 'content' => 'Stored content']);

    SendSmsMessage::dispatchSync($smsMessage, 'Actual content');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://unismsapi.com/api/sms'
        && $request->hasHeader('Authorization', 'Basic '.base64_encode('sk_test:'))
        && $request['recipient'] === '09171234567'
        && $request['content'] === 'Actual content'
        && $request['sender_id'] === 'LAMEDALLA');

    $smsMessage->refresh();

    expect($smsMessage->status)->toBe(SmsStatus::Pending)
        ->and($smsMessage->gateway_reference)->toBe('msg_123')
        ->and($smsMessage->sent_at)->not->toBeNull();
});

test('gateway rejections are recorded as failed', function () {
    Http::fake([
        'unismsapi.com/api/sms' => Http::response(['errors' => 'Insufficient credits'], 422),
    ]);

    $smsMessage = SmsMessage::factory()->create();

    SendSmsMessage::dispatchSync($smsMessage);

    $smsMessage->refresh();

    expect($smsMessage->status)->toBe(SmsStatus::Failed)
        ->and($smsMessage->fail_reason)->toBe('Insufficient credits')
        ->and($smsMessage->sent_at)->toBeNull();
});

test('unisms statuses map to application statuses', function (?string $gatewayStatus, SmsStatus $expected) {
    expect(UniSmsGateway::mapStatus($gatewayStatus))->toBe($expected);
})->with([
    ['sent', SmsStatus::Sent],
    ['failed', SmsStatus::Failed],
    ['pending', SmsStatus::Pending],
    ['retrying', SmsStatus::Pending],
    [null, SmsStatus::Pending],
]);
