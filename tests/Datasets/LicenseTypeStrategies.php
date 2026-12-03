<?php

use App\Enums\LicenseType;
use App\Licensing\LicenseTypeStrategy;
use App\Licensing\PerpetualStrategy;
use App\Licensing\SubscriptionStrategy;
use Tests\Support\Licensing\WindowedTestStrategy;

/**
 * Every LicenseTypeStrategy must be listed here so it runs the contract suite
 * (tests/Feature/Licensing/LicenseTypeStrategyContractTest.php).
 *
 * Each entry is the strategy (a closure, resolved per test) and the license type it handles;
 * the contract makes its licenses from that type's factory state (licenseFactoryFor() in
 * tests/Pest.php) with withoutParents(), so no query runs.
 */
dataset('license type strategies', [
    'test-only windowed strategy' => [fn (): LicenseTypeStrategy => new WindowedTestStrategy, LicenseType::Subscription],
    'subscription' => [fn (): LicenseTypeStrategy => new SubscriptionStrategy, LicenseType::Subscription],
    'perpetual' => [fn (): LicenseTypeStrategy => new PerpetualStrategy, LicenseType::Perpetual],
]);
