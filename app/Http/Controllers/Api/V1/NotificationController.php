<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\RowResource;
use App\Support\Api\ApiResponse;
use App\Support\Api\ListQuery;
use Illuminate\Http\Request;

/** Phase 9 — the signed-in user's in-app notifications. */
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->user()->notifications()->getQuery();
        if ($request->boolean('unread')) {
            $q->whereNull('read_at');
        }
        $q->reorder()->orderByDesc('created_at')->orderByDesc('id');
        $page = $q->paginate(ListQuery::perPage($request))->withQueryString();
        $page->through(fn ($n) => ['id' => $n->id, 'type' => class_basename($n->type), 'data' => $n->data,
            'read_at' => optional($n->read_at)->utc()->toIso8601ZuluString(), 'created_at' => optional($n->created_at)->utc()->toIso8601ZuluString()]);

        return response()->json($page->toArray() + ['meta' => ['unread' => $request->user()->unreadNotifications()->count()]]);
    }

    public function read(Request $request, string $id)
    {
        $n = $request->user()->notifications()->where('id', $id)->firstOrFail();
        $n->markAsRead();

        return ApiResponse::message(__('Notification marked as read.'));
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return ApiResponse::message(__('All notifications marked as read.'));
    }
}
