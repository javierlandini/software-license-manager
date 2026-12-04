<?php

use App\Enums\LicenseEventType;
use App\Events\LicenseEventRecorded;
use App\Licensing\RecordLicenseEvent;
use App\Models\License;
use App\Models\LicenseEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

test('recording an event stores it with its actor and metadata', function () {
    $license = License::factory()->create();
    $admin = User::factory()->admin()->create();
    Event::fake([LicenseEventRecorded::class]);

    $licenseEvent = app(RecordLicenseEvent::class)->handle(
        $license,
        LicenseEventType::Suspended,
        $admin,
        ['reason' => 'chargeback'],
    );

    $stored = LicenseEvent::sole();
    expect($stored->is($licenseEvent))->toBeTrue()
        ->and($stored->license->is($license))->toBeTrue()
        ->and($stored->actor->is($admin))->toBeTrue()
        ->and($stored->type)->toBe(LicenseEventType::Suspended)
        ->and($stored->metadata)->toBe(['reason' => 'chargeback'])
        ->and($stored->created_at)->not->toBeNull();
});

test('recording an event dispatches license event recorded with the stored event', function () {
    $license = License::factory()->create();
    Event::fake([LicenseEventRecorded::class]);

    $licenseEvent = app(RecordLicenseEvent::class)->handle($license, LicenseEventType::Activated);

    Event::assertDispatchedOnce(LicenseEventRecorded::class);
    Event::assertDispatched(
        LicenseEventRecorded::class,
        fn (LicenseEventRecorded $recorded): bool => $recorded->licenseEvent->is($licenseEvent)
            && $recorded->licenseEvent->type === LicenseEventType::Activated,
    );
});

test('an event without an actor is a system event', function () {
    $license = License::factory()->create();
    Event::fake([LicenseEventRecorded::class]);

    $licenseEvent = app(RecordLicenseEvent::class)->handle($license, LicenseEventType::Expired);

    expect($licenseEvent->fresh()->actor_id)->toBeNull()
        ->and($licenseEvent->fresh()->actor)->toBeNull();
    Event::assertDispatched(
        LicenseEventRecorded::class,
        fn (LicenseEventRecorded $recorded): bool => $recorded->licenseEvent->actor_id === null,
    );
});

test('empty metadata is stored as null', function () {
    $license = License::factory()->create();
    Event::fake([LicenseEventRecorded::class]);

    $licenseEvent = app(RecordLicenseEvent::class)->handle($license, LicenseEventType::Issued);

    expect($licenseEvent->fresh()->metadata)->toBeNull();
});

test('an event recorded inside a rolled back transaction is not dispatched', function () {
    $license = License::factory()->create();
    Event::fake([LicenseEventRecorded::class]);

    try {
        DB::transaction(function () use ($license): void {
            app(RecordLicenseEvent::class)->handle($license, LicenseEventType::Revoked);

            throw new RuntimeException('Roll back.');
        });
    } catch (RuntimeException) {
        //
    }

    expect(LicenseEvent::count())->toBe(0);
    Event::assertNotDispatched(LicenseEventRecorded::class);
});

test('an event recorded inside a transaction is dispatched once it commits', function () {
    $license = License::factory()->create();
    Event::fake([LicenseEventRecorded::class]);

    DB::transaction(function () use ($license): void {
        app(RecordLicenseEvent::class)->handle($license, LicenseEventType::Renewed);

        Event::assertNotDispatched(LicenseEventRecorded::class);
    });

    Event::assertDispatchedOnce(LicenseEventRecorded::class);
});
