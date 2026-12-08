<?php

namespace Tests\Feature;

use App\Models\GeographicalInformation;
use Database\Factories\CityFactory;
use Database\Factories\ClusterFactory;
use Database\Factories\ConnectionGroupFactory;
use Database\Factories\ConnectionTypeFactory;
use Database\Factories\MiniGridFactory;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class MiniGridDashboardCacheTest extends TestCase {
    private $user;

    /** @var array<int, int> */
    private array $miniGridIds = [];

    protected function setUp(): void {
        parent::setUp();
        Cache::flush();

        $this->user = UserFactory::new()->create();
        $this->user->syncRoles('admin');
        $cluster = ClusterFactory::new()->create(['manager_id' => $this->user->id]);
        foreach (['Site A', 'Site B'] as $name) {
            $miniGrid = MiniGridFactory::new()->create(['cluster_id' => $cluster->id, 'name' => $name]);
            $location = GeographicalInformation::query()->make(['geo_json' => GeographicalInformation::pointFromString('111,222')]);
            $location->owner()->associate($miniGrid);
            $location->save();
            CityFactory::new()->create(['name' => $name.' village', 'country_id' => 1, 'mini_grid_id' => $miniGrid->id]);
            $this->miniGridIds[] = $miniGrid->id;
        }
        ConnectionTypeFactory::new()->count(2)->create();
        ConnectionGroupFactory::new()->count(2)->create();
    }

    public function testListReturnsWhatIsCachedWithoutRecalculating(): void {
        $this->actingAs($this->user)->getJson('/api/dashboard/mini-grids')
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');

        $this->actingAs($this->user)->putJson('/api/dashboard/mini-grids')->assertStatus(200);

        $this->actingAs($this->user)->getJson('/api/dashboard/mini-grids')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    public function testUpdateForOneSiteRecalculatesOnlyThatSite(): void {
        $this->actingAs($this->user)->putJson('/api/dashboard/mini-grids?from=2026-01-05&to=2026-03-01')->assertStatus(200);

        $response = $this->actingAs($this->user)
            ->putJson('/api/dashboard/mini-grids?from=2026-01-05&to=2026-01-18&mini_grid_id='.$this->miniGridIds[0]);

        $response->assertStatus(200)->assertJsonCount(2, 'data');
        $sites = collect($response->json('data'))->keyBy('id');
        // The recalculated site covers the two weeks asked for, the other one keeps its eight.
        $this->assertLessThan(
            count($sites[$this->miniGridIds[1]]['period']),
            count($sites[$this->miniGridIds[0]]['period'])
        );
        $this->assertArrayNotHasKey('2026-08', $sites[$this->miniGridIds[0]]['period']);
        $this->assertArrayHasKey('2026-08', $sites[$this->miniGridIds[1]]['period']);
    }

    public function testUpdateForOneSiteWorksWhenNothingIsCachedYet(): void {
        $this->actingAs($this->user)
            ->putJson('/api/dashboard/mini-grids?mini_grid_id='.$this->miniGridIds[1])
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->miniGridIds[1]);
    }

    public function testUpdateForAnUnknownSiteLeavesTheCacheAlone(): void {
        $this->actingAs($this->user)->putJson('/api/dashboard/mini-grids')->assertStatus(200);

        $this->actingAs($this->user)
            ->putJson('/api/dashboard/mini-grids?mini_grid_id=999999')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }
}
