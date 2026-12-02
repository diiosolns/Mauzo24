<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Phase 10 — baseline security headers on every response (web, API, downloads).
 *
 *  - X-Frame-Options / frame-ancestors: pages cannot be framed by other sites (clickjacking).
 *  - X-Content-Type-Options: browsers do not guess content types (uploaded files, exports).
 *  - Referrer-Policy: other sites never see full Mauzo24 URLs (they can carry document tokens).
 *  - Permissions-Policy: only the camera (barcode scanning) is allowed, and only for Mauzo24 itself.
 *  - Strict-Transport-Security: only on HTTPS requests in production.
 * A full Content-Security-Policy is not set: the legacy theme relies on inline scripts (see docs/KNOWN_LIMITATIONS.md).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $h = $response->headers;
        $h->set('X-Frame-Options', 'SAMEORIGIN', false);
        $h->set('X-Content-Type-Options', 'nosniff', false);
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
        $h->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=(), payment=()', false);
        if (! $h->has('Content-Security-Policy')) {
            $h->set('Content-Security-Policy', "frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'");
        }
        if ($request->isSecure() && app()->environment('production')) {
            $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains', false);
        }
        $h->remove('X-Powered-By');

        return $response;
    }
}
