<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\SecurityHeaders;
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
        // Alias middleware Role-Based Access Control, contoh: ->middleware('role:mentor').
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);

        // Security header dipasang pada seluruh route web.
        $middleware->web(append: [
            SecurityHeaders::class,
        ]);

        // Tamu diarahkan ke halaman login; pengguna yang sudah login diarahkan ke beranda perannya.
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => route($request->user()->role->homeRoute()));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
