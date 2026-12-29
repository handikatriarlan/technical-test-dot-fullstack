<?php

namespace App\Providers;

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
        // Fall back to log transport when no Resend key is configured so local and CI runs do not throw.
        if (
            config('mail.default') === 'resend'
            && blank(config('services.resend.key'))
            && blank(config('resend.api_key'))
        ) {
            config(['mail.default' => 'log']);
        }
    }
}
