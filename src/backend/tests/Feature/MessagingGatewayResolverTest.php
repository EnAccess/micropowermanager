<?php

namespace Tests\Feature;

use App\Lib\IMessagingGateway;
use App\Lib\IMessagingPluginProvider;
use App\Models\MainSettings;
use App\Models\User;
use App\Plugins\AfricasTalking\Providers\AfricasTalkingServiceProvider;
use App\Plugins\SparkMeter\Providers\SparkMeterServiceProvider;
use App\Plugins\TextbeeSmsGateway\Providers\TextbeeSmsGatewayServiceProvider;
use App\Plugins\ViberMessaging\Providers\ViberMessagingServiceProvider;
use App\Services\MessagingGatewayResolver;
use Database\Factories\UserFactory;
use Tests\TestCase;

class MessagingGatewayResolverTest extends TestCase {
    public function testEveryMessagingPluginNamesAMessagingGateway(): void {
        $messagingPlugins = $this->app->make(MessagingGatewayResolver::class)->messagingPlugins();

        $this->assertNotEmpty($messagingPlugins);
        foreach ($messagingPlugins as $slug => $provider) {
            $this->assertTrue(is_subclass_of($provider->messagingGateway(), IMessagingGateway::class), "{$slug} must name an IMessagingGateway.");
        }
    }

    public function testEveryInstalledMessagingPluginIsOfferedWithItsChannelAndWhetherItIsActive(): void {
        $this->activatePlugin(TextbeeSmsGatewayServiceProvider::SLUG);
        $this->activatePlugin(SparkMeterServiceProvider::SLUG);

        $availableGateways = collect($this->app->make(MessagingGatewayResolver::class)->availableGateways())->keyBy('slug');

        $this->assertFalse($availableGateways->has(SparkMeterServiceProvider::SLUG));
        $this->assertSame(
            ['slug' => TextbeeSmsGatewayServiceProvider::SLUG, 'display_name' => 'TextBee SMS Gateway', 'channel' => 'sms', 'is_active' => true],
            $availableGateways[TextbeeSmsGatewayServiceProvider::SLUG],
        );
        $this->assertSame(
            ['slug' => ViberMessagingServiceProvider::SLUG, 'display_name' => 'Viber Messaging', 'channel' => 'viber', 'is_active' => false],
            $availableGateways[ViberMessagingServiceProvider::SLUG],
        );
    }

    public function testActiveMessagingPluginsAreOfferedFirst(): void {
        $slugs = array_column($this->app->make(MessagingGatewayResolver::class)->availableGateways(), 'slug');
        $lastSlug = end($slugs);

        $this->activatePlugin($lastSlug);

        $availableGateways = $this->app->make(MessagingGatewayResolver::class)->availableGateways();

        $this->assertSame($lastSlug, $availableGateways[0]['slug']);
        $this->assertSame(array_values(array_diff($slugs, [$lastSlug])), array_column(array_slice($availableGateways, 1), 'slug'));
    }

    public function testTheMessagingProvidersEndpointListsTheInstalledMessagingPlugins(): void {
        $user = UserFactory::new()->create();
        $this->assignRole($user, 'admin');

        $this->actingAs($user)
            ->getJson('/api/settings/messaging-providers')
            ->assertOk()
            ->assertJsonFragment(['slug' => ViberMessagingServiceProvider::SLUG, 'display_name' => 'Viber Messaging', 'channel' => 'viber', 'is_active' => false]);
    }

    public function testTheGatewaysAreThePrimaryAndThenTheSecondary(): void {
        $this->configureProviders(ViberMessagingServiceProvider::SLUG, AfricasTalkingServiceProvider::SLUG);
        $this->activatePlugin(ViberMessagingServiceProvider::SLUG);
        $this->activatePlugin(AfricasTalkingServiceProvider::SLUG);

        $this->assertSame(
            [ViberMessagingServiceProvider::SLUG, AfricasTalkingServiceProvider::SLUG],
            $this->messagingGatewaySlugs(),
        );
    }

    public function testASlugSelectedTwiceIsTriedOnce(): void {
        $this->configureProviders(AfricasTalkingServiceProvider::SLUG, AfricasTalkingServiceProvider::SLUG);
        $this->activatePlugin(AfricasTalkingServiceProvider::SLUG);

        $this->assertSame([AfricasTalkingServiceProvider::SLUG], $this->messagingGatewaySlugs());
    }

