<?php

namespace Tests\Feature;

use App\Enums\RateType;
use App\Jobs\ProcessPayment;
use App\Models\AppliancePerson;
use App\Models\ApplianceRate;
use App\Models\Device;
use App\Models\SolarHomeSystem;
use Carbon\Carbon;
use Database\Factories\Person\PersonFactory;
use Illuminate\Support\Facades\Queue;
use Tests\CreateEnvironments;
use Tests\TestCase;

class AgentSoldApplianceWebTest extends TestCase {
    use CreateEnvironments;

    public function testUserGetsAgentsSoldApplianceList(): void {
        $this->createTestData();
        $this->createCluster();
        $this->createMiniGrid();
        $this->createCity();
        $this->createAgentCommission();
        $this->createAgent();
        $this->createAssignedAppliances();
        $this->createAgentSoldAppliance();
        $response = $this->actingAs($this->user)->get(sprintf('/api/agents/sold/%s', $this->agents[0]->id));
        $response->assertStatus(200);
        $this->assertEquals(1, count($response['data']));

        // the row is clickable through to /sold-appliance-detail, which resolves an
        // AppliancePerson id
        $appliancePerson = AppliancePerson::query()->where('person_id', $response['data'][0]['person_id'])->firstOrFail();
        $this->assertEquals($appliancePerson->id, $response['data'][0]['id']);
    }

    public function testUserSellsApplianceOnBehalfOfAgent(): void {
        $this->createAgentsWithAssignedAppliance();
        $assignedAppliance = $this->assignedAppliance;
        $agentId = $assignedAppliance->agent_id;

        $response = $this->actingAs($this->user)->postJson('/api/agents/sold', [
            'agent_id' => $agentId,
            'person_id' => $this->person->id,
            'agent_assigned_appliance_id' => $assignedAppliance->id,
            'down_payment' => 0,
            'tenure' => 10,
            'first_payment_date' => date('Y-m-d', strtotime('+1 month')),
        ]);
        $response->assertStatus(201);

        $listResponse = $this->actingAs($this->user)->get(sprintf('/api/agents/sold/%s', $agentId));
        $listResponse->assertStatus(200);
        $this->assertEquals(1, count($listResponse['data']));

        $appliancePerson = AppliancePerson::query()->where('person_id', $this->person->id)->first();
        $this->assertNotNull($appliancePerson);
        $this->assertEquals('agent', $appliancePerson->creator_type);
        $this->assertEquals($agentId, $appliancePerson->creator_id);
        $this->assertSame(RateType::Monthly, $appliancePerson->rate_type);
    }

    public function testUserSellsApplianceAsEnergyServiceOnBehalfOfAgent(): void {
        $this->createAgentsWithAssignedAppliance();
        $assignedAppliance = $this->assignedAppliance;

        // an energy service sale has no installment plan, so a client may legitimately
        // send these keys as explicit nulls rather than leaving them out
        $response = $this->actingAs($this->user)->postJson('/api/agents/sold', [
            'agent_id' => $assignedAppliance->agent_id,
            'person_id' => $this->person->id,
            'payment_type' => 'energy_service',
            'agent_assigned_appliance_id' => $assignedAppliance->id,
            'down_payment' => 0,
            'rate_type' => null,
            'tenure' => null,
            'first_payment_date' => null,
            'minimum_payable_amount' => 500,
            'price_per_day' => 50,
        ]);
        $response->assertStatus(201);

        $appliancePerson = AppliancePerson::query()->where('person_id', $this->person->id)->firstOrFail();
        $this->assertEquals(AppliancePerson::PAYMENT_TYPE_ENERGY_SERVICE, $appliancePerson->payment_type);
        $this->assertEquals('agent', $appliancePerson->creator_type);
        $this->assertEquals($assignedAppliance->agent_id, $appliancePerson->creator_id);
        $this->assertEquals(0, $appliancePerson->total_cost);
        $this->assertEquals(0, $appliancePerson->rate_count);
        $this->assertEquals(500, $appliancePerson->minimum_payable_amount);
        $this->assertEquals(50, $appliancePerson->price_per_day);

        $this->assertEquals(
            0,
            ApplianceRate::query()->where('appliance_person_id', $appliancePerson->id)->count(),
            'an energy service sale must not generate an installment schedule',
        );
    }

