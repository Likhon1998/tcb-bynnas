<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class CsrfTokenController extends Controller
{
    /**
     * Keep the session alive and return a fresh CSRF token for open forms.
     */
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'token' => csrf_token(),
        ]);
    }
}
