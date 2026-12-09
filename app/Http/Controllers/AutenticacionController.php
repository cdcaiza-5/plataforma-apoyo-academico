<?php

namespace App\Http\Controllers;

use App\Exceptions\PlataformaException;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegistroRequest;
use App\Services\AutenticacionService;
use App\Services\JwtService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

class AutenticacionController extends Controller
{
    public function mostrarRegistro()
    {
        return view('auth.registro');
    }

    public function registrar(RegistroRequest $request, AutenticacionService $servicio)
    {
        try {
            $servicio->registrar($request->validated('name'), $request->validated('email'), $request->validated('password'));
            [$usuario, $token] = $servicio->iniciarSesion($request->validated('email'), $request->validated('password'), $request->ip());
        } catch (PlataformaException $e) {
            return back()->withInput($request->except('password', 'password_confirmation'))->with('error', $e->getMessage());
        }

        return redirect()->route('inicio')
            ->withCookie($this->cookieJwt($request, $token))
            ->with('exito', "¡Bienvenido, {$usuario->name}! Tu cuenta fue creada.");
    }

    public function mostrarLogin()
    {
        return view('auth.login');
    }

    public function iniciarSesion(LoginRequest $request, AutenticacionService $servicio)
    {
        try {
            [$usuario, $token] = $servicio->iniciarSesion($request->validated('email'), $request->validated('password'), $request->ip());
        } catch (PlataformaException $e) {
            return back()->withInput($request->only('email'))->with('error', $e->getMessage());
        }

        return redirect()->intended(route('inicio'))
            ->withCookie($this->cookieJwt($request, $token))
            ->with('exito', "Hola de nuevo, {$usuario->name}.");
    }

    public function cerrarSesion(Request $request, AutenticacionService $servicio)
    {
        $servicio->cerrarSesion($request->attributes->get('jwt'));
        $request->session()->regenerateToken();

        return redirect()->route('inicio')
            ->withoutCookie(config('jwt.cookie'))
            ->with('exito', 'Cerraste sesión correctamente.');
    }

    /**
     * Cookie HttpOnly (JavaScript no puede leer el token) y SameSite=Lax.
     */
    public static function cookieJwt(Request $request, string $token): Cookie
    {
        return cookie(
            name: config('jwt.cookie'),
            value: $token,
            minutes: app(JwtService::class)->minutosDeVida(),
            secure: $request->isSecure(),
            httpOnly: true,
            sameSite: 'lax',
        );
    }
}
