<?php

namespace App\Services;

use App\Enums\MessageChannel;
use App\Exceptions\NoActiveSmsProviderException;
use App\Models\Message;
use App\Plugins\AfricasTalking\AfricasTalkingGateway;
use App\Plugins\AfricasTalking\Providers\AfricasTalkingServiceProvider;
use App\Plugins\AirtelSmsGateway\AirtelSmsGateway;
use App\Plugins\AirtelSmsGateway\Providers\AirtelSmsGatewayServiceProvider;
use App\Plugins\EgoSmsGateway\EgoSmsGateway;
use App\Plugins\EgoSmsGateway\Providers\EgoSmsGatewayServiceProvider;
use App\Plugins\TextbeeSmsGateway\Providers\TextbeeSmsGatewayServiceProvider;
use App\Plugins\TextbeeSmsGateway\TextbeeSmsGateway;
use App\Plugins\ViberMessaging\Models\ViberContact;
use App\Plugins\ViberMessaging\Providers\ViberMessagingServiceProvider;
use App\Plugins\ViberMessaging\Services\ViberContactService;
use App\Plugins\ViberMessaging\ViberGateway;
use Illuminate\Support\Facades\Log;

class SmsGatewayResolverService {
    private const array SMS_GATEWAY_PLUGINS = [
        AfricasTalkingServiceProvider::SLUG,
        AirtelSmsGatewayServiceProvider::SLUG,
        EgoSmsGatewayServiceProvider::SLUG,
        TextbeeSmsGatewayServiceProvider::SLUG,
        ViberMessagingServiceProvider::SLUG,
    ];

    public function __construct(
        private PluginsService $pluginsService,
        private ViberContactService $viberContactService,
        private MainSettingsService $mainSettingsService,
        private MpmPluginCatalog $mpmPluginCatalog,
    ) {}

    /**
     * SMS gateways the tenant can choose from, i.e. its active SMS gateway plugins.
     *
     * @return list<array{slug: string, display_name: string}>
     */
    public function getAvailableSmsGateways(): array {
        $activeGateways = array_filter(
            self::SMS_GATEWAY_PLUGINS,
            $this->pluginsService->isPluginActive(...),
        );

        return array_values(array_map(
            fn (string $gateway): array => ['slug' => $gateway, 'display_name' => $this->mpmPluginCatalog->displayName($gateway)],
            $activeGateways,
        ));
    }

    /**
     * Determine the gateway for the given receiver from the one configured in main settings.
     *
     * @return array{0: string, 1: string|null} [gateway plugin slug, viberId]
     *
     * @throws NoActiveSmsProviderException
     */
    public function determineGateway(string $receiver): array {
        $gateway = $this->configuredGateway();
        $viberId = null;

        if ($gateway === ViberMessagingServiceProvider::SLUG) {
            $viberContact = $this->viberContactService->getByReceiverPhoneNumber($receiver);
            if (!$viberContact instanceof ViberContact) {
                Log::warning('Receiver does not have Viber contact, falling back to alternative gateway', [
                    'receiver' => $receiver,
                ]);
                $gateway = null;
            } else {
                $viberId = $viberContact->viber_id;
            }
        }

        if ($gateway === null) {
            Log::warning('No active SMS provider configured', ['receiver' => $receiver]);

            throw new NoActiveSmsProviderException('No active SMS provider is configured. Please configure an SMS gateway in Main Settings or enable a plugin (AfricasTalking, TextBee, EgoSMS, Airtel SMS, or Viber Messaging).');
        }

        return [$gateway, $viberId];
    }

    public function isSmsGatewayConfigured(): bool {
        try {
            return $this->configuredGateway() !== null;
        } catch (\Exception $e) {
            Log::error('Error while checking if SMS gateway is configured', ['error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Resolve the gateway instance and prepare the arguments for sending SMS.
     *
     * @param array{body?: string, receiver?: string, viberId?: string|null} $params
     *
     * @return array{gateway: ViberGateway|AfricasTalkingGateway|TextbeeSmsGateway|EgoSmsGateway|AirtelSmsGateway, args: array<int, mixed>}
     */
    public function resolveGatewayAndArgs(string $gateway, Message $message, array $params = []): array {
        $body = $params['body'] ?? $message->body;
        $receiver = $params['receiver'] ?? $message->receiver;
        $viberId = $params['viberId'] ?? null;

        return match ($gateway) {
            ViberMessagingServiceProvider::SLUG => [
                'gateway' => resolve(ViberGateway::class),
                'args' => [$body, $viberId, $message],
            ],
            AfricasTalkingServiceProvider::SLUG => [
                'gateway' => resolve(AfricasTalkingGateway::class),
                'args' => [$body, $receiver, $message],
            ],
            TextbeeSmsGatewayServiceProvider::SLUG => [
                'gateway' => resolve(TextbeeSmsGateway::class),
                'args' => [$body, $receiver, $message],
            ],
            EgoSmsGatewayServiceProvider::SLUG => [
                'gateway' => resolve(EgoSmsGateway::class),
                'args' => [$body, $receiver, $message],
            ],
            AirtelSmsGatewayServiceProvider::SLUG => [
                'gateway' => resolve(AirtelSmsGateway::class),
                'args' => [$body, $receiver, $message],
            ],
            default => throw new \InvalidArgumentException("Unsupported SMS gateway: {$gateway}"),
        };
    }

    public function channelFor(string $gateway): MessageChannel {
        return $gateway === ViberMessagingServiceProvider::SLUG ? MessageChannel::Viber : MessageChannel::Sms;
    }

    private function configuredGateway(): ?string {
        $gateway = $this->mainSettingsService->getAll()->first()?->sms_gateway_plugin_slug;

        return in_array($gateway, self::SMS_GATEWAY_PLUGINS, true) ? $gateway : null;
    }
}
