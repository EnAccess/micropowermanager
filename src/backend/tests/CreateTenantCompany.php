<?php

namespace Tests;

use App\Models\Company;
use App\Services\CompanyDatabaseService;
use App\Services\DatabaseProxyManagerService;
use Illuminate\Support\Facades\ParallelTesting;

class TestCompany {
    public const TEST_COMPANY_NAME = 'Test Company';
    public const TEST_COMPANY_DATABASE_NAME = 'TestCompany_1';
    public const TEST_COMPANY_PASSWORD = '123123';
    public const TEST_COMPANY_ADMIN_EMAIL = 'test@example.com';
    public const TEST_COMPANY_ID = 1;

    /**
     * Each parallel test worker gets its own tenant database, mirroring how Laravel
     * suffixes the central test database per worker.
     */
    public static function databaseName(): string {
        $token = ParallelTesting::token();

        return $token ? self::TEST_COMPANY_DATABASE_NAME.'_test_'.$token : self::TEST_COMPANY_DATABASE_NAME;
    }
}

trait CreateTenantCompany {
    protected int $companyId = TestCompany::TEST_COMPANY_ID;

    protected function buildTenantConnection(): void {
        resolve(DatabaseProxyManagerService::class)->buildDatabaseConnectionTestCompany(TestCompany::databaseName());
    }

    /**
     * Only inserts central records. The tenant database itself is created and migrated once per
     * process in RefreshMultipleDatabases, because DDL like CREATE DATABASE implicitly commits the
     * open central transaction and would leak rows between tests.
     */
    protected function setUpCreateTenantCompany(): void {
        $this->buildTenantConnection();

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
