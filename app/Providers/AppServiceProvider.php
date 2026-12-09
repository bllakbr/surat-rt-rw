<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);

        if (app()->isProduction()) {
            $accessKeyId = (string) env('AWS_ACCESS_KEY_ID');
            $secretAccessKey = (string) env('AWS_SECRET_ACCESS_KEY');

            Log::info('S3 credential environment diagnostic', [
                'access_key_id_present' => $accessKeyId !== '',
                'access_key_id_length' => strlen($accessKeyId),
                'secret_access_key_present' => $secretAccessKey !== '',
                'secret_access_key_length' => strlen($secretAccessKey),
                'filesystem_disk' => (string) env('FILESYSTEM_DISK'),
            ]);
        }
    }
}