    public function testUserCanNotSellAnApplianceAssignedToAnotherAgent(): void {
        $this->createAgentsWithAssignedAppliance(2);
        $assignedAppliance = $this->assignedAppliance;
        $otherAgent = collect($this->agents)
            ->firstWhere(fn ($agent) => $agent->id !== $assignedAppliance->agent_id);

        $response = $this->actingAs($this->user)->postJson('/api/agents/sold', [
            'agent_id' => $otherAgent->id,
            'person_id' => $this->person->id,
            'agent_assigned_appliance_id' => $assignedAppliance->id,
            'down_payment' => 0,
            'tenure' => 10,
            'first_payment_date' => date('Y-m-d', strtotime('+1 month')),
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('agent_assigned_appliance_id');
        $this->assertEquals(0, AppliancePerson::query()->where('person_id', $this->person->id)->count());
    }

    public function testUserCanNotSellADeviceAssignedToACustomer(): void {
        $this->createAgentsWithAssignedAppliance();
        $assignedAppliance = $this->assignedAppliance;
        $device = Device::factory()->for(PersonFactory::new()->create())->create([
            'device_type' => SolarHomeSystem::RELATION_NAME,
            'device_id' => 1,
        ]);

        $response = $this->actingAs($this->user)->postJson('/api/agents/sold', [
            'agent_id' => $assignedAppliance->agent_id,
            'person_id' => $this->person->id,
            'agent_assigned_appliance_id' => $assignedAppliance->id,
            'down_payment' => 0,
            'tenure' => 10,
            'first_payment_date' => date('Y-m-d', strtotime('+1 month')),
            'device_serial' => $device->device_serial,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('device_serial');
        $this->assertEquals(0, AppliancePerson::query()->where('person_id', $this->person->id)->count());
    }

    public function testUserCanNotSellAnApplianceWithADownPaymentBiggerThanItsCost(): void {
        $this->createAgentsWithAssignedAppliance();
        $assignedAppliance = $this->assignedAppliance;

        $response = $this->actingAs($this->user)->postJson('/api/agents/sold', [
            'agent_id' => $assignedAppliance->agent_id,
            'person_id' => $this->person->id,
            'agent_assigned_appliance_id' => $assignedAppliance->id,
            'down_payment' => $assignedAppliance->cost + 1,
            'tenure' => 10,
            'first_payment_date' => date('Y-m-d', strtotime('+1 month')),
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('down_payment');
        $this->assertEquals(0, AppliancePerson::query()->where('person_id', $this->person->id)->count());
    }

    public function testUserSellsApplianceWithADownPaymentOnBehalfOfAgent(): void {
        Queue::fake();
        $this->createAgentsWithAssignedAppliance();
        $assignedAppliance = $this->assignedAppliance;
        $assignedAppliance->update(['cost' => 100]);
        $downPayment = 40;

        $response = $this->actingAs($this->user)->postJson('/api/agents/sold', [
            'agent_id' => $assignedAppliance->agent_id,
            'person_id' => $this->person->id,
            'agent_assigned_appliance_id' => $assignedAppliance->id,
            'down_payment' => $downPayment,
            'tenure' => 10,
            'first_payment_date' => date('Y-m-d', strtotime('+1 month')),
        ]);
        $response->assertStatus(201);

        $appliancePerson = AppliancePerson::query()->where('person_id', $this->person->id)->firstOrFail();
        $this->assertEquals($downPayment, $appliancePerson->down_payment);

        // the down payment is the first rate of the plan and is collected through the queue
        $this->assertEquals(
            1,
            ApplianceRate::query()
                ->where('appliance_person_id', $appliancePerson->id)
                ->where('rate_cost', $downPayment)
                ->where('remaining', $downPayment)
                ->count(),
        );
        Queue::assertPushed(ProcessPayment::class);
    }

    public function testTheFirstInstallmentIsDueOnTheFirstPaymentDate(): void {
        $this->createAgentsWithAssignedAppliance();
        $assignedAppliance = $this->assignedAppliance;
        $firstPaymentDate = Carbon::today()->addDays(10);

        $this->actingAs($this->user)->postJson('/api/agents/sold', [
            'agent_id' => $assignedAppliance->agent_id,
            'person_id' => $this->person->id,
            'agent_assigned_appliance_id' => $assignedAppliance->id,
            'down_payment' => 0,
            'tenure' => 4,
            'rate_type' => 'weekly',
            'first_payment_date' => $firstPaymentDate->toDateString(),
        ])->assertStatus(201);

        $this->assertSame(
            array_map(fn (int $week): string => $firstPaymentDate->copy()->addWeeks($week)->toDateString(), range(0, 3)),
            $this->installmentDueDates(),
        );
        $this->assertSame(RateType::Weekly, AppliancePerson::query()->where('person_id', $this->person->id)->firstOrFail()->rate_type);
    }

    public function testADownPaymentThatBuysMoreDaysPushesTheFirstInstallmentPastTheFirstPaymentDate(): void {
        Queue::fake();
        $this->createAgentsWithAssignedAppliance();
        $assignedAppliance = $this->assignedAppliance;
        $assignedAppliance->update(['cost' => 2600]);

        // The field app sends a first payment date one period after the sale.
        // 680 at 160 a week buys 29.75 days, vended as 30.
        $this->actingAs($this->user)->postJson('/api/agents/sold', [
            'agent_id' => $assignedAppliance->agent_id,
            'person_id' => $this->person->id,
            'agent_assigned_appliance_id' => $assignedAppliance->id,
            'down_payment' => 680,
            'tenure' => 12,
            'rate_type' => 'weekly',
            'first_payment_date' => Carbon::today()->addWeek()->toDateString(),
        ])->assertStatus(201);

        $this->assertSame(Carbon::today()->addDays(30)->toDateString(), $this->installmentDueDates()[0]);
        $this->assertSame(
            Carbon::today()->addDays(30)->toDateString(),
            Carbon::parse(AppliancePerson::query()->where('person_id', $this->person->id)->firstOrFail()->first_payment_date)->toDateString(),
        );
    }

    public function testAgentSoldApplianceListPaginatesByPerPage(): void {
        $this->createAgentsWithAssignedAppliance();
        $this->createAgentSoldAppliance(3);
        $agentId = $this->assignedAppliance->agent_id;

        $paged = $this->actingAs($this->user)->get(sprintf('/api/agents/sold/%s?per_page=2', $agentId));
        $paged->assertStatus(200);
        $this->assertCount(2, $paged['data']);
        $this->assertEquals(2, $paged['per_page']);
        $this->assertEquals(3, $paged['total']);

        // without the parameter the whole page is served rather than an empty one
        $unpaged = $this->actingAs($this->user)->get(sprintf('/api/agents/sold/%s', $agentId));
        $unpaged->assertStatus(200);
        $this->assertCount(3, $unpaged['data']);
    }

    /**
     * @return list<string>
     */
    private function installmentDueDates(): array {
        $appliancePerson = AppliancePerson::query()->where('person_id', $this->person->id)->firstOrFail();

        return ApplianceRate::query()
            ->where('appliance_person_id', $appliancePerson->id)
            ->whereDate('due_date', '>', Carbon::today())
            ->oldest('due_date')
            ->pluck('due_date')
            ->map(fn (string $dueDate): string => Carbon::parse($dueDate)->toDateString())
            ->values()
            ->all();
    }

    private function createAgentsWithAssignedAppliance(int $agentCount = 1): void {
        $this->createTestData();
        $this->createCluster();
        $this->createMiniGrid();
        $this->createCity();
        $this->createAgentCommission();
        $this->createAgent($agentCount);
        $this->createAssignedAppliances();
    }
}
