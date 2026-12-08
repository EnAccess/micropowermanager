<?php

namespace Database\Seeders;

use App\Models\Message;
use App\Models\SmsResendInformationKey;
use App\Models\SmsVariableDefaultValue;
use App\Services\DatabaseProxyManagerService;
use Illuminate\Database\Seeder;

class MessageSeeder extends Seeder {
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
        SmsVariableDefaultValue::factory()->count(12)->create();
        SmsResendInformationKey::factory()->create();

        Message::factory()->count(2000)->create();
    }
}
