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
        $request->mergeIfMissing([
            'messaging_plugin_slug_primary' => $mainSettings->messaging_plugin_slug_primary,
            'messaging_plugin_slug_secondary' => $mainSettings->messaging_plugin_slug_secondary,
        ]);
        $messagingPluginSlugs = array_keys($this->messagingGatewayResolver->messagingPlugins());
        $request->validate([
            'messaging_plugin_slug_primary' => ['nullable', Rule::in($messagingPluginSlugs)],
            'messaging_plugin_slug_secondary' => [
                'nullable',
                Rule::in($messagingPluginSlugs),
                Rule::prohibitedIf(fn (): bool => !$request->filled('messaging_plugin_slug_primary')),
                'different:messaging_plugin_slug_primary',
            ],
        ], [
            'messaging_plugin_slug_secondary.prohibited' => 'Select a default messaging provider before choosing a fallback.',
            'messaging_plugin_slug_secondary.different' => 'The fallback messaging provider must differ from the default.',
        ]);

        $mainSettingsData = $request->only([
            'site_title',
            'company_name',
            'currency',
            'country',
            'language',
            'vat_energy',
            'vat_appliance',
            'usage_type',
            'messaging_plugin_slug_primary',
            'messaging_plugin_slug_secondary',
            'transaction_sms_enabled',
            'down_payment_max_token_days',
        ]);

        $updated = $this->mainSettingsService->update($mainSettings, $mainSettingsData);

        return ApiResource::make($updated);
    }

    public function messagingProviders(): ApiResource {
        return ApiResource::make($this->messagingGatewayResolver->availableGateways());
    }
}
