<?php

use App\Http\Middleware\LogoutInactiveUser;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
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
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustHosts();
        // Admin file links go to the panel login; everything else to the library login.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('files/attachments/*') ? route('filament.admin.auth.login') : route('login'));
        $middleware->append(SecurityHeaders::class);
        $middleware->web([
            SetLocale::class,
            LogoutInactiveUser::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
