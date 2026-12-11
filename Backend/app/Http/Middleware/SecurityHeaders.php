<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    private const NO_STORE_ROUTES = [
        'login',
        'register',
        'register.show',
        'register.edit',
        'status.form',
        'status.lookup',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');
        $response->headers->set('Cross-Origin-Resource-Policy', 'same-origin');

        // All first-party scripts and styles live on this origin. Inline
        // scripts/styles are still required by the existing Blade pages.
        $response->headers->set(
            'Content-Security-Policy',
            "default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'self'; "
            ."img-src 'self' data:; font-src 'self' data:; style-src 'self' 'unsafe-inline'; "
            ."script-src 'self' 'unsafe-inline'; connect-src 'self'; form-action 'self'; "
            ."frame-src 'none'; worker-src 'none'; manifest-src 'self'"
        );

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $routeName = $request->route()?->getName();

        if ($request->user() || in_array($routeName, self::NO_STORE_ROUTES, true)) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
            $response->headers->set('Pragma', 'no-cache');
        }

        return $response;
    }
}
