<?php

namespace App\Plugins\BuyiMeter\Providers;

use App\Lib\IManufacturerPluginProvider;
use App\Plugins\BuyiMeter\BuyiMeterApi;
use App\Plugins\BuyiMeter\Console\Commands\InstallPackage;
use App\Plugins\BuyiMeter\Models\BuyiTransaction;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class BuyiMeterServiceProvider extends ServiceProvider implements IManufacturerPluginProvider {
    public const string SLUG = 'buyi_meter';

    public function slug(): string {
        return self::SLUG;
    }

    public function displayName(): string {
        return 'BuYi Meter';
    }

    public function description(): string {
        return 'Vends kWh tokens for BuYi STS keypad meters through the BuYi vending API.';
    }

    public function usageType(): string {
        return 'mini-grid';
    }

    public function tokenIssuer(): string {
        return BuyiMeterApi::class;
    }

    public function boot(): void {
        $this->app->register(RouteServiceProvider::class);
        $this->commands([InstallPackage::class]);
        Relation::morphMap([
            BuyiTransaction::RELATION_NAME => BuyiTransaction::class,
        ]);
    }
}
