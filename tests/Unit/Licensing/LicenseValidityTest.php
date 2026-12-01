<?php

use App\Enums\InvalidReason;
use App\Licensing\LicenseValidity;

test('a valid result has no reason', function () {
    $validity = LicenseValidity::valid();

    expect($validity->valid)->toBeTrue()
        ->and($validity->reason)->toBeNull();
});

test('an invalid result always carries its reason', function (InvalidReason $reason) {
    $validity = LicenseValidity::invalid($reason);

    expect($validity->valid)->toBeFalse()
        ->and($validity->reason)->toBe($reason);
})->with(InvalidReason::cases());

test('invalid reasons have stable string values', function () {
    expect(array_map(fn (InvalidReason $reason) => $reason->value, InvalidReason::cases()))
        ->toBe(['not_started', 'expired', 'suspended', 'revoked']);
});
