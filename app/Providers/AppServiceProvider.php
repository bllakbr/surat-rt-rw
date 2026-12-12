<?php

namespace App\Providers;

use App\Models\User;
use App\Notifications\Channels\DatabaseLetterRequestNotificationChannel;
use App\Notifications\Channels\EmailLetterRequestNotificationChannel;
use App\Policies\UserPolicy;
use App\Services\UploadStorage;
use DateTimeInterface;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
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
        UploadStorage::assertSafeConfiguration();

        Gate::policy(User::class, UserPolicy::class);

        if (UploadStorage::localMode()) {
            Storage::disk(UploadStorage::disk())->buildTemporaryUploadUrlsUsing(
                fn (string $path, DateTimeInterface $expiration, array $options): array => UploadStorage::localTemporaryUploadUrl(
                    $path,
                    $expiration,
                    $options,
                ),
            );
        }
    }
}
