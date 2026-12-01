<?php

namespace App\Plugins\BuyiMeter\Console\Commands;

use App\Plugins\BuyiMeter\Services\BuyiCredentialService;
use App\Plugins\BuyiMeter\Services\ManufacturerService;
use Illuminate\Console\Command;

class InstallPackage extends Command {
    protected $signature = 'buyi-meter:install';
    protected $description = 'Install BuyiMeter Package';

    public function __construct(
        private ManufacturerService $manufacturerService,
        private BuyiCredentialService $credentialService,
    ) {
        parent::__construct();
    }

    public function handle(): void {
        $this->info('Installing BuyiMeter Integration Package\n');
        $this->manufacturerService->register();
        $this->credentialService->createCredentials();
        $this->info('Package installed successfully..');
    }
}
