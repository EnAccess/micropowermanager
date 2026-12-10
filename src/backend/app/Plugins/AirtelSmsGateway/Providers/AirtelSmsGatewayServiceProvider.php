<?php

namespace App\Plugins\AirtelSmsGateway\Providers;

use App\Enums\MessagingChannel;
use App\Lib\IMessagingPluginProvider;
use App\Plugins\AirtelSmsGateway\AirtelSmsGateway;
use App\Plugins\AirtelSmsGateway\Console\Commands\InstallPackage;
use App\Plugins\AirtelSmsGateway\Models\AirtelSmsMessage;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AirtelSmsGatewayServiceProvider extends ServiceProvider implements IMessagingPluginProvider {
    public const string SLUG = 'airtel_sms_gateway';

    public function slug(): string {
        return self::SLUG;
    }

    public function displayName(): string {
        return 'Airtel SMS Gateway';
    }

    public function description(): string {
        return 'Send SMS through an Airtel bulk SMS account over SMPP.';
    }

    public function usageType(): string {
        return 'general';
    }

    public function messagingGateway(): string {
        return AirtelSmsGateway::class;
    }

    public function messagingChannel(): MessagingChannel {
        return MessagingChannel::Sms;
    }

    public function boot(): void {
        $this->app->register(RouteServiceProvider::class);
        $this->commands([InstallPackage::class]);
    }

    public function register(): void {
        $this->app->register(EventServiceProvider::class);
        $this->app->register(ObserverServiceProvider::class);
        Relation::morphMap([AirtelSmsMessage::RELATION_NAME => AirtelSmsMessage::class]);
    }
}
