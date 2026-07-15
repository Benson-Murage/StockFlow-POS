<?php

namespace App\Providers;

use App\Listeners\LogAuthenticationEvent;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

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
