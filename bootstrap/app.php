<?php

use App\Http\Middleware\AccountGuard;
use App\Http\Middleware\CatatLogKeamanan;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SecurityHeaders;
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
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [SecurityHeaders::class, CatatLogKeamanan::class]);
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'account' => AccountGuard::class,
        ]);
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function ($response, Throwable $e, \Illuminate\Http\Request $request) {
            if ($response->getStatusCode() === 419) {
                return redirect()->route('login')->with('error', 'Sesi Anda telah kedaluwarsa. Silakan muat ulang dan masuk kembali.');
            }

            return $response;
        });
    })->create();
