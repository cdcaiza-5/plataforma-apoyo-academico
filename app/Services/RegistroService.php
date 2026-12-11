<?php

namespace App\Services;

use App\Exceptions\CodigoInvalidoException;
use App\Exceptions\CorreoNoEnviadoException;
use App\Mail\CodigoRegistro;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class RegistroService
{
    public function __construct(private AutenticacionService $autenticacion) {}

    public function solicitar(string $nombre, string $email, string $password): string
    {
        $id = (string) Str::uuid();
        $codigo = (string) random_int(100000, 999999);

        DB::table('registros_pendientes')->insert([
            'id' => $id,
            'nombre' => $nombre,
            'email' => $email,
            'password' => Hash::make($password),
            'codigo' => Hash::make($codigo),
            'expira_en' => now()->addMinutes(10),
        ]);

        try {
            Mail::to($email)->send(new CodigoRegistro($codigo));
        } catch (TransportExceptionInterface $e) {
            DB::table('registros_pendientes')->where('id', $id)->delete();
            report($e);
            Log::channel('autenticacion')->error('Código de registro no enviado', [
                'registro' => $id,
                'error' => $e::class,
            ]);

            throw new CorreoNoEnviadoException();
        }

        // Sin correo ni código: el id basta para seguir el registro hasta su confirmación.
        Log::channel('autenticacion')->info('Código de registro enviado', ['registro' => $id]);

        return $id;
    }

    public function confirmar(string $id, string $codigo): User
    {
        $usuario = DB::transaction(function () use ($id, $codigo) {
            $consulta = DB::table('registros_pendientes')->where('id', $id);
            $registro = $consulta->lockForUpdate()->first();

            $motivo = match (true) {
                ! $registro => 'inexistente',
                now()->gte($registro->expira_en) => 'expirado',
                $registro->intentos >= 5 => 'agotado',
                ! Hash::check($codigo, $registro->codigo) => 'incorrecto',
                default => null,
            };

            if ($motivo !== null) {
                // Un código incorrecto gasta un intento; el resto no cambia la fila.
                if ($motivo === 'incorrecto') {
                    $consulta->increment('intentos');
                }

                Log::channel('autenticacion')->warning('Código de registro rechazado', [
                    'registro' => $id,
                    'motivo' => $motivo,
                    'intentos' => $registro ? $registro->intentos + ($motivo === 'incorrecto' ? 1 : 0) : null,
                ]);

                return null;
            }

            $usuario = $this->autenticacion->registrar($registro->nombre, $registro->email, $registro->password);
            $consulta->delete();

            return $usuario;
        });

        if (! $usuario) {
            throw new CodigoInvalidoException();
        }

        return $usuario;
    }
}
