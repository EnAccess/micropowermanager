<?php

namespace Tests;

use App\Models\Agent;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Tymon\JWTAuth\Facades\JWTAuth;

abstract class TestCase extends BaseTestCase {
    use CreateTenantCompany;
    use RefreshMultipleDatabases;

    /**
     * generates an jwt for the given user
     * if user is not present it tries to generate a token for the first user.
     */
    protected function headers(?User $user = null) {
        if (!$user instanceof User) {
            $user = User::create([
                'name' => 'John Doe',
                'email' => 'johndoe@example.com',
                'password' => '1234512345',
            ]);
        }
        $token = JWTAuth::fromUser($user);

        JWTAuth::setToken($token);

        return [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer '.$token,
        ];
    }

    public function actingAs(Authenticatable $user, $guard = null) {
        $token = JWTAuth::fromUser($user);
        $this->withHeader('Authorization', "Bearer {$token}");

        $guard = $driver ?? ($user instanceof Agent ? 'agent_api' : 'api');

        parent::actingAs($user, $guard);

        return $this;
    }

    public function assignRole(User $user, ...$roles): void {
        if ($roles != []) {
            $user->syncRoles($roles);
        }
    }

    public function assignPermission(User $user, ...$permissions): void {
        if ($permissions !== []) {
            $user->syncPermissions($permissions);
        }
    }

    protected function setUp(): void {
        parent::setUp();

        // Some mailables and jobs pin themselves to the redis connection, e.g. HtmlEmail.
        // Tests never run a queue worker, so discard those pushes instead of requiring Redis.
        config(['queue.connections.redis.driver' => 'null']);

        // setUpCreateTenantCompany() already ran as part of Laravel's setUpTraits().
        DB::connection('tenant')->beginTransaction();
    }

    protected function tearDown(): void {
        DB::connection('tenant')->rollBack();
        parent::tearDown();

        // Each test boots a fresh application whose object graph (application <->
        // providers <-> container bindings) is a reference cycle that plain
        // refcounting cannot reclaim. Left alone across a sequential run of the
        // whole suite it accumulates until the process exhausts memory_limit
        // mid-bootstrap. Forcing cycle collection after every test keeps the
        // resident set flat.
        gc_collect_cycles();
    }
}
