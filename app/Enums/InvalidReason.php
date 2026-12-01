<?php

namespace App\Enums;

/**
 * Why a license is not valid at a given instant.
 *
 * When several reasons apply, a strategy reports the first one in this order:
 * Revoked, Suspended, Expired (by status), NotStarted, Expired (by date).
 */
enum InvalidReason: string
{
    /** The instant is before the license's starts_at. */
    case NotStarted = 'not_started';

    /** The license status is expired, or the instant is at or after expires_at. */
    case Expired = 'expired';

    /** The license status is suspended. */
    case Suspended = 'suspended';

    /** The license status is revoked. */
    case Revoked = 'revoked';
}
