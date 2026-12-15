<?php

namespace App\Services;

use App\Lib\IMessagingPluginProvider;
use Illuminate\Container\Attributes\Scoped;

/**
 * Scoped so that serializing many messages, each looking up its plugin, shares one memoized plugin list.
 */
#[Scoped]
class MessagingGatewayResolver {
    public function __construct(
        private PluginsService $pluginsService,
        private MainSettingsService $mainSettingsService,
    ) {}

    /**
     * @return array<string, IMessagingPluginProvider> keyed by plugin slug
     */
    public function messagingPlugins(): array {
        return once(function (): array {
            /** @var array<string, IMessagingPluginProvider> $providers */
            $providers = app()->getProviders(IMessagingPluginProvider::class);

            return collect($providers)
                ->keyBy(fn (IMessagingPluginProvider $provider): string => $provider->slug())
                ->all();
        });
    }

    /**
     * Every installed messaging plugin, so a selected but inactive one stays visible in the settings. Active plugins come first.
     *
     * @return list<array{slug: string, display_name: string, channel: string, is_active: bool}>
     */
    public function availableGateways(): array {
        return collect($this->messagingPlugins())
            ->map(fn (IMessagingPluginProvider $provider): array => [
                'slug' => $provider->slug(),
                'display_name' => $provider->displayName(),
                'channel' => $provider->messagingChannel()->value,
                'is_active' => $this->pluginsService->isPluginActive($provider->slug()),
            ])
            ->sortByDesc('is_active')
            ->values()
            ->all();
    }

    /**
     * The primary and then the secondary messaging plugin, as long as each is installed and active.
     *
     * @return list<IMessagingPluginProvider>
     */
    public function messagingGateways(): array {
        $mainSettings = $this->mainSettingsService->getAll()->first();
        $messagingPlugins = $this->messagingPlugins();

        return collect([$mainSettings?->messaging_plugin_slug_primary, $mainSettings?->messaging_plugin_slug_secondary])
            ->filter()
            ->unique()
            ->map(fn (string $slug): ?IMessagingPluginProvider => $messagingPlugins[$slug] ?? null)
            ->filter(fn (?IMessagingPluginProvider $provider): bool => $provider instanceof IMessagingPluginProvider && $this->pluginsService->isPluginActive($provider->slug()))
            ->values()
            ->all();
    }

    public function isConfigured(): bool {
        return $this->messagingGateways() !== [];
    }
}
