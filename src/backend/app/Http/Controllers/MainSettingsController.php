<?php

namespace App\Http\Controllers;

use App\Http\Resources\ApiResource;
use App\Models\MainSettings;
use App\Services\MainSettingsService;
use App\Services\MessagingGatewayResolver;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MainSettingsController extends Controller {
    public function __construct(
        private MainSettingsService $mainSettingsService,
        private MessagingGatewayResolver $messagingGatewayResolver,
    ) {}

    public function index(): ApiResource {
        return ApiResource::make($this->mainSettingsService->getAll()->first());
    }

    public function update(MainSettings $mainSettings, Request $request): ApiResource {
        $request->validate(['sms_gateway_plugin_slug' => ['sometimes', 'nullable', Rule::in(array_keys($this->messagingGatewayResolver->messagingPlugins()))]]);

        $mainSettingsData = $request->only([
            'site_title',
            'company_name',
            'currency',
            'country',
            'language',
            'vat_energy',
            'vat_appliance',
            'usage_type',
            'sms_gateway_plugin_slug',
            'transaction_sms_enabled',
            'down_payment_max_token_days',
        ]);

        $updated = $this->mainSettingsService->update($mainSettings, $mainSettingsData);

        return ApiResource::make($updated);
    }

    public function getAvailableSmsGateways(): ApiResource {
        $availableGateways = $this->messagingGatewayResolver->availableGateways();

        return ApiResource::make($availableGateways);
    }
}
