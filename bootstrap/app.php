<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Session\TokenMismatchException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn () => route('auth.login'));
        $middleware->web(append: [\App\Http\Middleware\EnsureActiveAccount::class]);
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash('cf-turnstile-response');
        $exceptions->render(function (TokenMismatchException $e, $request) {
            return redirect()->route('auth.login')
                ->withInput($request->except('_token', 'password', 'password_confirmation', 'cf-turnstile-response'))
                ->with('error', 'Halaman login telah kedaluwarsa. Silakan coba login kembali.');
        });
    })->create();
