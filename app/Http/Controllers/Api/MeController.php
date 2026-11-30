<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Rbac\BusinessAuthorizer;
use Illuminate\Http\Request;

class MeController extends Controller
{
    public function show(Request $request, BusinessAuthorizer $authorizer)
    {
        $effective = $authorizer->effective($request->user());

        return response()->json([
            'user' => $request->user()->only(['id', 'name', 'phone']),
            'business' => $this->context()->business()?->only(['businessid', 'name']),
            'access_source' => $effective->source,
            'roles' => $effective->roles,
            'permissions' => $effective->keys,
        ]);
    }
}
