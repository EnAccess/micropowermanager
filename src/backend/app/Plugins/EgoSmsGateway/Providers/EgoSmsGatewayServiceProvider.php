<?php

namespace App\Plugins\EgoSmsGateway\Providers;

use App\Enums\MessagingChannel;
use App\Lib\IMessagingPluginProvider;
use App\Plugins\EgoSmsGateway\Console\Commands\InstallPackage;
use App\Plugins\EgoSmsGateway\EgoSmsGateway;
use App\Plugins\EgoSmsGateway\Models\EgoSmsMessage;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class EgoSmsGatewayServiceProvider extends ServiceProvider implements IMessagingPluginProvider {
    public const string SLUG = 'ego_sms_gateway';

    public function slug(): string {
        return self::SLUG;
    }

    public function displayName(): string {
        return 'EgoSMS Gateway';
    }

    public function description(): string {
        return 'Send SMS through EgoSMS, a bulk SMS provider in Uganda.';
    }

    public function usageType(): string {
        return 'general';
    }

    public function messagingGateway(): string {
        return EgoSmsGateway::class;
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
        Relation::morphMap([EgoSmsMessage::RELATION_NAME => EgoSmsMessage::class]);
    }
}
