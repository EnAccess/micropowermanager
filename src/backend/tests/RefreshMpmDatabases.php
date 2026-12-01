<?php

namespace Tests;

use App\Helpers\RolesPermissionsPopulator;
use App\Services\DatabaseProxyManagerService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Prepares the central and the tenant test database and isolates every test in transactions.
 *
 * Laravel's own RefreshDatabase trait only handles the default connection. This trait extends it to
 * both MPM connections:
 * - Once per PHP process it runs all DDL and migrations: `migrate:fresh` on the central database,
 *   then drop, create and migrate of the tenant database, named by the test company convention
 *   (TestCompany::TEST_COMPANY_DATABASE_NAME). It also seeds the default roles and permissions
 *   every tenant needs. Running this once per process keeps it cheap, and it has to happen before
 *   any transaction is opened because MySQL implicitly commits an open transaction on DDL.
 * - Before every test it points the `tenant` connection at that database and opens a transaction
 *   on both connections, rolled back when the test finishes.
 *
 * The result is a structurally complete schema: every table exists in both databases. It is not
 * yet a consistent MPM setup, because no central record links a company to the tenant database.
 * Creating those records is the responsibility of CreateTenantCompany.
 */
trait RefreshMpmDatabases {
    use RefreshDatabase;

    /**
     * Overrides RefreshDatabase::refreshTestDatabase(), which would only migrate the default connection.
     */
    protected function refreshTestDatabase(): void {
        $this->buildTenantConnection();

        if (!RefreshDatabaseState::$migrated) {
            Artisan::call(
                'migrate:fresh',
                ['--database' => 'micro_power_manager', '--path' => '/database/migrations/']
            );

            $this->recreateTenantDatabase();

            resolve(Kernel::class)->setArtisan(null);

            RefreshDatabaseState::$migrated = true;
        }

        $this->beginDatabaseTransaction();
    }

    /**
     * Drops and recreates the tenant database instead of migrating it incrementally, so a database
     * left over from an older branch can never hide a missing or changed tenant migration.
     */
    private function recreateTenantDatabase(): void {
        $centralSchema = Schema::connection('micro_power_manager');
        $centralSchema->dropDatabaseIfExists(TestCompany::TEST_COMPANY_DATABASE_NAME);
        $centralSchema->createDatabase(TestCompany::TEST_COMPANY_DATABASE_NAME);

        Artisan::call(
            'migrate',
            ['--database' => 'tenant', '--path' => '/database/migrations/tenant']
        );

        RolesPermissionsPopulator::populate();
    }

    /**
     * The `tenant` connection is empty in the testing config, so it is pointed at the test
     * company's database here.
     */
    private function buildTenantConnection(): void {
        resolve(DatabaseProxyManagerService::class)->buildDatabaseConnectionTestCompany(TestCompany::TEST_COMPANY_DATABASE_NAME);
    }

    /**
     * Overrides RefreshDatabase::beginDatabaseTransaction(), which would only wrap the default connection.
     */
    public function beginDatabaseTransaction(): void {
        DB::connection('micro_power_manager')->beginTransaction();
        DB::connection('tenant')->beginTransaction();

        $this->beforeApplicationDestroyed(function () {
            DB::connection('tenant')->rollBack();
            DB::connection('micro_power_manager')->rollBack();
        });
    }
}
