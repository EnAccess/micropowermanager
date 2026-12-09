<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::connection('tenant')->table('countries', function (Blueprint $table) {
            $table->string('currency_code')->nullable()->after('country_code');
        });

        $countries = json_decode((string) file_get_contents(resource_path('data/countries.json')), true)['data'];

        foreach ($countries as $country) {
            DB::connection('tenant')->table('countries')
                ->where('country_code', $country['country_code'])
                ->update(['currency_code' => $country['currency']]);
        }
    }

    public function down(): void {
        Schema::connection('tenant')->table('countries', function (Blueprint $table) {
            $table->dropColumn('currency_code');
        });
    }
};
