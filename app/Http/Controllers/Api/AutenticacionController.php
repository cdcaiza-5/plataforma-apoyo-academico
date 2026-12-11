<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\PlataformaException;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegistroRequest;
use App\Http\Resources\UsuarioResource;
use App\Services\AutenticacionService;
use App\Services\JwtService;
use App\Services\RegistroService;
use Illuminate\Http\Request;

/**
 * Mismo AutenticacionService que la web; aquí el token se entrega en el cuerpo
 * y el cliente lo envía después en la cabecera Authorization: Bearer.
 */
class AutenticacionController extends Controller
{
    public function registrar(RegistroRequest $request, RegistroService $servicio)
    {
        try {
            $id = $servicio->solicitar($request->validated('name'), $request->validated('email'), $request->validated('password'));
        } catch (PlataformaException $e) {
            return response()->json(['message' => $e->getMessage()], $e->estadoHttp());
        }

        return response()->json(['registro_id' => $id, 'expira_en_segundos' => 600], 202);
    }

    public function confirmarRegistro(Request $request, RegistroService $servicio, JwtService $jwt)
    {
        $datos = $request->validate([
            'registro_id' => ['required', 'uuid'],
            'codigo' => ['required', 'string', 'regex:/^[0-9]{6}$/'],
        ]);

        try {
            $usuario = $servicio->confirmar($datos['registro_id'], $datos['codigo']);
        } catch (PlataformaException $e) {
            return response()->json(['message' => $e->getMessage()], $e->estadoHttp());
        }

        return $this->respuestaToken($usuario, $jwt->emitir($usuario), $jwt, 201);
    }

    public function iniciarSesion(LoginRequest $request, AutenticacionService $servicio, JwtService $jwt)
    {
        try {
            [$usuario, $token] = $servicio->iniciarSesion($request->validated('email'), $request->validated('password'), $request->ip());
        } catch (PlataformaException $e) {
            return response()->json(['message' => $e->getMessage()], $e->estadoHttp());
        }

        return $this->respuestaToken($usuario, $token, $jwt);
    }

    public function yo(Request $request)
    {
        return new UsuarioResource($request->user());
    }

    public function cerrarSesion(Request $request, AutenticacionService $servicio)
    {
        $servicio->cerrarSesion($request->attributes->get('jwt'));

        return response()->json(['message' => 'Sesión cerrada: el token fue revocado.']);
    }

    private function respuestaToken($usuario, string $token, JwtService $jwt, int $estado = 200)
    {
        return response()->json([
            'token' => $token,
            'tipo' => 'Bearer',
            'expira_en_segundos' => $jwt->minutosDeVida() * 60,
            'usuario' => [
                'id' => $usuario->id,
                'nombre' => $usuario->name,
                'rol' => $usuario->rol->value,
            ],
        ], $estado);
    }
}
