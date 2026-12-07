<?php

namespace App\Services;

use App\Exceptions\MessagingGatewayNotConfiguredException;
use App\Lib\IMessagingPluginProvider;

class MessagingGatewayResolver {
    public function __construct(
        private PluginsService $pluginsService,
        private MainSettingsService $mainSettingsService,
    ) {}

    /**
     * @return array<string, IMessagingPluginProvider> keyed by plugin slug
     */
    public function messagingPlugins(): array {
        /** @var array<string, IMessagingPluginProvider> $providers */
        $providers = app()->getProviders(IMessagingPluginProvider::class);

        return collect($providers)
            ->keyBy(fn (IMessagingPluginProvider $provider): string => $provider->slug())
            ->all();
    }

    /**
     * The gateways the tenant can choose from, i.e. its active messaging plugins.
     *
     * @return list<array{slug: string, display_name: string}>
     */
    public function availableGateways(): array {
        $activePlugins = array_filter(
            $this->messagingPlugins(),
            fn (IMessagingPluginProvider $provider): bool => $this->pluginsService->isPluginActive($provider->slug()),
        );

        return array_values(array_map(
            fn (IMessagingPluginProvider $provider): array => ['slug' => $provider->slug(), 'display_name' => $provider->displayName()],
            $activePlugins,
        ));
    }

    /**
     * @throws MessagingGatewayNotConfiguredException
     */
    public function configuredGateway(): IMessagingPluginProvider {
        $slug = $this->mainSettingsService->getAll()->first()?->sms_gateway_plugin_slug;
        $provider = $slug === null ? null : $this->messagingPlugins()[$slug] ?? null;

        if (!$provider instanceof IMessagingPluginProvider || !$this->pluginsService->isPluginActive($slug)) {
            throw new MessagingGatewayNotConfiguredException();
        }

        return $provider;
    }

    public function isConfigured(): bool {
        try {
            $this->configuredGateway();

            return true;
        } catch (MessagingGatewayNotConfiguredException) {
            return false;
        }
    }
}
