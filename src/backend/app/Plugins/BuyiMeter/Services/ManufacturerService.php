<?php

namespace App\Plugins\BuyiMeter\Services;

use App\Models\Manufacturer;

class ManufacturerService {
    public function __construct(
        private Manufacturer $manufacturer,
    ) {}

    public function register(): void {
        $this->manufacturer->newQuery()->firstOrCreate(['api_name' => 'BuyiMeterApi'], [
            'name' => 'BuYi Meters',
            'type' => 'meter',
            'website' => 'https://www.xzbuyi.cn/',
        ]);
    }
}
