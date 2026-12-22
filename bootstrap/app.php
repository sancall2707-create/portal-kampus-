<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Percayai hanya proxy lokal (nginx di server yang sama); jangan '*'
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);

        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        // Pastikan cookie session bisa bekerja baik di HTTPS tunnel maupun HTTP biasa
        $middleware->encryptCookies(except: []);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
