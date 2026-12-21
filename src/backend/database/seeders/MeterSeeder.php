<?php

namespace Database\Seeders;

use App\Models\AccessRate\AccessRate;
use App\Models\ConnectionGroup;
use App\Models\ConnectionType;
use App\Models\Device;
use App\Models\GeographicalInformation;
use App\Models\Manufacturer;
use App\Models\Meter\Meter;
use App\Models\Meter\MeterConsumption;
use App\Models\Meter\MeterType;
use App\Models\Person\Person;
use App\Models\Tariff;
use App\Services\DatabaseProxyManagerService;
use App\Utils\DemoCompany;
use Illuminate\Database\Seeder;

class MeterSeeder extends Seeder {
    private const METERS_PER_CUSTOMER = 1.0;
    private const UNSOLD_METERS_PER_CUSTOMER = 0.06;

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
        $demoMeterManufacturer = Manufacturer::firstOrCreate(
            ['api_name' => 'DemoMeterManufacturerApi'],
            [
                'name' => 'Demo Meter Manufacturer',
                'type' => 'meter',
                'website' => 'https://demo.micropowermanager.io/',
                'contact_person' => 'Demo Person',
            ]
        );

        $manufacturers = collect([$demoMeterManufacturer]);

        // Tariffs
        Tariff::factory()
            ->create([
                'name' => 'Simple Tariff',
                'price' => '250',
                'currency' => 'TZS',
            ]);

        Tariff::factory()
            ->has(
                AccessRate::factory()
                    ->state([
                        'amount' => '1000',
                        'period' => '30',
                    ])
            )
            ->create([
                'name' => 'Tariff with monthly Access Rate',
                'price' => '150',
                'currency' => 'TZS',
            ]);

        // TODO: Tariff with Additional Pricing Components
        // TODO: Tariff with Time of Usage

        // Meter Types
        $clusters = MeterType::factory()
            ->forEachSequence(
                [
                    'online' => 0,
                    'phase' => '1',
                    'max_current' => '5',
                ],
                [
                    'online' => 1,
                    'phase' => '1',
                    'max_current' => '60',
                ],
                [
                    'online' => 1,
                    'phase' => '2',
                    'max_current' => '60',
                ],
            )
            ->create();

        // Actual Meters

        $persons = Person::all()->random(DemoCompany::perCustomer(self::METERS_PER_CUSTOMER));

        foreach ($persons as $person) {
            $meter = Meter::factory()
                ->for(ConnectionType::all()->random())
                ->for(ConnectionGroup::all()->random())
                ->for(MeterType::all()->random())
                ->for($manufacturers->random())
                ->for(Tariff::all()->random(), 'tariff')
                ->createOne(['in_use' => 1]);

            // Assign the Meter to the customer by creating a device
            Device::factory()
                ->for($person)
                ->for($meter, 'device')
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
                ->createOne([
                    'device_serial' => $meter->serial_number,
                ]);
            $this->generateMeterConsumptionData($meter);
        }

        for ($i = 1; $i <= DemoCompany::perCustomer(self::UNSOLD_METERS_PER_CUSTOMER); ++$i) {
            Meter::factory()
                ->for(ConnectionType::all()->random())
                ->for(ConnectionGroup::all()->random())
                ->for(MeterType::all()->random())
                ->for($demoMeterManufacturer)
                ->for(Tariff::all()->random(), 'tariff')
                ->create(['in_use' => 0]);
        }
    }

    private function generateMeterConsumptionData(Meter $meter): void {
        $readingDate = date('Y-m-d', strtotime('-'.mt_rand(0, 30).' days'));
        $meterId = $meter->id;
        $totalConsumption = mt_rand(1, 1000) / 10;
        $consumption = mt_rand(1, 10) / 10;
        $creditOnMeter = mt_rand(1, 10) / 10;

        $meterConsumption = MeterConsumption::factory()->createOne([
            'meter_id' => $meterId,
            'reading_date' => $readingDate,
            'total_consumption' => $totalConsumption,
            'consumption' => $consumption,
            'credit_on_meter' => $creditOnMeter,
        ]);
    }
}
