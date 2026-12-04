<?php

namespace App\Events;

use App\Models\LicenseEvent;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Dispatched once a LicenseEvent has been stored by RecordLicenseEvent.
 *
 * Dispatched only after the surrounding database transaction commits (immediately when there
 * is none), so listeners such as the cache (#31) and webhooks (#36) never react to an audit
 * entry that was rolled back.
 */
class LicenseEventRecorded implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public LicenseEvent $licenseEvent) {}
}
