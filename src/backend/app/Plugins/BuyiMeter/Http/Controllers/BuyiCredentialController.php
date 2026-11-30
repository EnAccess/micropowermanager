<?php

namespace App\Plugins\BuyiMeter\Http\Controllers;

use App\Plugins\BuyiMeter\Http\Requests\BuyiCredentialRequest;
use App\Plugins\BuyiMeter\Http\Resources\BuyiCredentialResource;
use App\Plugins\BuyiMeter\Services\BuyiCredentialService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Routing\Controller;

#[Group('Plugins / BuYi Meter', 'API endpoints for integrating with the BuYi vending API')]
class BuyiCredentialController extends Controller {
    public function __construct(
        private BuyiCredentialService $credentialService,
    ) {}

    public function show(): BuyiCredentialResource {
        return new BuyiCredentialResource($this->credentialService->getCredentials() ?? $this->credentialService->createCredentials());
    }

    public function update(BuyiCredentialRequest $request): BuyiCredentialResource {
        return new BuyiCredentialResource($this->credentialService->updateCredentials($request->credentials()));
    }
}
