<?php

declare(strict_types=1);

namespace MertAydin\\TwoFactorAuth;

use Illuminate\\Support\\ServiceProvider;

class TwoFactorAuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/two-factor-auth.php', 'two-factor-auth');
        $this->app->singleton(TwoFactorAuthentication::class);
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/two-factor-auth.php' => config_path('two-factor-auth.php'),
        ], 'two-factor-auth-config');

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }
}
