<?php

namespace App\Plugins\OpenPaygoVending\Providers;

use App\Lib\IVendingPluginProvider;
use App\Plugins\OpenPaygoVending\Console\Commands\InstallPackage;
use App\Plugins\OpenPaygoVending\OpenPaygoTokenIssuer;
use Illuminate\Support\ServiceProvider;

class OpenPaygoVendingServiceProvider extends ServiceProvider implements IVendingPluginProvider {
    public const string SLUG = 'openpaygo_vending';

    public function slug(): string {
        return self::SLUG;
    }

    public function displayName(): string {
        return 'OpenPAYGO Vending';
    }

    public function description(): string {
        return 'Vends OpenPAYGO time tokens for solar home systems and e-bikes through a self-hosted OpenPAYGO webserver.';
    }

    public function usageType(): string {
        return 'shs';
    }

    public function tokenIssuer(): string {
        return OpenPaygoTokenIssuer::class;
    }

    public function boot(): void {
        $this->app->register(RouteServiceProvider::class);
        $this->commands([InstallPackage::class]);
    }

    public function register(): void {
        $this->app->bind(OpenPaygoTokenIssuer::class);
    }
}
