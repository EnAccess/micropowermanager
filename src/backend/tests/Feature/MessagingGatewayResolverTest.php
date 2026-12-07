<?php

namespace Tests\Feature;

use App\Lib\IMessagingGateway;
use App\Models\MainSettings;
use App\Plugins\AfricasTalking\Providers\AfricasTalkingServiceProvider;
use App\Plugins\SparkMeter\Providers\SparkMeterServiceProvider;
use App\Plugins\TextbeeSmsGateway\Providers\TextbeeSmsGatewayServiceProvider;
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

    public function testOnlyActiveMessagingPluginsAreOffered(): void {
        $this->activatePlugin(TextbeeSmsGatewayServiceProvider::SLUG);
        $this->activatePlugin(SparkMeterServiceProvider::SLUG);

        $availableGateways = $this->app->make(MessagingGatewayResolver::class)->availableGateways();

        $this->assertSame([TextbeeSmsGatewayServiceProvider::SLUG], array_column($availableGateways, 'slug'));
    }

    public function testAConfiguredGatewayCountsOnlyWhileItsPluginIsActive(): void {
        MainSettings::query()->firstOrFail()->update(['sms_gateway_plugin_slug' => AfricasTalkingServiceProvider::SLUG]);
        $resolver = $this->app->make(MessagingGatewayResolver::class);

        $this->assertFalse($resolver->isConfigured());

        $this->activatePlugin(AfricasTalkingServiceProvider::SLUG);

        $this->assertSame(AfricasTalkingServiceProvider::SLUG, $resolver->configuredGateway()->slug());
    }

    public function testMainSettingsRejectsAPluginThatCannotSendMessages(): void {
        $user = UserFactory::new()->create();
        $this->assignRole($user, 'admin');
        $mainSettings = MainSettings::query()->firstOrFail();

        $this->actingAs($user)
            ->putJson("/api/settings/main/{$mainSettings->id}", ['sms_gateway_plugin_slug' => SparkMeterServiceProvider::SLUG])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sms_gateway_plugin_slug');

        $this->actingAs($user)
            ->putJson("/api/settings/main/{$mainSettings->id}", ['sms_gateway_plugin_slug' => TextbeeSmsGatewayServiceProvider::SLUG])
            ->assertOk();
    }
}
