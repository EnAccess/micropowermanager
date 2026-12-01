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
 * Gives every test a clean central database and a clean tenant database.
 *
 * Laravel's own RefreshDatabase trait only knows the default connection: it migrates the default
 * migration path and wraps only that connection in a transaction. On its own it would never create
 * or migrate the tenant database and would leave tenant writes from one test visible to the next.
 *
 * This trait extends RefreshDatabase for both MPM databases:
 * - Once per PHP process: it runs `migrate:fresh` on the central database, then drops, recreates
 *   and migrates the tenant database and seeds the default roles and permissions.
 * - Before every test: it configures the tenant connection, which every freshly booted test
 *   application starts without, then opens a transaction on both connections and rolls them back
 *   when the test finishes.
 *
 * The tenant database is set up here, before any transaction starts, because MySQL commits an open
 * transaction implicitly on DDL such as CREATE DATABASE. Running it inside a test would commit
 * that test's central rows and leak them into later tests.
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
