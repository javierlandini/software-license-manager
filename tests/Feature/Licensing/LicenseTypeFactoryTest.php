<?php

use App\Enums\LicenseType;
use App\Licensing\LicenseTypeFactory;
use App\Licensing\LicenseTypeStrategy;
use App\Licensing\PerpetualStrategy;
use App\Licensing\SubscriptionStrategy;
use App\Licensing\TrialStrategy;
use App\Models\License;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The strategy class each license type must map to.
 *
 * @return array<string, class-string<LicenseTypeStrategy>>
 */
function expectedStrategyClasses(): array
{
    return [
        LicenseType::Perpetual->value => PerpetualStrategy::class,
        LicenseType::Subscription->value => SubscriptionStrategy::class,
        LicenseType::Trial->value => TrialStrategy::class,
    ];
}

beforeEach(function () {
    DB::listen(fn ($query) => throw new RuntimeException("Domain tests must not query the database: {$query->sql}"));
});

test('every license type has a strategy', function () {
    $factory = new LicenseTypeFactory;

    foreach (LicenseType::cases() as $type) {
        expect($factory->for($type))->toBeInstanceOf(LicenseTypeStrategy::class);
    }
});

test('every license type maps to its expected strategy class', function () {
    $factory = new LicenseTypeFactory;

    foreach (LicenseType::cases() as $type) {
        expect(expectedStrategyClasses())->toHaveKey($type->value)
            ->and($factory->for($type))->toBeInstanceOf(expectedStrategyClasses()[$type->value]);
    }

    expect(expectedStrategyClasses())->toHaveCount(count(LicenseType::cases()));
});

test('the subscription strategy from the factory has no grace period', function () {
    $expiresAt = CarbonImmutable::parse('2026-02-01 00:00:00');
    $license = License::factory()->subscription()->withoutParents()->make([
        'starts_at' => $expiresAt->subMonth(),
        'expires_at' => $expiresAt,
    ]);

    $strategy = (new LicenseTypeFactory)->for(LicenseType::Subscription);

    expect($strategy->validate($license, $expiresAt->subSecond())->valid)->toBeTrue()
        ->and($strategy->validate($license, $expiresAt)->valid)->toBeFalse();
});

test('the container resolves the factory as a singleton', function () {
    expect(app()->isShared(LicenseTypeFactory::class))->toBeTrue()
        ->and(app(LicenseTypeFactory::class))->toBeInstanceOf(LicenseTypeFactory::class)
        ->and(app(LicenseTypeFactory::class))->toBe(app(LicenseTypeFactory::class));
});
