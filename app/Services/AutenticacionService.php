<?php

namespace App\Services;

use App\Enums\Rol;
use App\Exceptions\CorreoDuplicadoException;
use App\Exceptions\CredencialesInvalidasException;
use App\Exceptions\NombreDuplicadoException;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AutenticacionService
{
    public function __construct(private JwtService $jwt) {}

    /**
     * Crea la cuenta de un estudiante (RF-01). La contraseña se guarda con
     * bcrypt gracias al cast "hashed" del modelo (RNF-03).
     */
    public function registrar(string $nombre, string $email, string $password, Rol $rol = Rol::Estudiante): User
    {
        $usuario = new User([
            'name' => trim($nombre),
            'email' => mb_strtolower(trim($email)),
            'password' => $password,
        ]);
        $usuario->rol = $rol;
        $usuario->email_verified_at = now();

        try {
            DB::transaction(fn () => $usuario->save());
        } catch (UniqueConstraintViolationException $e) {
            // Dos registros simultáneos con el mismo correo: la base de datos decide.
            Log::channel('autenticacion')->warning('Registro rechazado: dato duplicado');

            throw str_contains($e->getMessage(), 'email')
                ? new CorreoDuplicadoException()
                : new NombreDuplicadoException('una cuenta', $usuario->name);
        }

        Log::channel('autenticacion')->info('Cuenta registrada', ['usuario' => $usuario->id, 'rol' => $rol->value]);

        return $usuario;
    }

    /**
     * Verifica las credenciales y emite un JWT (RF-02).
     *
     * @return array{0: User, 1: string}
     */
    public function iniciarSesion(string $email, string $password, ?string $ip = null): array
    {
        $usuario = User::where('email', mb_strtolower(trim($email)))->first();

        if ($usuario === null || ! Hash::check($password, $usuario->password)) {
            Log::channel('autenticacion')->warning('Inicio de sesión rechazado', [
                'usuario' => $usuario?->id,
                'ip' => $ip,
            ]);

            throw new CredencialesInvalidasException();
        }

        $token = $this->jwt->emitir($usuario);

        Log::channel('autenticacion')->info('Inicio de sesión', [
            'usuario' => $usuario->id,
            'rol' => $usuario->rol->value,
            'ip' => $ip,
        ]);

        return [$usuario, $token];
    }

    /**
     * Revoca el token actual: aunque alguien lo haya copiado, deja de servir.
     */
    public function cerrarSesion(?object $claims): void
    {
        if ($claims === null) {
            return;
        }

        $this->jwt->revocar($claims);

        Log::channel('autenticacion')->info('Cierre de sesión', ['usuario' => (int) $claims->sub]);
    }
}
