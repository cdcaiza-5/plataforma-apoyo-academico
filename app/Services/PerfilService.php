<?php

namespace App\Services;

use App\Exceptions\ContrasenaIncorrectaException;
use App\Exceptions\NombreDuplicadoException;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * Datos de la propia cuenta (RF-03). El correo no se modifica en esta versión.
 */
class PerfilService
{
    public function __construct(private JwtService $jwt) {}

    public function actualizarNombre(User $usuario, string $nombre): void
    {
        $usuario->name = trim($nombre);

        try {
            DB::transaction(fn () => $usuario->save());
        } catch (UniqueConstraintViolationException) {
            throw new NombreDuplicadoException('una cuenta', $usuario->name);
        }

        Log::channel('autenticacion')->info('Nombre de usuario actualizado', ['usuario' => $usuario->id]);
    }

    /**
     * Cambia la contraseña e invalida todos los tokens emitidos antes.
     * Devuelve un token nuevo para el dispositivo que hizo el cambio.
     */
    public function cambiarContrasena(User $usuario, string $actual, string $nueva): string
    {
        if (! Hash::check($actual, $usuario->password)) {
            Log::channel('autenticacion')->warning('Cambio de contraseña rechazado', ['usuario' => $usuario->id]);

            throw new ContrasenaIncorrectaException();
        }

        $usuario->password = $nueva;
        $usuario->tokens_validos_desde = now();
        $usuario->save();

        Log::channel('autenticacion')->info('Contraseña cambiada; tokens anteriores invalidados', ['usuario' => $usuario->id]);

        return $this->jwt->emitir($usuario);
    }
}
