<?php

namespace App\Plugins\OpenPaygoVending\Console\Commands;

use App\Plugins\OpenPaygoVending\Providers\OpenPaygoVendingServiceProvider;
use App\Services\RegistrationTailService;
use Illuminate\Console\Command;

class InstallPackage extends Command {
    protected $signature = 'openpaygo-vending:install';
    protected $description = 'Install OpenPaygoVending Package';

    public function __construct(
        private RegistrationTailService $registrationTailService,
    ) {
        parent::__construct();
    }

    public function handle(): void {
        $this->info('Installing OpenPaygoVending Integration Package');
        // The webserver URL is deployment configuration and device keys are imported as an
        // ongoing task, so there is no one-time credential step for the wizard to collect.
        $this->registrationTailService->removeMpmPluginFromRegistrationTail(
            OpenPaygoVendingServiceProvider::SLUG,
        );
        $this->info('Package installed successfully..');
    }
}
