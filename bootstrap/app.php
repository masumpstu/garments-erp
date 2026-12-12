<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

// First run on shared hosting: create .env from .env.example with a fresh key (no Terminal needed).
$base = dirname(__DIR__);
if (! file_exists($base.'/.env') && file_exists($base.'/.env.example')) {
    $env = file_get_contents($base.'/.env.example');
    $env = preg_replace('/^APP_KEY=.*$/m', 'APP_KEY=base64:'.base64_encode(random_bytes(32)), $env);
    @file_put_contents($base.'/.env', $env);
}

return Application::configure(basePath: $base)
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\EnsureInstalled::class,
            \App\Http\Middleware\SetLocale::class,
        ]);
        $middleware->alias([
            'perm' => \App\Http\Middleware\CheckPermission::class,
            'active' => \App\Http\Middleware\ActiveUser::class,
        ]);
        $middleware->redirectGuestsTo('/login');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
