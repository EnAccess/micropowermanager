<?php

namespace Tests;

use App\Models\Company;
use App\Services\CompanyDatabaseService;
use Illuminate\Support\Facades\ParallelTesting;

class TestCompany {
    public const TEST_COMPANY_NAME = 'Test Company';
    public const TEST_COMPANY_PASSWORD = '123123';
    public const TEST_COMPANY_ADMIN_EMAIL = 'test@example.com';
    public const TEST_COMPANY_ID = 1;

    /**
     * Each parallel test process gets its own tenant database, suffixed like Laravel suffixes the
     * central database, so processes never drop or write each other's tenant tables.
     */
    public static function databaseName(): string {
        $token = ParallelTesting::token();

        return $token === false ? 'TestCompany_1' : 'TestCompany_1_test_'.$token;
    }
}

/**
 * Turns the schema prepared by RefreshMpmDatabases into a consistent MPM setup by inserting the
 * central records that link the test company to the conventionally named tenant database.
 *
 * This is deliberately a slimmed-down version of CompanyRegistrationService::register(), which
 * additionally creates and migrates the database, creates the admin user and sends emails.
 *
 * Here only plain inserts run, inside the test's transaction. Keep these records in sync whenever
 * register() changes which central records a company needs.
 */
trait CreateTenantCompany {
    protected int $companyId = TestCompany::TEST_COMPANY_ID;

    /**
     * Laravel calls this for every test by convention (`setUp` + trait name, see
     * InteractsWithTestCaseLifecycle::setUpTraits()), so it must not be called explicitly.
     */
    protected function setUpCreateTenantCompany(): void {
        // Fixed id because factories such as UserFactory reference the company by a constant id.
        Company::query()->forceCreate([
            'id' => TestCompany::TEST_COMPANY_ID,
            'name' => TestCompany::TEST_COMPANY_NAME,
            'address' => 'Sample Test Address',
            'phone' => '+255000456789',
            'country_id' => -1,
            'email' => TestCompany::TEST_COMPANY_ADMIN_EMAIL,
        ]);

        resolve(CompanyDatabaseService::class)->createRecord([
            'company_id' => TestCompany::TEST_COMPANY_ID,
            'database_name' => TestCompany::databaseName(),
        ]);
    }
}
