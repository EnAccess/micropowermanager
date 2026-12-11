<?php

namespace Database\Seeders;

use App\Models\Message;
use App\Models\SmsResendInformationKey;
use App\Models\SmsVariableDefaultValue;
use App\Services\DatabaseProxyManagerService;
use App\Utils\DemoCompany;
use Illuminate\Database\Seeder;

class MessageSeeder extends Seeder {
    private const MESSAGES_PER_CUSTOMER = 8.0;
    private const SMS_VARIABLE_DEFAULT_VALUES = 12;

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
        SmsVariableDefaultValue::factory()->count(self::SMS_VARIABLE_DEFAULT_VALUES)->create();
        SmsResendInformationKey::factory()->create();

        Message::factory()->count(DemoCompany::perCustomer(self::MESSAGES_PER_CUSTOMER))->create();
    }
}
