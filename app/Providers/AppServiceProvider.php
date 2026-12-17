<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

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
        // Automatically force HTTPS when accessed via reverse proxies, Cloudflare, or tunnels
        $forwardedProto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
        $forwardedSsl = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_SSL'] ?? ''));
        $cfVisitor = (string) ($_SERVER['HTTP_CF_VISITOR'] ?? '');

        if (
            str_contains($forwardedProto, 'https') ||
            $forwardedSsl === 'on' ||
            str_contains($cfVisitor, '"https"')
        ) {
            URL::forceScheme('https');
        }
    }
}
