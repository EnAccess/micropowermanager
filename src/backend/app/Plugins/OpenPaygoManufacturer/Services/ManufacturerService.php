<?php

namespace App\Plugins\OpenPaygoManufacturer\Services;

use App\Models\Manufacturer;

class ManufacturerService {
    private const string API_NAME = 'OpenPaygoTokenIssuer';

    private const string LEGACY_API_NAME = 'OpenPaygoApi';

    public function __construct(private Manufacturer $manufacturer) {}

    public function register(string $name, string $type): void {
        if (trim($name) === '' || !in_array($type, ['shs', 'e-bike'], true)) {
            throw new \InvalidArgumentException('A manufacturer name and time-based device type (shs or e-bike) are required.');
        }

        $manufacturer = $this->manufacturer->newQuery()
            ->where('name', $name)
            ->where('type', $type)
            ->first();

        if ($manufacturer === null) {
            $this->manufacturer->newQuery()->create([
                'name' => $name,
                'type' => $type,
                'api_name' => self::API_NAME,
            ]);
        } elseif ($manufacturer->api_name !== null
            && !in_array($manufacturer->api_name, [self::API_NAME, self::LEGACY_API_NAME], true)) {
            throw new \InvalidArgumentException('This manufacturer already uses a different API integration.');
        } elseif ($manufacturer->api_name !== self::API_NAME) {
            $manufacturer->api_name = self::API_NAME;
            $manufacturer->save();
        }
    }
}
