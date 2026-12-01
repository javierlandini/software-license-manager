<?php

namespace Tests\Support\Licensing;

use App\Enums\InvalidReason;
use App\Enums\LicenseStatus;
use App\Licensing\LicenseTypeStrategy;
use App\Licensing\LicenseValidity;
use App\Models\License;
use Carbon\CarbonImmutable;

/**
 * Test-only strategy that applies just the rules shared by every license type.
 *
 * It exists to exercise the contract suite until the real strategies are written.
 */
final class WindowedTestStrategy implements LicenseTypeStrategy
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
