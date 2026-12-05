<?php

use App\Http\Middleware\ExigirAceiteRegulamento;
use App\Http\Middleware\IsAdmin;
use App\Http\Middleware\NotBlocked;
use App\Http\Middleware\RegistrarAtalhos;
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
        $middleware->web(append: [ExigirAceiteRegulamento::class, RegistrarAtalhos::class]);
        $middleware->alias([
            'IsAdmin' => IsAdmin::class,
            'NotBlocked' => NotBlocked::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
