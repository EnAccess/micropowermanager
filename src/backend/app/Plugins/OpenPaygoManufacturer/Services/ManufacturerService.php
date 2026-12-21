<?php

namespace App\Plugins\OpenPaygoManufacturer\Services;

use App\Models\Manufacturer;

class ManufacturerService {
    public function __construct(
        private Manufacturer $manufacturer,
    ) {}

    public function register(): Manufacturer {
        return $this->manufacturer->newQuery()->firstOrCreate(['api_name' => 'OpenPaygoTokenIssuer'], [
            'name' => 'OpenPAYGO-compatible Manufacturer',
            'type' => 'shs',
            'website' => 'https://enaccess.github.io/OpenPAYGO-docs/',
        ]);
    }
}
