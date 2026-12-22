<?php

namespace App\Plugins\SteamaMeter\Providers;

use App\Events\MessageReceivedEvent;
use App\Plugins\SteamaMeter\Listeners\SmsListener;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider {
    protected $listen = [
        MessageReceivedEvent::class => [SmsListener::class],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void {
        parent::boot();
    }
}
