<?php

use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $trustedHosts = static function (): array {
            return array_values(array_unique(array_filter([
                '127.0.0.1',
                'localhost',
                parse_url((string) config('app.url', ''), PHP_URL_HOST),
            ])));
        };

        // Reject arbitrary Host headers so redirects and generated URLs cannot
        // be poisoned by a hostile hostname.
        $middleware->trustHosts(at: $trustedHosts, subdomains: false);

        $middleware->alias([
            'role' => RoleMiddleware::class,
        ]);

        $middleware->web(append: [
            SecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
