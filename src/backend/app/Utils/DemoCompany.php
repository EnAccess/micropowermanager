<?php

namespace App\Utils;

use Illuminate\Support\Facades\Config;

class DemoCompany {
    public const DEMO_COMPANY_ID = 1;
    public const DEMO_COMPANY_NAME = 'Demo Company';
    public const DEMO_COMPANY_DATABASE_NAME = 'DemoCompany_1';
    public const DEMO_COMPANY_PASSWORD = '123123';
    public const DEMO_COMPANY_CURRENCY = 'TZS';
    public const DEMO_COMPANY_CURRENCY_FACTOR = 1000.0; // 1 USD = 1000 TZS
    public const DEMO_COMPANY_ADMIN_EMAIL = 'demo_company_admin@example.com';
    public const DEMO_COMPANY_FINANCIAL_MANAGER_EMAIL = 'demo_company_financial_manager@example.com';
    public const DEMO_COMPANY_REGULAR_USER_EMAIL = 'demo_company_regular_user@example.com';
    public const DEMO_COMPANY_CLUSTER_ADMIN_EMAIL = 'demo_company_cluster_admin@example.com';
    public const DEMO_COMPANY_AGENT_EMAIL = 'demo_company_agent@example.com';
    public const DEMO_COMPANY_API_KEY = 'demo-api-key-1234567890';

    public static function customers(): int {
        return Config::integer('micropowermanager.demo_data_customers');
    }

    public static function perCustomer(float $ratio): int {
        return (int) round(self::customers() * $ratio);
    }
}
