<?php

namespace App\Http\Controllers;

use App\Support\AppAlerts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppAlertController extends Controller
{
    public function markRead(Request $request): JsonResponse
    {
        AppAlerts::markRead($request->user());

        return response()->json([
            'ok' => true,
            'unread' => 0,
        ]);
    }
}
