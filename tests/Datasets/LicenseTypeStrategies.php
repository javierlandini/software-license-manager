<?php

use App\Enums\LicenseType;
use App\Licensing\LicenseTypeStrategy;
use App\Licensing\PerpetualStrategy;
use App\Licensing\SubscriptionStrategy;
use App\Licensing\TrialStrategy;
use Tests\Support\Licensing\WindowedTestStrategy;

/**
 * Every LicenseTypeStrategy must be listed here so it runs the contract suite
 * (tests/Feature/Licensing/LicenseTypeStrategyContractTest.php).
 *
 * Each entry is the strategy (a closure, resolved per test) and the license type it handles;
 * the contract makes its licenses from that type's factory state (licenseFactoryFor() in
 * tests/Pest.php) with withoutParents(), so no query runs.
 *
 * Entries always have exactly these two elements: some contract tests combine this dataset with
 * another one, and Pest appends that dataset's values after these, so a third element would
 * shift them. A strategy that never includes updates is marked in strategyNeverIncludesUpdates()
 * below instead.
 */
dataset('license type strategies', [
    'test-only windowed strategy' => [fn (): LicenseTypeStrategy => new WindowedTestStrategy, LicenseType::Subscription],
    'trial strategy' => [fn (): LicenseTypeStrategy => new TrialStrategy, LicenseType::Trial],
    'subscription' => [fn (): LicenseTypeStrategy => new SubscriptionStrategy, LicenseType::Subscription],
    'perpetual' => [fn (): LicenseTypeStrategy => new PerpetualStrategy, LicenseType::Perpetual],
]);

/**
 * Whether the strategy declares that it never includes updates (e.g. trials).
 *
 * For these strategies the contract's update tests check that includesUpdatesOn() is always
 * false; every other strategy must include updates while valid. Add the strategy class here,
 * not to its dataset entry.
 */
function strategyNeverIncludesUpdates(LicenseTypeStrategy $strategy): bool
{
    return in_array($strategy::class, [
        TrialStrategy::class,
    ], true);
}
