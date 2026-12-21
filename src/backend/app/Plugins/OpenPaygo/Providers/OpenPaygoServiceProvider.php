<?php

namespace App\Plugins\OpenPaygo\Providers;

use App\Lib\IManufacturerPluginProvider;
use App\Plugins\OpenPaygo\Console\Commands\InstallPackage;
use App\Plugins\OpenPaygo\Console\Commands\RecoverOpenPaygoIssuances;
use App\Plugins\OpenPaygo\OpenPaygoTokenIssuer;
use Illuminate\Support\ServiceProvider;

class OpenPaygoServiceProvider extends ServiceProvider implements IManufacturerPluginProvider {
    public function slug(): string {
        return 'openpaygo';
    }

    public function displayName(): string {
        return 'OpenPAYGO';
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
