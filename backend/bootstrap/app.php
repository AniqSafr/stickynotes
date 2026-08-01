<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Auth\AuthenticationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // No custom middleware needed — Laravel's built-in 'auth' handles it
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // When unauthenticated user hits a protected route,
        // redirect to login page instead of throwing a JSON error
        $exceptions->render(function (AuthenticationException $e, $request) {
            return redirect()->route('login')
                ->with('error', 'Please log in to continue.');
        });
    })->create();