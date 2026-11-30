<?php

namespace App\Http\Middleware;

use App\Services\Audit\AuditLogger;
use App\Services\Tenancy\AccessRights;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: ->middleware('module:sales'). Required level follows the HTTP method
 * (GET = view, POST = add, PUT/PATCH/DELETE = full). With
 * MAUZO_ENFORCE_ACCESS_RIGHTS=false (default) denials are only audited.
 */
class CheckModuleAccess
{
    public function __construct(private AccessRights $rights, private AuditLogger $audit) {}

    public function handle(Request $request, Closure $next, string $module, ?string $level = null): Response
    {
        $required = $level !== null ? (int) $level : AccessRights::requiredForMethod($request->method());

        if (! $this->rights->allows($module, $required)) {
            $enforced = (bool) config('mauzo.enforce_access_rights');
            $this->audit->log($enforced ? 'authz.module_denied' : 'authz.module_would_deny', meta: [
                'module' => $module,
                'required' => $required,
                'level' => $this->rights->level($module),
                'route' => $request->route()?->getName(),
            ]);

            if ($enforced) {
                abort(403, 'You do not have permission for this action.');
            }
        }

        return $next($request);
    }
}
