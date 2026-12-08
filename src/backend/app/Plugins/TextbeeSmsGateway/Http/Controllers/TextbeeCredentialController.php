<?php

namespace App\Plugins\TextbeeSmsGateway\Http\Controllers;

use App\Plugins\TextbeeSmsGateway\Http\Clients\TextbeeApiClient;
use App\Plugins\TextbeeSmsGateway\Http\Requests\TextbeeCredentialRequest;
use App\Plugins\TextbeeSmsGateway\Http\Resources\TextbeeDeviceResource;
use App\Plugins\TextbeeSmsGateway\Http\Resources\TextbeeResource;
use App\Plugins\TextbeeSmsGateway\Services\TextbeeCredentialService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;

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
            'device_id' => $request->filled('device_id') ? $request->string('device_id')->toString() : null,
            'webhook_secret' => $request->filled('webhook_secret') ? $request->string('webhook_secret')->toString() : null,
            'routes' => $request->validated('routes'),
        ]);

        return TextbeeResource::make($credentials);
    }

    public function devices(): AnonymousResourceCollection {
        $apiKey = $this->credentialService->getCredentials()?->api_key;

        if (empty($apiKey)) {
            throw ValidationException::withMessages(['api_key' => 'Save the API key before loading devices.']);
        }

        return TextbeeDeviceResource::collection($this->apiClient->devices($apiKey));
    }
}
