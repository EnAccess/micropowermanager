<?php

namespace Tests\Feature;

use App\Models\Person\Person;
use Database\Factories\Address\AddressFactory;
use Database\Factories\CityFactory;
use Database\Factories\ClusterFactory;
use Database\Factories\DeviceFactory;
use Database\Factories\Meter\MeterFactory;
use Database\Factories\MiniGridFactory;
use Database\Factories\PaymentHistoryFactory;
use Database\Factories\Person\PersonFactory;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MiniGridDevicesTest extends TestCase {
    private $user;
    private int $miniGridId;
    private int $cityId;

    protected function setUp(): void {
        parent::setUp();

        $this->user = UserFactory::new()->create();
        $this->user->syncRoles('admin');
        $cluster = ClusterFactory::new()->create(['manager_id' => $this->user->id]);
        $this->miniGridId = MiniGridFactory::new()->create(['cluster_id' => $cluster->id])->id;
        $this->cityId = CityFactory::new()->create(['country_id' => 1, 'mini_grid_id' => $this->miniGridId])->id;
    }

    public function testDevicesCarryTheOwnerWithLatestPaymentAndActivity(): void {
        $payer = $this->createCustomerWithMeter();
        $this->createCustomerWithMeter(withPayment: false);

        $response = $this->actingAs($this->user)->getJson("/api/mini-grids/{$this->miniGridId}/devices");

        $response->assertStatus(200)->assertJsonCount(2, 'data');
        $devices = collect($response->json('data'))->keyBy('person_id');
        $this->assertTrue($devices[$payer->id]['person']['is_active']);
        $this->assertNotNull($devices[$payer->id]['person']['latest_payment']);
        $this->assertNotEmpty($devices[$payer->id]['person']['addresses']);
    }

    public function testTheNumberOfQueriesDoesNotGrowWithTheNumberOfDevices(): void {
        $this->createCustomerWithMeter();
        $queriesForOne = $this->countQueriesOfDeviceList();

        foreach (range(1, 4) as $ignored) {
            $this->createCustomerWithMeter();
        }

        // Before, every device owner added one latest-payment query.
        $this->assertSame($queriesForOne, $this->countQueriesOfDeviceList());
    }

    private function countQueriesOfDeviceList(): int {
        DB::connection('tenant')->flushQueryLog();
        DB::connection('tenant')->enableQueryLog();
        $this->actingAs($this->user)->getJson("/api/mini-grids/{$this->miniGridId}/devices")->assertStatus(200);
        $count = count(DB::connection('tenant')->getQueryLog());
        DB::connection('tenant')->disableQueryLog();

        return $count;
    }

    private function createCustomerWithMeter(bool $withPayment = true): Person {
        $person = PersonFactory::new()->create();
        $address = AddressFactory::new()->make(['city_id' => $this->cityId, 'is_primary' => 1]);
        $address->owner()->associate($person);
        $address->save();
        $meter = MeterFactory::new()->create();
        DeviceFactory::new()->create([
            'person_id' => $person->id,
            'device_id' => $meter->id,
            'device_type' => 'meter',
            'device_serial' => $meter->serial_number,
        ]);
        if ($withPayment) {
            PaymentHistoryFactory::new()->create([
                'id' => null,
                'payer_id' => $person->id,
                'transaction_id' => $person->id,
            ]);
        }

        return $person;
    }
}
