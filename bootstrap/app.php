<?php

use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\EnsurePermission;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Only trust forwarded headers from known proxies. Wildcard trust
        // lets any direct client spoof X-Forwarded-For, which poisons the
        // login throttle key and every IP written to the audit trails.
        // A Cloudflare Tunnel on this host terminates at loopback, so the
        // default trusts loopback only; set TRUSTED_PROXIES (comma-separated
        // IPs/CIDRs) when the app really sits behind a remote proxy tier.
        $trustedProxies = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('TRUSTED_PROXIES', '127.0.0.1,::1'))
        )));
        $middleware->trustProxies(at: $trustedProxies ?: ['127.0.0.1', '::1']);
        $middleware->web(append: [AddSecurityHeaders::class]);
        $middleware->alias([
            'roleperm' => EnsurePermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
