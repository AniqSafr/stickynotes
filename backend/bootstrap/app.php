<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Nginx Proxy Manager terminates TLS and forwards plain http to us over
        // the internal docker network. Without this, Laravel believes the request
        // really was http:// and stamps that scheme onto every generated URL — so
        // @vite emits http:// script/style tags into an https:// page, the browser
        // blocks them as mixed content, and the app loads with no CSS and no JS.
        // Form actions hit the same problem: NPM 301s them to https, and browsers
        // downgrade a 301'd POST to GET, silently dropping the body.
        //
        // Trusting every proxy is safe here specifically because the container
        // publishes no ports (see docker-compose.yml) — NPM is the only thing that
        // can reach it, so X-Forwarded-* cannot be spoofed from outside. Narrow
        // this to the docker subnet if a port is ever published.
        $middleware->trustProxies(at: '*');

        // Tiptap JSON must reach the DB untouched. Trimming turned a space-only
        // text node into "" and then null, and Tiptap discards a doc holding
        // one: the note opened EMPTY and the next autosave wiped its body.
        // ConvertEmptyStringsToNull needs no exception: Tiptap never emits "".
        $middleware->trimStrings(except: ['content.*']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // When unauthenticated user hits a protected route,
        // redirect to login page instead of throwing a JSON error
        $exceptions->render(function (AuthenticationException $e, $request) {
            return redirect()->route('login')
                ->with('error', 'Please log in to continue.');
        });
    })->create();
