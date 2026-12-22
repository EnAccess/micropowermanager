<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    private const MANUFACTURER_SLUG = 'openpaygo_manufacturer';
    private const VENDING_SLUG = 'openpaygo_vending';
    private const MANUFACTURER_NAME = 'OpenPAYGO-compatible Manufacturer';
    private const MANUFACTURER_API_NAME = 'OpenPaygoTokenIssuer';

    private const PLUGIN_SLUG_COLUMNS = [
        'plugins' => 'mpm_plugin_slug',
        'devices' => 'vending_plugin_slug',
        'registration_tail' => 'component',
    ];

    public function up(): void {
        $this->replaceSlug(self::MANUFACTURER_SLUG, self::VENDING_SLUG);

        $tenant = DB::connection('tenant');
        $manufacturerIds = $tenant->table('manufacturers')->where('api_name', self::MANUFACTURER_API_NAME)->pluck('id');

        // The placeholder manufacturer goes, unless devices were registered under it.
        foreach ($manufacturerIds as $manufacturerId) {
            $isUsed = collect(['meters', 'solar_home_systems', 'e_bikes'])
                ->contains(fn (string $table): bool => $tenant->table($table)->where('manufacturer_id', $manufacturerId)->exists());
            $manufacturer = $tenant->table('manufacturers')->where('id', $manufacturerId);

            if ($isUsed) {
                $manufacturer->update(['api_name' => null]);
            } else {
                $manufacturer->delete();
            }
        }
    }

    public function down(): void {
        $this->replaceSlug(self::VENDING_SLUG, self::MANUFACTURER_SLUG);

        DB::connection('tenant')->table('manufacturers')
            ->where('name', self::MANUFACTURER_NAME)
            ->whereNull('api_name')
            ->update(['api_name' => self::MANUFACTURER_API_NAME]);
    }

    private function replaceSlug(string $from, string $to): void {
        foreach (self::PLUGIN_SLUG_COLUMNS as $table => $column) {
            DB::connection('tenant')->table($table)->where($column, $from)->update([$column => $to]);
        }
    }
};
