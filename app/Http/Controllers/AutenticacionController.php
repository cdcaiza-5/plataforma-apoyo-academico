<?php

namespace App\Http\Controllers;

use App\Exceptions\CodigoInvalidoException;
use App\Exceptions\PlataformaException;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegistroRequest;
use App\Services\AutenticacionService;
use App\Services\JwtService;
use App\Services\RegistroService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

class AutenticacionController extends Controller
{
    public function mostrarRegistro()
    {
        return view('auth.registro');
    }

    public function registrar(RegistroRequest $request, RegistroService $servicio)
    {
        try {
            $id = $servicio->solicitar($request->validated('name'), $request->validated('email'), $request->validated('password'));
        } catch (PlataformaException $e) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => $e->getMessage()]);
        }
        $request->session()->put('registro_pendiente', $id);

        return redirect()->route('registro.codigo')
            ->with('exito', 'Enviamos el código al correo que ingresaste.');
    }

    public function mostrarCodigo(Request $request)
    {
        return $request->session()->has('registro_pendiente')
            ? view('auth.verificar-registro')
            : redirect()->route('registro');
    }

    public function confirmarRegistro(Request $request, RegistroService $servicio, JwtService $jwt)
    {
        $id = $request->session()->get('registro_pendiente');
        if ($id === null) {
            return redirect()->route('registro');
        }

        $datos = $request->validate(['codigo' => ['required', 'string', 'regex:/^[0-9]{6}$/']]);
        try {
            $usuario = $servicio->confirmar($id, $datos['codigo']);
        } catch (CodigoInvalidoException $e) {
            // Se queda en la pantalla del código: puede corregir un error de tipeo.
            return back()->withErrors(['codigo' => $e->getMessage()]);
        } catch (PlataformaException $e) {
            // Otro dato dejó de ser válido (p. ej. el correo ya se registró): se empieza de nuevo.
            $request->session()->forget('registro_pendiente');

            return redirect()->route('registro')->with('error', $e->getMessage());
        }

        $request->session()->forget('registro_pendiente');
        $request->session()->regenerate();

        return redirect()->route('inicio')
            ->withCookie($this->cookieJwt($request, $jwt->emitir($usuario)))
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
