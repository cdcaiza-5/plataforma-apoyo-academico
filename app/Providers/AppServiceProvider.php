<?php

namespace App\Providers;

use App\Services\JwtService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Guards sin sesión: en cada petición se lee el JWT, se verifica su firma
        // y se obtiene el usuario. Ver config/auth.php.
        Auth::viaRequest('jwt-cookie', function (Request $request) {
            return $this->app->make(JwtService::class)->autenticar($request->cookie(config('jwt.cookie')), $request);
        });

        Auth::viaRequest('jwt-bearer', function (Request $request) {
            return $this->app->make(JwtService::class)->autenticar($request->bearerToken(), $request);
        });

        Carbon::setLocale(config('app.locale'));

        // Una cuenta bloqueada por moderación solo puede consultar: las vistas
        // ocultan las acciones que el middleware CuentaActiva rechazaría.
        // @activo: sesión iniciada y sin bloqueo. @bloqueado: sesión iniciada y bloqueada.
        Blade::if('activo', fn () => auth()->user()?->estaBloqueado() === false);
        Blade::if('bloqueado', fn () => auth()->user()?->estaBloqueado() === true);

        // URLs en español: /crear y /editar.
        Route::resourceVerbs(['create' => 'crear', 'edit' => 'editar']);

        // Los identificadores en las URLs son numéricos (/recursos/crear no choca con /recursos/{recurso}).
        foreach (['profesor', 'materia', 'resena', 'comentario', 'recurso', 'archivo', 'favorito', 'reporte'] as $parametro) {
            Route::pattern($parametro, '[0-9]+');
        }
    }
}
