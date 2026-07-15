<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use App\Listeners\LogAuthenticationEvent;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        Login::class => [
            LogAuthenticationEvent::class,
        ],
        Logout::class => [
            LogAuthenticationEvent::class,
        ],
        Failed::class => [
            LogAuthenticationEvent::class,
        ],
        Lockout::class => [
            LogAuthenticationEvent::class,
        ],
    ];

    public function boot(): void
    {
        //
    }
}
