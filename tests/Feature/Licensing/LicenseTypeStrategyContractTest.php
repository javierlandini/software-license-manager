<?php

use App\Enums\InvalidReason;
use App\Enums\LicenseStatus;
use App\Enums\LicenseType;
use App\Licensing\LicenseTypeStrategy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| LicenseTypeStrategy contract
|--------------------------------------------------------------------------
|
| Rules every license-type strategy must follow. Strategies plug in through the
| "license type strategies" dataset (tests/Datasets/LicenseTypeStrategies.php). The clock is
| frozen at $this->at so the type's factory state builds a license that is valid at that instant.
| Licenses are made with withoutParents(), so no user or plan is created and no query runs.
|
*/

beforeEach(function () {
    DB::listen(fn ($query) => throw new RuntimeException("Domain tests must not query the database: {$query->sql}"));

    $this->at = CarbonImmutable::parse('2026-06-15 12:00:00');
    $this->travelTo($this->at);
});

test('a license of the strategy type is valid inside its window', function (LicenseTypeStrategy $strategy, LicenseType $type) {
    $validity = $strategy->validate(licenseFactoryFor($type)->withoutParents()->make(), $this->at);

    expect($validity->valid)->toBeTrue()
        ->and($validity->reason)->toBeNull();
})->with('license type strategies');

test('a revoked license is never valid whatever the type', function (LicenseTypeStrategy $strategy, LicenseType $type, string $moment) {
    $license = licenseFactoryFor($type)->revoked()->withoutParents()->make();

    $validity = $strategy->validate($license, $this->at->modify($moment));

    expect($validity->valid)->toBeFalse()
        ->and($validity->reason)->toBe(InvalidReason::Revoked)
        ->and($strategy->includesUpdatesOn($license, $this->at->modify($moment)))->toBeFalse();
})->with('license type strategies')->with([
    'before it starts' => '-1 day',
    'inside its window' => '+0 seconds',
    'years later' => '+10 years',
]);

test('a suspended license is never valid whatever the type', function (LicenseTypeStrategy $strategy, LicenseType $type, string $moment) {
    $license = licenseFactoryFor($type)->suspended()->withoutParents()->make();

    $validity = $strategy->validate($license, $this->at->modify($moment));

    expect($validity->valid)->toBeFalse()
        ->and($validity->reason)->toBe(InvalidReason::Suspended)
        ->and($strategy->includesUpdatesOn($license, $this->at->modify($moment)))->toBeFalse();
})->with('license type strategies')->with([
    'before it starts' => '-1 day',
    'inside its window' => '+0 seconds',
    'years later' => '+10 years',
]);

test('status reasons take precedence over date reasons', function (LicenseTypeStrategy $strategy, LicenseType $type) {
    $pastDates = ['starts_at' => $this->at->subMonths(2), 'expires_at' => $this->at->subMonth()];
    $futureStart = ['starts_at' => $this->at->addDay()];

    expect($strategy->validate(licenseFactoryFor($type)->revoked()->withoutParents()->make($pastDates), $this->at)->reason)
        ->toBe(InvalidReason::Revoked)
        ->and($strategy->validate(licenseFactoryFor($type)->suspended()->withoutParents()->make($pastDates), $this->at)->reason)
        ->toBe(InvalidReason::Suspended)
        ->and($strategy->validate(licenseFactoryFor($type)->suspended()->withoutParents()->make($futureStart), $this->at)->reason)
        ->toBe(InvalidReason::Suspended)
        ->and($strategy->validate(licenseFactoryFor($type)->expired()->withoutParents()->make($futureStart), $this->at)->reason)
        ->toBe(InvalidReason::Expired);
})->with('license type strategies');

test('an expired status is reported as expired even before expires_at', function (LicenseTypeStrategy $strategy, LicenseType $type) {
    $license = licenseFactoryFor($type)->withoutParents()->make(['status' => LicenseStatus::Expired]);

    $validity = $strategy->validate($license, $this->at);

    expect($validity->valid)->toBeFalse()
        ->and($validity->reason)->toBe(InvalidReason::Expired);
})->with('license type strategies');

test('a license is not started before starts_at and started at starts_at', function (LicenseTypeStrategy $strategy, LicenseType $type) {
    $license = licenseFactoryFor($type)->withoutParents()->make(['starts_at' => $this->at]);

    expect($strategy->validate($license, $this->at->subSecond())->reason)->toBe(InvalidReason::NotStarted)
        ->and($strategy->validate($license, $this->at)->valid)->toBeTrue();
})->with('license type strategies');

test('a license with an expiration is expired from the exact expires_at instant', function (LicenseTypeStrategy $strategy, LicenseType $type) {
    $license = licenseFactoryFor($type)->withoutParents()->make();

    if ($license->expires_at === null) {
        $this->markTestSkipped("{$type->value} licenses have no expiration.");
    }

    $license->expires_at = $this->at->addDay();

    expect($strategy->validate($license, $this->at->addDay()->subSecond())->valid)->toBeTrue()
        ->and($strategy->validate($license, $this->at->addDay())->reason)->toBe(InvalidReason::Expired)
        ->and($strategy->validate($license, $this->at->addYear())->reason)->toBe(InvalidReason::Expired);
})->with('license type strategies');

test('updates are included until updates_until exclusive', function (LicenseTypeStrategy $strategy, LicenseType $type) {
    $license = licenseFactoryFor($type)->withoutParents()->make(['updates_until' => $this->at->addSecond()]);

    if (strategyNeverIncludesUpdates($strategy)) {
        expect($strategy->includesUpdatesOn($license, $this->at))->toBeFalse()
            ->and($strategy->includesUpdatesOn($license, $this->at->addSecond()))->toBeFalse();

        return;
    }

    expect($strategy->includesUpdatesOn($license, $this->at))->toBeTrue()
        ->and($strategy->includesUpdatesOn($license, $this->at->addSecond()))->toBeFalse();
})->with('license type strategies');

test('a null updates_until means updates follow validity', function (LicenseTypeStrategy $strategy, LicenseType $type) {
    $license = licenseFactoryFor($type)->withoutParents()->make(['updates_until' => null]);

    if (strategyNeverIncludesUpdates($strategy)) {
        expect($strategy->includesUpdatesOn($license, $this->at))->toBeFalse()
            ->and($strategy->includesUpdatesOn($license, $this->at->subYear()))->toBeFalse();

        return;
    }

    expect($strategy->includesUpdatesOn($license, $this->at))->toBeTrue()
        ->and($strategy->includesUpdatesOn($license, $this->at->subYear()))->toBeFalse();
})->with('license type strategies');

test('the result depends on the given instant not on the clock', function (LicenseTypeStrategy $strategy, LicenseType $type) {
    $license = licenseFactoryFor($type)->withoutParents()->make(['starts_at' => $this->at->addDay()]);

    $this->travelTo($this->at->addYears(5));

    expect($strategy->validate($license, $this->at)->reason)->toBe(InvalidReason::NotStarted)
        ->and($strategy->validate($license, $this->at->addDay())->valid)->toBeTrue();
})->with('license type strategies');
