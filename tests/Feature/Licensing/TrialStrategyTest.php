<?php

use App\Enums\InvalidReason;
use App\Licensing\TrialStrategy;
use App\Models\License;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    DB::listen(fn ($query) => throw new RuntimeException("Domain tests must not query the database: {$query->sql}"));

    $this->at = CarbonImmutable::parse('2026-06-15 12:00:00');
    $this->travelTo($this->at);

    $this->strategy = new TrialStrategy;
});

test('a trial is valid until the last second before expires_at', function () {
    $license = License::factory()->trial()->withoutParents()->make([
        'starts_at' => $this->at->subDays(14),
        'expires_at' => $this->at,
    ]);

    $validity = $this->strategy->validate($license, $this->at->subSecond());

    expect($validity->valid)->toBeTrue()
        ->and($validity->reason)->toBeNull();
});

test('a trial is expired from the exact expires_at instant', function () {
    $license = License::factory()->trial()->withoutParents()->make([
        'starts_at' => $this->at->subDays(14),
        'expires_at' => $this->at,
    ]);

    $validity = $this->strategy->validate($license, $this->at);

    expect($validity->valid)->toBeFalse()
        ->and($validity->reason)->toBe(InvalidReason::Expired);
});

test('a trial is not renewable', function () {
    expect($this->strategy->isRenewable())->toBeFalse();
});

test('a valid trial never includes updates even with a future updates_until', function () {
    $license = License::factory()->trial()->withoutParents()->make([
        'updates_until' => $this->at->addYear(),
    ]);

    expect($this->strategy->validate($license, $this->at)->valid)->toBeTrue()
        ->and($this->strategy->includesUpdatesOn($license, $this->at))->toBeFalse();
});
