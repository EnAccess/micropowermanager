<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        $country = file_get_contents(resource_path('data/countries.json'));
        $countries = json_decode($country, true);

        if (is_array($countries)) {
            foreach ($countries as $code => $country) {
                DB::connection('tenant')->table('countries')->insert([
                    'country_code' => $code,
                    'country_name' => $country['name'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        DB::connection('tenant')->table('countries')->truncate();
    }
};
