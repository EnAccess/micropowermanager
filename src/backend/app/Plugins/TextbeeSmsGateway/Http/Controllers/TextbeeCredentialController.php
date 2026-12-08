<?php

namespace App\Plugins\TextbeeSmsGateway\Http\Controllers;

use App\Plugins\TextbeeSmsGateway\Http\Clients\TextbeeApiClient;
use App\Plugins\TextbeeSmsGateway\Http\Requests\TextbeeCredentialRequest;
use App\Plugins\TextbeeSmsGateway\Http\Resources\TextbeeDeviceResource;
use App\Plugins\TextbeeSmsGateway\Http\Resources\TextbeeResource;
use App\Plugins\TextbeeSmsGateway\Services\TextbeeCredentialService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;

#[Group('Plugins / Textbee SMS Gateway', 'API endpoints for integrating with the Textbee SMS gateway')]
class TextbeeCredentialController extends Controller {
    public function __construct(
        private TextbeeCredentialService $credentialService,
        private TextbeeApiClient $apiClient,
    ) {}

    public function show(): TextbeeResource {
        return TextbeeResource::make($this->credentialService->getCredentials());
    }

    public function update(TextbeeCredentialRequest $request): TextbeeResource {
        $credentials = $this->credentialService->updateCredentials([
            'id' => $request->integer('id'),
            'api_key' => $request->string('api_key')->toString(),
            'device_id' => $request->string('device_id')->toString(),
            'webhook_secret' => $request->filled('webhook_secret') ? $request->string('webhook_secret')->toString() : null,
            'routes' => $request->validated('routes'),
        ]);

        return TextbeeResource::make($credentials);
    }

    /**
     * Takes the API key from the form so devices can be picked before the credentials are saved.
     */
    public function devices(Request $request): AnonymousResourceCollection {
        $request->validate(['api_key' => ['required', 'string']]);

        return TextbeeDeviceResource::collection($this->apiClient->devices($request->string('api_key')->toString()));
    }
}
