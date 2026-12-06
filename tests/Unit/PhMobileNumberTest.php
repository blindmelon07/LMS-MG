<?php

use App\Support\PhMobileNumber;

test('valid philippine mobile numbers are normalized to the 09 format', function (string $input) {
    expect(PhMobileNumber::normalize($input))->toBe('09171234567');
})->with([
    'local format' => '09171234567',
    'international format' => '+639171234567',
    'without plus' => '639171234567',
    'with spaces and dashes' => '0917-123 4567',
]);

test('invalid numbers are rejected', function (string $input) {
    expect(PhMobileNumber::isValid($input))->toBeFalse()
        ->and(PhMobileNumber::normalize($input))->toBeNull();
})->with([
    'too short' => '0917123456',
    'landline' => '0521234567',
    'letters' => '09ABCDEFGHI',
    'foreign number' => '+14155550123',
]);
