<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Foundation\Application;
use App\Http\Middleware\ForceJsonAccept;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(prepend: [ForceJsonAccept::class]);
        $middleware->redirectUsersTo(fn (Request $request): string => route(
            $request->user('web')->isAdmin() ? 'admin.dashboard' : 'home'
        ));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