    public function testAnInactiveOrUninstalledPluginIsSkipped(): void {
        $this->configureProviders(AfricasTalkingServiceProvider::SLUG, 'removed_messaging_plugin');
        $resolver = $this->app->make(MessagingGatewayResolver::class);

        $this->assertSame([], $this->messagingGatewaySlugs());
        $this->assertFalse($resolver->isConfigured());

        $this->activatePlugin(AfricasTalkingServiceProvider::SLUG);

        $this->assertSame([AfricasTalkingServiceProvider::SLUG], $this->messagingGatewaySlugs());
        $this->assertTrue($resolver->isConfigured());
    }

    public function testMainSettingsStoresAPrimaryAndASecondaryEvenWhileTheyAreInactive(): void {
        $mainSettings = MainSettings::query()->firstOrFail();

        $this->actingAs($this->admin())
            ->putJson("/api/settings/main/{$mainSettings->id}", [
                'messaging_plugin_slug_primary' => ViberMessagingServiceProvider::SLUG,
                'messaging_plugin_slug_secondary' => TextbeeSmsGatewayServiceProvider::SLUG,
            ])
            ->assertOk()
            ->assertJsonPath('data.messaging_plugin_slug_primary', ViberMessagingServiceProvider::SLUG)
            ->assertJsonPath('data.messaging_plugin_slug_secondary', TextbeeSmsGatewayServiceProvider::SLUG);
    }

    public function testMainSettingsRejectsAPluginThatCannotSendMessages(): void {
        $mainSettings = MainSettings::query()->firstOrFail();

        $this->actingAs($this->admin())
            ->putJson("/api/settings/main/{$mainSettings->id}", [
                'messaging_plugin_slug_primary' => SparkMeterServiceProvider::SLUG,
                'messaging_plugin_slug_secondary' => SparkMeterServiceProvider::SLUG,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['messaging_plugin_slug_primary', 'messaging_plugin_slug_secondary']);
    }

    public function testMainSettingsRejectsASecondaryEqualToThePrimary(): void {
        $mainSettings = MainSettings::query()->firstOrFail();

        $this->actingAs($this->admin())
            ->putJson("/api/settings/main/{$mainSettings->id}", [
                'messaging_plugin_slug_primary' => TextbeeSmsGatewayServiceProvider::SLUG,
                'messaging_plugin_slug_secondary' => TextbeeSmsGatewayServiceProvider::SLUG,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['messaging_plugin_slug_secondary' => 'must differ']);
    }

    public function testMainSettingsRejectsASecondaryEqualToTheStoredPrimary(): void {
        $mainSettings = MainSettings::query()->firstOrFail();
        $mainSettings->update(['messaging_plugin_slug_primary' => TextbeeSmsGatewayServiceProvider::SLUG]);

        $this->actingAs($this->admin())
            ->putJson("/api/settings/main/{$mainSettings->id}", ['messaging_plugin_slug_secondary' => TextbeeSmsGatewayServiceProvider::SLUG])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['messaging_plugin_slug_secondary' => 'must differ']);
    }

    public function testMainSettingsRejectsASecondaryWithoutAPrimary(): void {
        $mainSettings = MainSettings::query()->firstOrFail();

        $this->actingAs($this->admin())
            ->putJson("/api/settings/main/{$mainSettings->id}", [
                'messaging_plugin_slug_primary' => null,
                'messaging_plugin_slug_secondary' => TextbeeSmsGatewayServiceProvider::SLUG,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['messaging_plugin_slug_secondary' => 'Select a default messaging provider']);
    }

    private function admin(): User {
        $user = UserFactory::new()->create();
        $this->assignRole($user, 'admin');

        return $user;
    }

    private function configureProviders(?string $primary, ?string $secondary): void {
        MainSettings::query()->firstOrFail()->update([
            'messaging_plugin_slug_primary' => $primary,
            'messaging_plugin_slug_secondary' => $secondary,
        ]);
    }

    /**
     * @return list<string>
     */
    private function messagingGatewaySlugs(): array {
        return array_map(
            fn (IMessagingPluginProvider $provider): string => $provider->slug(),
            $this->app->make(MessagingGatewayResolver::class)->messagingGateways(),
        );
    }
}
