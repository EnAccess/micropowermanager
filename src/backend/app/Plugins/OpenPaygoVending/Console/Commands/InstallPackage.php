<?php

namespace App\Plugins\OpenPaygoVending\Console\Commands;

use App\Models\Manufacturer;
use App\Plugins\OpenPaygoVending\Providers\OpenPaygoVendingServiceProvider;
use App\Services\RegistrationTailService;
use Illuminate\Console\Command;

class InstallPackage extends Command {
    protected $signature = 'openpaygo-vending:install';
    protected $description = 'Install OpenPaygoVending Package';

    public function __construct(
        private Manufacturer $manufacturer,
        private RegistrationTailService $registrationTailService,
    ) {
        parent::__construct();
    }

    public function handle(): void {
        $this->info('Installing OpenPaygoVending Integration Package');
        // MPM has no way to add a manufacturer by hand, so these stand in for manufacturers
        // without a plugin. They have no api_name because OpenPAYGO vends by key, not by manufacturer.
        foreach (['shs' => 'OpenPAYGO-compatible SHS Manufacturer', 'e-bike' => 'OpenPAYGO-compatible E-Bike Manufacturer'] as $type => $name) {
            $this->manufacturer->newQuery()->firstOrCreate(
                ['name' => $name, 'type' => $type],
                ['website' => 'https://enaccess.github.io/OpenPAYGO-docs/'],
            );
        }
        // The webserver URL is deployment configuration and device keys are imported as an
        // ongoing task, so there is no one-time credential step for the wizard to collect.
        $this->registrationTailService->removeMpmPluginFromRegistrationTail(
            OpenPaygoVendingServiceProvider::SLUG,
        );
        $this->info('Package installed successfully..');
    }
}
