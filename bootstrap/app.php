<?php

use App\Http\Middleware\SoloAdministrador;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withBroadcasting(__DIR__.'/../routes/channels.php', ['middleware' => ['web', 'auth']])
    ->withMiddleware(function (Middleware $middleware): void {
        // El JWT ya viene firmado: se guarda tal cual en la cookie (sin cifrar con APP_KEY).
        $middleware->encryptCookies(except: ['jwt']);

        $middleware->alias([
            'admin' => SoloAdministrador::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('inicio'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // API: explicar por qué se rechaza el token.
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => 'No autenticado: falta el token, es inválido, expiró o fue revocado.',
                ], 401);
            }
        });

        // Web: demasiados intentos de inicio de sesión se informan en el mismo formulario.
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return back()
                    ->withInput($request->except('password'))
                    ->with('error', 'Demasiados intentos. Espera un minuto antes de volver a intentarlo.');
            }
        });
    })->create();
