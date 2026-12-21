<?php

namespace Database\Seeders;

use App\Models\Appliance;
use App\Models\ApplianceType;
use App\Models\Device;
use App\Models\GeographicalInformation;
use App\Models\Manufacturer;
use App\Models\Person\Person;
use App\Models\SolarHomeSystem;
use App\Services\DatabaseProxyManagerService;
use App\Utils\DemoCompany;
use Illuminate\Database\Seeder;

class SolarHomeSystemSeeder extends Seeder {
    private const SOLAR_HOME_SYSTEMS_PER_CUSTOMER = 0.3;
    private const UNSOLD_SOLAR_HOME_SYSTEMS_PER_CUSTOMER = 0.04;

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
        $demoShsManufacturer = Manufacturer::firstOrCreate(
            ['api_name' => 'DemoShsManufacturerApi'],
            [
                'name' => 'Demo SHS Manufacturer',
                'type' => 'shs',
                'website' => 'https://demo.micropowermanager.io/',
                'contact_person' => 'Demo Person',
            ]
        );

        $manufacturers = collect([$demoShsManufacturer]);

        // Get the SHS appliance type
        $applianceType = ApplianceType::where('name', 'Solar Home System')->first();

        // Create our appliances, i.e. sales deals (?)
        $appliances = Appliance::factory()
            ->for($applianceType)
            ->forEachSequence(
                // Thank you ChatGPT for generating these names... 🤖
                [
                    'name' => 'SunPower Home 3000',
                    'price' => 500000,
                ],
                [
                    'name' => 'SunPower Home 1000',
                    'price' => 100000,
                ],
                ['name' => 'EcoBright Solar Kit'],
                ['name' => 'HelioVolt Pro Series'],
                ['name' => 'SolaraMax Home Energy'],
            )
            ->create();

        $selectedPersons = Person::all()->random(DemoCompany::perCustomer(self::SOLAR_HOME_SYSTEMS_PER_CUSTOMER));

        // Create and assign SHS to selected customers
        foreach ($selectedPersons as $person) {
            // Create a Solar Home System
            $solarHomeSystem = SolarHomeSystem::factory()
                ->for(Appliance::all()->random(), 'appliance')
                ->for($demoShsManufacturer)
                ->create();

            // Assign the SHS to the customer by creating a device
            $device = Device::factory()
                ->for($person)
                ->for($solarHomeSystem, 'device')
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
                    'device_serial' => $solarHomeSystem->serial_number,
                ]);
        }

        // Create additional not-yet-sold SHS
        for ($i = 1; $i <= DemoCompany::perCustomer(self::UNSOLD_SOLAR_HOME_SYSTEMS_PER_CUSTOMER); ++$i) {
            $solarHomeSystem = SolarHomeSystem::factory()
                ->for(Appliance::all()->random(), 'appliance')
                ->for($demoShsManufacturer)
                ->create();

            Device::factory()
                ->for($solarHomeSystem, 'device')
                ->create([
                    'device_serial' => $solarHomeSystem->serial_number,
                ]);
        }

        // Create already-sold SHS
        $sold_solar_home_systems = null;

        // TBD: assign appliances to Agents
        // This is required to use the Agent app.
    }
}
