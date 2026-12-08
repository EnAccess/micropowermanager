<?php

namespace App\Plugins\AfricasTalking\Providers;

use App\Events\MessageStoredEvent;
use App\Plugins\AfricasTalking\Listeners\SmsListener;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider {
    protected $listen = [
        MessageStoredEvent::class => [SmsListener::class],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void {
        parent::boot();
    }
}
