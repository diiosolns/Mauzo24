<?php

namespace App\Http\Middleware;

use App\Services\Tenancy\BusinessContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlatformAdmin
{
    public function __construct(private BusinessContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->context->isPlatformAdmin($request->user())) {
            abort(403, __('Platform administrators only.'));
        }

        return $next($request);
    }
}
