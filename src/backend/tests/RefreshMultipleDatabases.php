<?php

namespace Tests;

use App\Helpers\RolesPermissionsPopulator;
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
 * This trait extends RefreshDatabase for MPM database layout:
 * - Once per PHP process (once per worker with `php artisan test --parallel`): it runs
 *   `migrate:fresh` on the central database, then drops, recreates and migrates the tenant
 *   database and seeds the default roles and permissions.
 * - Before every test: it opens a transaction on the central connection and rolls it back when
 *   the test finishes. The matching tenant transaction is opened in TestCase::setUp(), because the
 *   tenant connection only exists after CreateTenantCompany has configured it.
 *
 * The tenant database is set up here, before any transaction starts, because MySQL commits an open
 * transaction implicitly on DDL such as CREATE DATABASE. Running it inside a test would commit
 * that test's central rows and leak them into later tests.
 *
 * Keeping RefreshDatabase underneath also matters for parallel runs. Laravel only gives a test its
 * own per-worker central database (e.g. `mpm_testing_test_2`) when the test class uses
 * RefreshDatabase. The tenant database follows the same scheme via TestCompany::databaseName().
 *
 * Tests\TestCase already uses this trait, so individual test classes must not add it again.
 */
trait RefreshMultipleDatabases {
    use RefreshDatabase;

    /**
     * Overrides RefreshDatabase::refreshTestDatabase(), which would only migrate the default connection.
     */
    protected function refreshTestDatabase(): void {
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
        $centralSchema->dropDatabaseIfExists(TestCompany::databaseName());
        $centralSchema->createDatabase(TestCompany::databaseName());

        $this->buildTenantConnection();

        Artisan::call(
            'migrate',
            ['--database' => 'tenant', '--path' => '/database/migrations/tenant']
        );

        RolesPermissionsPopulator::populate();
    }

    /**
     * Overrides RefreshDatabase::beginDatabaseTransaction() to wrap the central connection by name,
     * independent of which connection is configured as the default.
     */
    public function beginDatabaseTransaction(): void {
        DB::connection('micro_power_manager')->beginTransaction();

        $this->beforeApplicationDestroyed(function () {
            DB::connection('micro_power_manager')->rollBack();
        });
    }
}
