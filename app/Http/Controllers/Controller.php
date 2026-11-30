<?php

namespace App\Http\Controllers;

use App\Services\Tenancy\BusinessContext;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    use AuthorizesRequests;

    /** Verified active business identifier (legacy string businessid). */
    protected function businessId(): string
    {
        return app(BusinessContext::class)->idOrFail();
    }

    protected function context(): BusinessContext
    {
        return app(BusinessContext::class);
    }

    /**
     * Previously every catch block returned $e->getMessage() to the browser,
     * leaking SQL statements and schema details. Domain errors (RuntimeException
     * thrown deliberately, e.g. "Quantity exceeds available stock") are still
     * shown; anything else is logged and replaced with a generic message.
     */
    protected function failed(\Throwable $e): \Illuminate\Http\RedirectResponse
    {
        $domain = $e instanceof \RuntimeException
            && ! $e instanceof \Illuminate\Database\QueryException
            && ! $e instanceof \PDOException;

        if (! $domain) {
            report($e);
        }

        $message = $domain ? $e->getMessage() : 'The operation could not be completed. Please try again or contact support.';

        return back()->withInput()->withErrors(['error' => 'An error occurred: '.$message]);
    }
}
