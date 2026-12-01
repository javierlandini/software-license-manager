<?php

use App\Enums\LicenseType;
use App\Licensing\LicenseTypeStrategy;
use Tests\Support\Licensing\WindowedTestStrategy;

/**
 * Every LicenseTypeStrategy must be listed here so it runs the contract suite
 * (tests/Feature/Licensing/LicenseTypeStrategyContractTest.php).
 *
 * Each entry is the strategy (a closure, resolved per test) and the license type it handles;
 * the contract builds its licenses with makeLicense() from that type's factory state.
 */
dataset('license type strategies', [
    'test-only windowed strategy' => [fn (): LicenseTypeStrategy => new WindowedTestStrategy, LicenseType::Subscription],
]);
