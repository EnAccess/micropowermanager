<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    private const MANUFACTURER_SLUG = 'openpaygo_manufacturer';
    private const VENDING_SLUG = 'openpaygo_vending';
    private const MANUFACTURER_NAME = 'OpenPAYGO-compatible Manufacturer';
    private const SHS_MANUFACTURER_NAME = 'OpenPAYGO-compatible SHS Manufacturer';
    private const E_BIKE_MANUFACTURER_NAME = 'OpenPAYGO-compatible E-Bike Manufacturer';
    private const MANUFACTURER_API_NAME = 'OpenPaygoTokenIssuer';

    private const PLUGIN_SLUG_COLUMNS = [
        'plugins' => 'mpm_plugin_slug',
        'devices' => 'vending_plugin_slug',
        'registration_tail' => 'component',
    ];

    public function up(): void {
        $this->replaceSlug(self::MANUFACTURER_SLUG, self::VENDING_SLUG);

        // Without an api_name the manufacturer no longer selects a vending plugin for its devices.
        $renamedCount = DB::connection('tenant')->table('manufacturers')
            ->where('api_name', self::MANUFACTURER_API_NAME)
            ->update(['name' => self::SHS_MANUFACTURER_NAME, 'api_name' => null]);

        // Enabling the plugin adds both manufacturers, but these tenants have enabled it already.
        if ($renamedCount > 0) {
            DB::connection('tenant')->table('manufacturers')->updateOrInsert(
                ['name' => self::E_BIKE_MANUFACTURER_NAME, 'type' => 'e-bike'],
                ['website' => 'https://enaccess.github.io/OpenPAYGO-docs/', 'created_at' => now(), 'updated_at' => now()],
            );
        }
    }

    public function down(): void {
        $this->replaceSlug(self::VENDING_SLUG, self::MANUFACTURER_SLUG);

        DB::connection('tenant')->table('manufacturers')
            ->where('name', self::SHS_MANUFACTURER_NAME)
            ->whereNull('api_name')
            ->update(['name' => self::MANUFACTURER_NAME, 'api_name' => self::MANUFACTURER_API_NAME]);
    }

    private function replaceSlug(string $from, string $to): void {
        foreach (self::PLUGIN_SLUG_COLUMNS as $table => $column) {
            DB::connection('tenant')->table($table)->where($column, $from)->update([$column => $to]);
        }
    }
};
