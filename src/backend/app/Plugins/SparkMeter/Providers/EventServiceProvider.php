<?php

namespace App\Plugins\SparkMeter\Providers;

use App\Events\MessageStoredEvent;
use App\Events\TransactionSuccessfulEvent;
use App\Plugins\SparkMeter\Listeners\SmsListener;
use App\Plugins\SparkMeter\Listeners\TransactionListener;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider {
    protected $listen = [
        MessageStoredEvent::class => [SmsListener::class],
        TransactionSuccessfulEvent::class => [TransactionListener::class],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void {
        parent::boot();
    }
}
