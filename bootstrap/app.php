<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/dashboard');

        $middleware->alias([
            'active' => \App\Http\Middleware\EnsureUserIsActive::class,
            'permission' => \App\Http\Middleware\EnsurePermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, \Illuminate\Http\Request $request) {
            $message = __('This page expired. Your entries were kept — please submit again.');

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'reload' => true,
                ], 419);
            }

            // Session still alive but CSRF token rotated (long form / multi-tab).
            if ($request->user()) {
                return redirect()
                    ->back()
                    ->withInput($request->except([
                        '_token',
                        'password',
                        'password_confirmation',
                        'current_password',
                        'chalan_photos',
                        'image',
                    ]))
                    ->with('warning', $message);
            }

            return redirect()
                ->guest('/login')
                ->with('status', __('Your session expired. Please sign in again.'));
        });
    })->create();
