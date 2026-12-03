<?php

namespace App\Licensing;

use App\Enums\LicenseType;

/**
 * Returns the LicenseTypeStrategy that holds the rules for a LicenseType.
 *
 * Registered as a singleton in AppServiceProvider; type-hint it to get it injected. The mapping
 * is an exhaustive match with no default arm, so a LicenseType case without a strategy throws
 * an UnhandledMatchError instead of silently falling back to another type's rules.
 *
 * Adding a license type means touching only the LicenseType enum, the new strategy class and
 * the match below (plus its line in the contract dataset, tests/Datasets/LicenseTypeStrategies.php).
 */
final class LicenseTypeFactory
{
    /**
     * @param  int  $subscriptionGraceDays  Grace days passed to SubscriptionStrategy (config
     *                                      licensing.subscription_grace_days when resolved from
     *                                      the container).
     */
    public function __construct(private int $subscriptionGraceDays = 0) {}

    /**
     * The strategy for the given license type. Strategies are stateless, so a new instance is
     * returned on each call.
     */
    public function for(LicenseType $type): LicenseTypeStrategy
    {
        return match ($type) {
            LicenseType::Perpetual => new PerpetualStrategy,
            LicenseType::Subscription => new SubscriptionStrategy($this->subscriptionGraceDays),
            LicenseType::Trial => new TrialStrategy,
        };
    }
}
