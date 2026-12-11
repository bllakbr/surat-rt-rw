<?php

namespace App\Providers;

use App\Models\User;
use App\Notifications\Channels\DatabaseLetterRequestNotificationChannel;
use App\Notifications\Channels\EmailLetterRequestNotificationChannel;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->tag([
            EmailLetterRequestNotificationChannel::class,
            DatabaseLetterRequestNotificationChannel::class,
        ], 'letter-request-notification-channels');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
    }
}
