<?php

use App\Enums\LicenseType;
use App\Models\License;
use Database\Factories\LicenseFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
 // ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * The factory state that builds a currently valid license of the given type.
 */
function licenseFactoryFor(LicenseType $type): LicenseFactory
{
    return match ($type) {
        LicenseType::Perpetual => License::factory()->perpetual(),
        LicenseType::Subscription => License::factory()->subscription(),
        LicenseType::Trial => License::factory()->trial(),
    };
}

/**
 * Make (never persist) a license without touching the database.
 *
 * Parent factories (user, plan) are skipped and max_activations is given explicitly, because the
 * factory otherwise reads it from the plan with a query.
 *
 * @param  array<string, mixed>  $attributes
 */
function makeLicense(LicenseFactory $factory, array $attributes = []): License
{
    return $factory->withoutParents()->make(['max_activations' => 1, ...$attributes]);
}
