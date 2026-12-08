<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /** One year. */
    private const HSTS_MAX_AGE_SECONDS = 31_536_000;

    /**
     * Add browser security headers; local development is left alone because Herd and Boost inject inline scripts.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->isLocal()) {
            return $next($request);
        }

        Vite::useCspNonce();

        $response = $next($request);

        $response->headers->add([
            'Content-Security-Policy' => $request->routeIs('filament.*') ? $this->panelPolicy() : $this->sitePolicy(),
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
        ]);

        if ($request->secure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age='.self::HSTS_MAX_AGE_SECONDS);
        }

        return $response;
    }

    /**
     * Public pages run only their own scripts plus the nonced theme script; style attributes stay allowed for the Kraepelin chart.
     */
    private function sitePolicy(): string
    {
        $devServer = Vite::isRunningHot() ? ' '.trim(file_get_contents(Vite::hotFile())) : '';
        $devSocket = $devServer === '' ? '' : ' '.preg_replace('/^http/', 'ws', ltrim($devServer));

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-".Vite::cspNonce()."'".$devServer,
            "style-src 'self' 'unsafe-inline'".$devServer,
            "img-src 'self' data:",
            "font-src 'self'".$devServer,
            "connect-src 'self'".$devServer.$devSocket,
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }

    /**
     * Filament and Alpine need inline scripts and eval, so the panel only gets the restrictions that do not break them.
     */
    private function panelPolicy(): string
    {
        return "frame-ancestors 'none'; base-uri 'self'; object-src 'none'; form-action 'self'";
    }
}
