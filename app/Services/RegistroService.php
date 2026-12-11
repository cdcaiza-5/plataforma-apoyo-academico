<?php

namespace App\Services;

use App\Mail\CodigoRegistro;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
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

            throw ValidationException::withMessages(['email' => 'No pudimos enviar el código. Intenta de nuevo más tarde.']);
        }

        return $id;
    }

    public function confirmar(string $id, string $codigo): User
    {
        $usuario = DB::transaction(function () use ($id, $codigo) {
            $consulta = DB::table('registros_pendientes')->where('id', $id);
            $registro = $consulta->lockForUpdate()->first();

            if (! $registro || now()->gte($registro->expira_en) || $registro->intentos >= 5) {
                return null;
            }

            if (! Hash::check($codigo, $registro->codigo)) {
                $consulta->increment('intentos');

                return null;
            }

            $usuario = $this->autenticacion->registrar($registro->nombre, $registro->email, $registro->password);
            $consulta->delete();

            return $usuario;
        });

        if (! $usuario) {
            throw ValidationException::withMessages(['codigo' => 'Código incorrecto, expirado o agotado. Solicita uno nuevo si ya no puedes usarlo.']);
        }

        return $usuario;
    }
}
