<?php

use App\Enums\LicenseEventType;
use App\Models\License;
use App\Models\LicenseEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

test('license events can be created', function () {
    $licenseEvent = LicenseEvent::factory()->create();

    expect(LicenseEvent::sole()->is($licenseEvent))->toBeTrue();
});

test('updating a license event throws', function () {
    $licenseEvent = LicenseEvent::factory()->create();

    $licenseEvent->update(['type' => LicenseEventType::Revoked]);
})->throws(LogicException::class, 'License events are append-only and cannot be updated.');

test('saving an existing license event throws even without changes', function () {
    $licenseEvent = LicenseEvent::factory()->create();

    $licenseEvent->save();
})->throws(LogicException::class, 'License events are append-only and cannot be updated.');

test('updating a license event leaves the stored row unchanged', function () {
    $licenseEvent = LicenseEvent::factory()->create(['metadata' => ['reason' => 'original']]);

    try {
        $licenseEvent->update(['metadata' => ['reason' => 'tampered']]);
    } catch (LogicException) {
        //
    }

    expect($licenseEvent->fresh()->metadata)->toBe(['reason' => 'original']);
});

test('deleting a license event throws', function () {
    $licenseEvent = LicenseEvent::factory()->create();

    $licenseEvent->delete();
})->throws(LogicException::class, 'License events are append-only and cannot be deleted.');

test('destroying a license event by id throws and keeps the row', function () {
    $licenseEvent = LicenseEvent::factory()->create();

    expect(fn () => LicenseEvent::destroy($licenseEvent->id))
        ->toThrow(LogicException::class, 'License events are append-only and cannot be deleted.')
        ->and(LicenseEvent::count())->toBe(1);
});

test('the append only guard still applies when events are faked or muted', function () {
    $licenseEvent = LicenseEvent::factory()->create();
    Event::fake();

    expect(fn () => $licenseEvent->update(['type' => LicenseEventType::Revoked]))
        ->toThrow(LogicException::class)
        ->and(fn () => $licenseEvent->saveQuietly())->toThrow(LogicException::class)
        ->and(fn () => $licenseEvent->deleteQuietly())->toThrow(LogicException::class)
        ->and(LicenseEvent::count())->toBe(1);
});

test('deleting a license cascades to its events in the database', function () {
    $license = License::factory()->create();
    LicenseEvent::factory(2)->for($license)->create();

    $license->delete();

    expect(LicenseEvent::count())->toBe(0);
});

test('deleting the actor nulls the actor on its events in the database', function () {
    $admin = User::factory()->admin()->create();
    $licenseEvent = LicenseEvent::factory()->for($admin, 'actor')->create();

    $admin->delete();

    expect($licenseEvent->fresh()->actor_id)->toBeNull();
});
