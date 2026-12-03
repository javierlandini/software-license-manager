<?php

namespace App\Licensing;

use App\Models\License;
use Carbon\CarbonImmutable;

/**
 * Rules that depend on a license's type (perpetual, subscription, trial).
 *
 * Implementations never read the clock: the instant to evaluate is always passed in as $at.
 * Every implementation must be listed in tests/Datasets/LicenseTypeStrategies.php so it runs
 * the contract suite.
 */
interface LicenseTypeStrategy
{
    /**
     * Decide whether the license is valid at the given instant.
     *
     * A revoked or suspended license is never valid. Status reasons win over date reasons
     * (Revoked, Suspended, Expired by status, then NotStarted, then Expired by date). The validity
     * window is half-open: valid from starts_at (inclusive) until expires_at (exclusive).
     */
    public function validate(License $license, CarbonImmutable $at): LicenseValidity;

    /**
     * Whether a license of this type can be renewed (its expiration extended).
     */
    public function isRenewable(): bool;

    /**
     * Whether the license is entitled to software updates released at the given instant.
     *
     * Requires a valid license. A null updates_until means no separate updates cutoff
     * (updates follow validity); otherwise updates are included until updates_until (exclusive).
     * A type may instead never include updates (e.g. trials): then this is always false.
     */
    public function includesUpdatesOn(License $license, CarbonImmutable $at): bool;
}
