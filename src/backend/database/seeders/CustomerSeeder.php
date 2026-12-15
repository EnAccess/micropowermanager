<?php

namespace Database\Seeders;

use App\Models\Address\Address;
use App\Models\City;
use App\Models\GeographicalInformation;
use App\Models\Person\Person;
use App\Services\DatabaseProxyManagerService;
use App\Utils\DemoCompany;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder {
    public function __construct(
        private DatabaseProxyManagerService $databaseProxyManagerService,
    ) {
        $this->databaseProxyManagerService->buildDatabaseConnectionDemoCompany();
    }

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run() {
        $villages = City::all();
        // Split the customers evenly across villages; the first villages take one extra each until the remainder is used up.
        // For example, 252 customers over 5 villages gives 51, 51, 50, 50, 50.
        $customersPerVillage = intdiv(DemoCompany::customers(), $villages->count());
        $remainingCustomers = DemoCompany::customers() % $villages->count();

        foreach ($villages->values() as $index => $village) {
            Person::factory()
                ->count($customersPerVillage + ($index < $remainingCustomers ? 1 : 0))
                ->isCustomer()
                ->has(
                    Address::factory()
                        ->for($village)
                        ->has(
                            GeographicalInformation::factory()
                                // https://github.com/larastan/larastan/issues/2307
                                // @phpstan-ignore argument.type
                                ->state(function (array $attributes, Address $address) {
                                    return ['geo_json' => $address->city->location->geo_json];
                                })
                                ->randomizePointsInVillage(),
                            'geo'
                        )
                )
                ->create();
        }
    }
}
