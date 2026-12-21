<?php

namespace App\Plugins\OpenPaygoManufacturer\Console\Commands;

use App\Plugins\OpenPaygoManufacturer\Providers\OpenPaygoManufacturerServiceProvider;
use App\Plugins\OpenPaygoManufacturer\Services\ManufacturerService;
use App\Services\RegistrationTailService;
use Illuminate\Console\Command;

class InstallPackage extends Command {
    protected $signature = 'openpaygo-manufacturer:install';
    protected $description = 'Install OpenPaygoManufacturer Package';

    public function __construct(
        private ManufacturerService $manufacturerService,
        private RegistrationTailService $registrationTailService,
    ) {
        parent::__construct();
    }

    public function handle(): void {
        $this->info('Installing OpenPaygoManufacturer Integration Package');
        $this->manufacturerService->register();
        // The webserver URL is deployment configuration and device secrets are entered per device,
        // so there is no company-level credential step for the setup wizard to collect.
        $this->registrationTailService->removeMpmPluginFromRegistrationTail(
            OpenPaygoManufacturerServiceProvider::SLUG,
        );
        $this->info('Package installed successfully..');
    }
}
