<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        $countries = json_decode((string) file_get_contents(resource_path('data/countries.json')), true)['data'];

        foreach ($countries as $country) {
            DB::connection('tenant')->table('countries')->insert([
                'country_code' => $country['country_code'],
                'country_name' => $country['name'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        DB::connection('tenant')->table('countries')->truncate();
    }
};
