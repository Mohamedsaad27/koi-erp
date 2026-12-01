<?php

use App\Modules\Access\Middleware\EnsureUserIsActive;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->appendToGroup('web', EnsureUserIsActive::class);

        $middleware->redirectGuestsTo(fn () => route('access.login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Business rule violations: safe Arabic message, stable English code.
        $exceptions->render(function (BusinessRuleException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'code' => $e->errorCode(),
                    'message' => $e->getMessage(),
                    'errors' => (object) [],
                ], 409);
            }

            return back()->withInput($request->except(['password', 'password_confirmation']))->with('error', $e->getMessage());
        });
    })->create();
