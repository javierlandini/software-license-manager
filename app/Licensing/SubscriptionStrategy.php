<?php

namespace App\Licensing;

use App\Enums\InvalidReason;
use App\Enums\LicenseStatus;
use App\Models\License;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Rules for subscription licenses.
 *
 * A subscription is valid from starts_at (inclusive) until expires_at (exclusive), extended by
 * an optional grace period of whole days. The grace period ends at expires_at + $graceDays days,
 * counted in UTC (24-hour days), and that end is exclusive. During the grace period the license
 * is reported as valid and still includes updates. With the default grace of 0 the license is
 * expired from the exact expires_at instant, as the LicenseTypeStrategy contract requires.
 *
 * All comparisons are between instants, so the timezone of $at or of the stored dates never
 * changes the result.
 */
final class SubscriptionStrategy implements LicenseTypeStrategy
{
    /**
     * @param  int  $graceDays  Whole days a subscription stays valid after expires_at (default 0).
     *
     * @throws InvalidArgumentException When $graceDays is negative.
     */
    public function __construct(private int $graceDays = 0)
    {
        if ($graceDays < 0) {
            throw new InvalidArgumentException("The grace period cannot be negative, {$graceDays} days given.");
        }
    }

    public function validate(License $license, CarbonImmutable $at): LicenseValidity
    {
        $statusReason = match ($license->status) {
            LicenseStatus::Revoked => InvalidReason::Revoked,
            LicenseStatus::Suspended => InvalidReason::Suspended,
            LicenseStatus::Expired => InvalidReason::Expired,
            LicenseStatus::Active => null,
        };

        if ($statusReason !== null) {
            return LicenseValidity::invalid($statusReason);
        }

        if ($at->lt($license->starts_at)) {
            return LicenseValidity::invalid(InvalidReason::NotStarted);
        }

        $validUntil = $this->validUntil($license);

        if ($validUntil !== null && $at->gte($validUntil)) {
            return LicenseValidity::invalid(InvalidReason::Expired);
        }

        return LicenseValidity::valid();
    }

    public function isRenewable(): bool
    {
        return true;
    }

    public function includesUpdatesOn(License $license, CarbonImmutable $at): bool
    {
        if (! $this->validate($license, $at)->valid) {
            return false;
        }

        return $license->updates_until === null || $at->lt($license->updates_until);
    }

    /**
     * The exclusive instant at which the license stops being valid: expires_at plus the grace
     * period, in UTC. Null when the license has no expiration.
     */
    private function validUntil(License $license): ?CarbonImmutable
    {
        if ($license->expires_at === null) {
            return null;
        }

        return CarbonImmutable::instance($license->expires_at)->utc()->addDays($this->graceDays);
    }
}
