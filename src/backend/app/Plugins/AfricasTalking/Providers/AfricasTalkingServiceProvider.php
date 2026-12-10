<?php

namespace App\Plugins\AfricasTalking\Providers;

use App\Enums\MessagingChannel;
use App\Lib\IMessagingPluginProvider;
use App\Plugins\AfricasTalking\AfricasTalkingGateway;
use App\Plugins\AfricasTalking\Console\Commands\InstallPackage;
use App\Plugins\AfricasTalking\Models\AfricasTalkingMessage;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\ServiceProvider;

class AfricasTalkingServiceProvider extends ServiceProvider implements IMessagingPluginProvider {
    public const string SLUG = 'africas_talking';

    public function slug(): string {
        return self::SLUG;
    }

    public function displayName(): string {
        return 'Africa\'s Talking';
    }

    public function description(): string {
        return 'This plugin developed for the communication with customers throughout Africas Talking.';
    }

    public function usageType(): string {
        return 'general';
    }

    public function messagingGateway(): string {
        return AfricasTalkingGateway::class;
    }

    public function messagingChannel(): MessagingChannel {
        return MessagingChannel::Sms;
    }

    public function boot(Filesystem $filesystem): void {
        $this->app->register(RouteServiceProvider::class);
        $this->commands([InstallPackage::class]);
    }

    public function register(): void {
        $this->app->register(EventServiceProvider::class);
        $this->app->register(ObserverServiceProvider::class);
        Relation::morphMap([AfricasTalkingMessage::RELATION_NAME => AfricasTalkingMessage::class]);
    }
}
