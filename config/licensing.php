<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Subscription Grace Period
    |--------------------------------------------------------------------------
    |
    | Whole days a subscription license stays valid after its expires_at,
    | passed to SubscriptionStrategy by LicenseTypeFactory. Negative values
    | are rejected. The actual grace period is still an open product
    | question (see "Open questions" in CLAUDE.md), so it defaults to 0.
    |
    */

    'subscription_grace_days' => (int) env('LICENSE_SUBSCRIPTION_GRACE_DAYS', 0),

];
