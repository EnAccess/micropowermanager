<?php

namespace Database\Seeders;

use App\Models\Appliance;
use App\Models\ApplianceType;
use App\Models\Device;
use App\Models\EBike;
use App\Models\GeographicalInformation;
use App\Models\Manufacturer;
use App\Models\Person\Person;
use App\Services\DatabaseProxyManagerService;
use App\Utils\DemoCompany;
use Illuminate\Database\Seeder;

class EbikeSeeder extends Seeder {
    private const E_BIKES_PER_CUSTOMER = 0.3;
    private const UNSOLD_E_BIKES_PER_CUSTOMER = 0.02;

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
        $demoManufacturer = Manufacturer::create([
            'name' => 'Demo E-bike Manufacturer',
            'type' => 'e-bike',
            'website' => 'https://demo.micropowermanager.io/',
            'contact_person' => 'Demo Ebike Person',
            'api_name' => 'DemoEbikeManufacturerApi',
        ]);

        $applianceType = ApplianceType::where('name', 'E-bike')->first();

        $ebikeAppliances = Appliance::factory()
            ->for($applianceType)
            ->createMany([
                ['name' => 'EcoMotion CityPro',   'price' => 180000],
                ['name' => 'TerraCharge TrailMaster', 'price' => 320000],
            ]);

        $selectedPersons = Person::all()->random(DemoCompany::perCustomer(self::E_BIKES_PER_CUSTOMER));

        foreach ($selectedPersons as $person) {
            $ebike = EBike::factory()
                ->for($ebikeAppliances->random(), 'appliance')
                ->for($demoManufacturer)
                ->create();

            Device::factory()
                ->for($person)
                ->for($ebike, 'device')
                ->has(
                    GeographicalInformation::factory()
                        // https://github.com/larastan/larastan/issues/2307
                        // @phpstan-ignore argument.type
                        ->state(function (array $attributes, Device $device) {
                            return ['geo_json' => $device->person->addresses->first()->geo->geo_json];
                        })
                        ->randomizePointsInHousehold(),
                    'geo'
                )
                ->create([
                    'device_serial' => $ebike->serial_number,
                ]);
        }

        for ($i = 1; $i <= DemoCompany::perCustomer(self::UNSOLD_E_BIKES_PER_CUSTOMER); ++$i) {
            $ebike = EBike::factory()
                ->for($ebikeAppliances->random(), 'appliance')
                ->for($demoManufacturer)
                ->create();

            Device::factory()
                ->for($ebike, 'device')
                ->create([
                    'device_serial' => $ebike->serial_number,
                ]);
        }
    }
}
