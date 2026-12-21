<?php

namespace App\Plugins\OpenPaygoManufacturer\Providers;

use App\Lib\IManufacturerPluginProvider;
use App\Plugins\OpenPaygoManufacturer\Console\Commands\InstallPackage;
use App\Plugins\OpenPaygoManufacturer\Console\Commands\RecoverOpenPaygoIssuances;
use App\Plugins\OpenPaygoManufacturer\OpenPaygoTokenIssuer;
use Illuminate\Support\ServiceProvider;

class OpenPaygoManufacturerServiceProvider extends ServiceProvider implements IManufacturerPluginProvider {
    public const string SLUG = 'openpaygo_manufacturer';

    public function slug(): string {
        return self::SLUG;
    }

    public function displayName(): string {
        return 'OpenPAYGO Manufacturer';
    }

    public function description(): string {
        return 'Issues OpenPAYGO time tokens through the OpenPAYGO webserver.';
    }

    public function usageType(): string {
        return 'shs';
    }

    public function tokenIssuer(): string {
        return OpenPaygoTokenIssuer::class;
    }

    public function boot(): void {
        $this->commands([InstallPackage::class, RecoverOpenPaygoIssuances::class]);
    }

    public function register(): void {
        $this->app->bind(OpenPaygoTokenIssuer::class);
    }
}
