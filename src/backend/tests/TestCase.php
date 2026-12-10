<?php

namespace Tests;

use App\Models\Agent;
use App\Models\MainSettings;
use App\Models\Plugins;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

abstract class TestCase extends BaseTestCase {
    use CreateTenantCompany;
    use RefreshMpmDatabases;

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

    protected function activatePlugin(string $mpmPlugin): void {
        Plugins::query()->updateOrCreate(['mpm_plugin_slug' => $mpmPlugin], ['status' => Plugins::ACTIVE]);
    }

    protected function configureMessagingGateway(string $messagingPluginSlug): void {
        MainSettings::query()->firstOrFail()->update(['messaging_plugin_slug_primary' => $messagingPluginSlug]);
        $this->activatePlugin($messagingPluginSlug);
    }

    protected function tearDown(): void {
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
