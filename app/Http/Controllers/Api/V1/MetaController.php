<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;

/** Phase 9 — connectivity check for mobile apps (no sign-in needed). */
class MetaController extends Controller
{
    public function ping()
    {
        return ApiResponse::item([
            'status' => 'ok',
            'api_version' => 'v1',
            'server_time' => now()->utc()->toIso8601ZuluString(),
            'min_supported_app_version' => config('api.min_app_version'),
        ]);
    }
}
