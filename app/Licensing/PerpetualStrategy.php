<?php

namespace App\Licensing;

use App\Enums\InvalidReason;
use App\Enums\LicenseStatus;
use App\Models\License;
use Carbon\CarbonImmutable;

/**
 * Rules for perpetual licenses: valid from starts_at with no expiry while active, not renewable,
 * and entitled to updates until updates_until.
 *
 * Perpetual licenses are issued with a null expires_at. If one carries an expires_at anyway
 * (for example, set by an admin), it is honoured as the end of the validity window, as the
 * LicenseTypeStrategy contract describes, instead of being silently ignored.
 */
final class PerpetualStrategy implements LicenseTypeStrategy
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

    public function isRenewable(): bool
    {
        return false;
    }

    public function includesUpdatesOn(License $license, CarbonImmutable $at): bool
    {
        if (! $this->validate($license, $at)->valid) {
            return false;
        }

        return $license->updates_until === null || $at->lt($license->updates_until);
    }
}
