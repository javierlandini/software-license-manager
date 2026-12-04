<?php

namespace App\Licensing;

use App\Enums\LicenseEventType;
use App\Events\LicenseEventRecorded;
use App\Models\License;
use App\Models\LicenseEvent;
use App\Models\User;

/**
 * The single entry point for writing to a license's append-only audit log.
 *
 * Stores a LicenseEvent and dispatches LicenseEventRecorded. A null actor records a system
 * event (scheduler, payment webhook, client machine). The event's created_at is set by
 * Eloquent's timestamps when the row is inserted.
 */
final class RecordLicenseEvent
{
    /**
     * @param  array<string, mixed>  $metadata  Extra context stored as JSON (e.g. `['reason' => 'chargeback']`);
     *                                          an empty array is stored as null.
     */
    public function handle(
        License $license,
        LicenseEventType $type,
        ?User $actor = null,
        array $metadata = [],
    ): LicenseEvent {
        $licenseEvent = $license->events()->create([
            'actor_id' => $actor?->id,
            'type' => $type,
            'metadata' => $metadata === [] ? null : $metadata,
        ]);

        LicenseEventRecorded::dispatch($licenseEvent);

        return $licenseEvent;
    }
}
