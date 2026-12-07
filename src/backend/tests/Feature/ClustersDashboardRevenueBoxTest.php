<?php

namespace Tests\Feature;

use App\Services\ClustersDashboardCacheDataService;
use App\Services\ClusterTransactionService;
use Database\Factories\ClusterFactory;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\Cache;
use Mockery\MockInterface;
use Tests\TestCase;

class ClustersDashboardRevenueBoxTest extends TestCase {
    private $user;
    private int $clusterId;

    protected function setUp(): void {
        parent::setUp();
        Cache::flush();

        $this->user = UserFactory::new()->create();
        $this->user->syncRoles('admin');
        $this->clusterId = ClusterFactory::new()->create(['manager_id' => $this->user->id])->id;
        $this->actingAs($this->user);
    }

    public function testRevenueBoxCoversTheLastThirtyDaysByDefault(): void {
        $this->expectRevenueRequestedForTheLastThirtyDays();

        resolve(ClustersDashboardCacheDataService::class)->setData();

        $this->assertRevenueBoxShows(1500.5);
    }

    public function testRevenueBoxKeepsThirtyDaysWhenTheChartsUseAnotherPeriod(): void {
        $this->expectRevenueRequestedForTheLastThirtyDays();

        resolve(ClustersDashboardCacheDataService::class)->setData(['2026-01-01', '2026-06-30']);

        $this->assertRevenueBoxShows(1500.5);
    }

    private function expectRevenueRequestedForTheLastThirtyDays(): void {
        $this->mock(ClusterTransactionService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('getById')
                ->once()
                ->with($this->clusterId, [date('Y-m-d', strtotime('-30 days')), date('Y-m-d')])
                ->andReturn(1500.5);
        });
    }

    private function assertRevenueBoxShows(float $revenue): void {
        $this->getJson('/api/dashboard/clusters')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->clusterId)
            ->assertJsonPath('data.0.revenue', $revenue);
    }
}
