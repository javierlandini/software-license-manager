<?php

use App\Enums\InvalidReason;
use App\Licensing\SubscriptionStrategy;
use App\Models\License;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| SubscriptionStrategy
|--------------------------------------------------------------------------
|
| The contract suite runs this strategy with the default grace of 0 days. These tests cover
| the subscription-specific rules, including a grace period, which the contract's "expired
| from the exact expires_at instant" rule does not allow for.
|
*/

beforeEach(function () {
    DB::listen(fn ($query) => throw new RuntimeException("Domain tests must not query the database: {$query->sql}"));

    $this->at = CarbonImmutable::parse('2026-06-15 12:00:00');
    $this->travelTo($this->at);

    $this->expiresAt = $this->at->addMonth();
    $this->license = License::factory()->subscription()->withoutParents()->make([
        'starts_at' => $this->at->subMonth(),
        'expires_at' => $this->expiresAt,
        'updates_until' => null,
    ]);
});

test('a subscription is valid one second before expires_at', function () {
    $strategy = new SubscriptionStrategy;

    expect($strategy->validate($this->license, $this->expiresAt->subSecond())->valid)->toBeTrue()
        ->and($strategy->includesUpdatesOn($this->license, $this->expiresAt->subSecond()))->toBeTrue();
});

test('without grace a subscription is expired at the exact expires_at instant', function () {
    $strategy = new SubscriptionStrategy;

    expect($strategy->validate($this->license, $this->expiresAt)->reason)->toBe(InvalidReason::Expired)
        ->and($strategy->includesUpdatesOn($this->license, $this->expiresAt))->toBeFalse();
});

test('with grace a subscription is still valid at the exact expires_at instant', function () {
    $strategy = new SubscriptionStrategy(graceDays: 3);

    expect($strategy->validate($this->license, $this->expiresAt)->valid)->toBeTrue();
});

test('a subscription within the grace period is valid and includes updates', function () {
    $strategy = new SubscriptionStrategy(graceDays: 3);
    $withinGrace = $this->expiresAt->addDays(3)->subSecond();

    expect($strategy->validate($this->license, $withinGrace)->valid)->toBeTrue()
        ->and($strategy->validate($this->license, $withinGrace)->reason)->toBeNull()
        ->and($strategy->includesUpdatesOn($this->license, $withinGrace))->toBeTrue();
});

test('a subscription is expired from the exact end of the grace period', function () {
    $strategy = new SubscriptionStrategy(graceDays: 3);
    $graceEnd = $this->expiresAt->addDays(3);

    expect($strategy->validate($this->license, $graceEnd)->reason)->toBe(InvalidReason::Expired)
        ->and($strategy->includesUpdatesOn($this->license, $graceEnd))->toBeFalse();
});

test('a subscription after the grace period is expired', function () {
    $strategy = new SubscriptionStrategy(graceDays: 3);
    $afterGrace = $this->expiresAt->addDays(10);

    expect($strategy->validate($this->license, $afterGrace)->reason)->toBe(InvalidReason::Expired)
        ->and($strategy->includesUpdatesOn($this->license, $afterGrace))->toBeFalse();
});

test('the grace period does not change the license expires_at', function () {
    (new SubscriptionStrategy(graceDays: 3))->validate($this->license, $this->at);

    expect($this->license->expires_at->equalTo($this->expiresAt))->toBeTrue();
});

test('the grace period does not override a suspended or revoked status', function () {
    $strategy = new SubscriptionStrategy(graceDays: 3);
    $withinGrace = $this->expiresAt->addDay();
    $dates = ['starts_at' => $this->at->subMonth(), 'expires_at' => $this->expiresAt];

    expect($strategy->validate(License::factory()->subscription()->suspended()->withoutParents()->make($dates), $withinGrace)->reason)
        ->toBe(InvalidReason::Suspended)
        ->and($strategy->validate(License::factory()->subscription()->revoked()->withoutParents()->make($dates), $withinGrace)->reason)
        ->toBe(InvalidReason::Revoked);
});

test('updates_until still cuts off updates during the grace period', function () {
    $strategy = new SubscriptionStrategy(graceDays: 3);
    $this->license->updates_until = $this->expiresAt;

    expect($strategy->validate($this->license, $this->expiresAt->addDay())->valid)->toBeTrue()
        ->and($strategy->includesUpdatesOn($this->license, $this->expiresAt->addDay()))->toBeFalse();
});

test('a subscription is renewable', function () {
    expect((new SubscriptionStrategy)->isRenewable())->toBeTrue();
});

test('the grace period cannot be negative', function () {
    new SubscriptionStrategy(graceDays: -1);
})->throws(InvalidArgumentException::class);

test('the result is the same when the instant is given in a non utc timezone', function () {
    $strategy = new SubscriptionStrategy;
    $justBefore = $this->expiresAt->subSecond()->setTimezone('America/Argentina/Buenos_Aires');
    $atExpiry = $this->expiresAt->setTimezone('Asia/Tokyo');

    expect($justBefore->format('H:i:s'))->not->toBe($this->expiresAt->subSecond()->format('H:i:s'))
        ->and($strategy->validate($this->license, $justBefore)->valid)->toBeTrue()
        ->and($strategy->validate($this->license, $atExpiry)->reason)->toBe(InvalidReason::Expired);
});

test('grace days are counted in utc across a daylight saving change', function () {
    $strategy = new SubscriptionStrategy(graceDays: 2);
    $license = License::factory()->subscription()->withoutParents()->make([
        'starts_at' => CarbonImmutable::parse('2026-02-01 00:00:00'),
        'expires_at' => CarbonImmutable::parse('2026-03-07 12:00:00'),
    ]);

    // New York moves to daylight saving time on 2026-03-08: two local days would end at 11:00 UTC.
    $graceEnd = CarbonImmutable::parse('2026-03-09 12:00:00');

    expect($strategy->validate($license, $graceEnd->subSecond()->setTimezone('America/New_York'))->valid)->toBeTrue()
        ->and($strategy->validate($license, $graceEnd->setTimezone('America/New_York'))->reason)->toBe(InvalidReason::Expired);
});
