<?php

namespace App\Licensing;

use App\Enums\InvalidReason;

/**
 * The result of validating a license at a given instant.
 *
 * Invariant: $reason is null if and only if $valid is true.
 */
final readonly class LicenseValidity
{
    private function __construct(
        public bool $valid,
        public ?InvalidReason $reason,
    ) {}

    public static function valid(): self
    {
        return new self(true, null);
    }

    public static function invalid(InvalidReason $reason): self
    {
        return new self(false, $reason);
    }
}
