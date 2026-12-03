<?php

namespace App\Licensing;

use App\Enums\InvalidReason;
use App\Enums\LicenseStatus;
use App\Models\License;
use Carbon\CarbonImmutable;

/**
 * Rules for trial licenses.
 *
 * A trial is valid from starts_at until expires_at (exclusive), which is set at issuance from
 * the plan's trial_days. It cannot be renewed and never includes software updates.
 */
final class TrialStrategy implements LicenseTypeStrategy
{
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

        if ($license->expires_at !== null && $at->gte($license->expires_at)) {
            return LicenseValidity::invalid(InvalidReason::Expired);
        }

        return LicenseValidity::valid();
    }

    /**
     * A trial cannot be extended; it is converted to a paid license instead.
     */
    public function isRenewable(): bool
    {
        return false;
    }

    /**
     * A trial never includes updates, whatever its validity or updates_until.
     */
    public function includesUpdatesOn(License $license, CarbonImmutable $at): bool
    {
        return false;
    }
}
