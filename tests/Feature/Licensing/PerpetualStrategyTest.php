<?php

use App\Enums\InvalidReason;
use App\Licensing\PerpetualStrategy;
use App\Models\License;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    DB::listen(fn ($query) => throw new RuntimeException("Domain tests must not query the database: {$query->sql}"));

    $this->at = CarbonImmutable::parse('2026-06-15 12:00:00');
    $this->travelTo($this->at);

    $this->strategy = new PerpetualStrategy;
});

test('a perpetual license is not started before starts_at', function () {
    $license = License::factory()->perpetual()->withoutParents()->make(['starts_at' => $this->at->addDay()]);

    $validity = $this->strategy->validate($license, $this->at);

    expect($validity->valid)->toBeFalse()
        ->and($validity->reason)->toBe(InvalidReason::NotStarted)
        ->and($this->strategy->includesUpdatesOn($license, $this->at))->toBeFalse();
});

test('a perpetual license is still valid 100 years later', function () {
    $license = License::factory()->perpetual()->withoutParents()->make(['starts_at' => $this->at]);

    $validity = $this->strategy->validate($license, $this->at->addYears(100));

    expect($license->expires_at)->toBeNull()
        ->and($validity->valid)->toBeTrue()
        ->and($validity->reason)->toBeNull();
});

test('a perpetual license with updates_until in the past is valid but without updates', function () {
    $license = License::factory()->perpetual()->withoutParents()->make([
        'starts_at' => $this->at->subYears(2),
        'updates_until' => $this->at->subYear(),
    ]);

    expect($this->strategy->validate($license, $this->at)->valid)->toBeTrue()
        ->and($this->strategy->includesUpdatesOn($license, $this->at))->toBeFalse();
});

test('a perpetual license includes updates before updates_until', function () {
    $license = License::factory()->perpetual()->withoutParents()->make([
        'starts_at' => $this->at->subMonth(),
        'updates_until' => $this->at->addMonth(),
    ]);

    expect($this->strategy->includesUpdatesOn($license, $this->at))->toBeTrue();
});

test('a suspended perpetual license is invalid', function () {
    $license = License::factory()->perpetual()->suspended()->withoutParents()->make();

    $validity = $this->strategy->validate($license, $this->at);

    expect($validity->valid)->toBeFalse()
        ->and($validity->reason)->toBe(InvalidReason::Suspended)
        ->and($this->strategy->includesUpdatesOn($license, $this->at))->toBeFalse();
});

test('a revoked perpetual license is invalid', function () {
    $license = License::factory()->perpetual()->revoked()->withoutParents()->make();

    $validity = $this->strategy->validate($license, $this->at);

    expect($validity->valid)->toBeFalse()
        ->and($validity->reason)->toBe(InvalidReason::Revoked)
        ->and($this->strategy->includesUpdatesOn($license, $this->at))->toBeFalse();
});

test('a perpetual license is not renewable', function () {
    expect($this->strategy->isRenewable())->toBeFalse();
});

test('a perpetual license honours an explicit expires_at', function () {
    $license = License::factory()->perpetual()->withoutParents()->make([
        'starts_at' => $this->at->subYear(),
        'expires_at' => $this->at->addDay(),
    ]);

    expect($this->strategy->validate($license, $this->at)->valid)->toBeTrue()
        ->and($this->strategy->validate($license, $this->at->addDay())->reason)->toBe(InvalidReason::Expired);
});
