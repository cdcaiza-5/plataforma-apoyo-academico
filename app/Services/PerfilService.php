<?php

namespace App\Services;

use App\Exceptions\ArchivoInvalidoException;
use App\Exceptions\ContrasenaIncorrectaException;
use App\Exceptions\NombreDuplicadoException;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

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

    public function actualizarFoto(User $usuario, UploadedFile $foto): void
    {
        $disco = Storage::disk(ArchivoService::DISCO);
        $ruta = $foto->store('perfiles', ArchivoService::DISCO);

        if ($ruta === false) {
            Log::channel('autenticacion')->warning('Foto de perfil rechazada: no se pudo guardar', ['usuario' => $usuario->id]);

            throw new ArchivoInvalidoException($foto->getClientOriginalName(), 'no se pudo guardar, intenta de nuevo');
        }

        try {
            $anterior = DB::transaction(function () use ($usuario, $ruta) {
                $cuenta = User::lockForUpdate()->findOrFail($usuario->id);
                $anterior = $cuenta->foto_perfil;
                $cuenta->foto_perfil = $ruta;
                $cuenta->save();

                return $anterior;
            });
        } catch (Throwable $e) {
            $disco->delete($ruta);
            throw $e;
        }

        if ($anterior !== null) {
            $disco->delete($anterior);
        }

        Log::channel('autenticacion')->info('Foto de perfil actualizada', ['usuario' => $usuario->id]);
    }

    /**
     * Pasos de bienvenida de una cuenta de estudiante y si ya los cumplió. Se deducen de lo que la
     * cuenta hizo (una reseña aunque luego la borrara, una reacción o un comentario, un favorito,
     * la foto), sin registrar nada aparte. Devuelve null cuando el panel no corresponde:
     * administración, cuenta bloqueada, panel oculto o todos los pasos cumplidos.
     *
     * @return array{resena: bool, interaccion: bool, favorito: bool, foto: bool}|null
     */
    public function primerosPasos(User $usuario): ?array
    {
        if ($usuario->esAdministrador() || $usuario->bienvenida_oculta_en !== null || $usuario->estaBloqueado()) {
            return null;
        }

        $actividad = User::whereKey($usuario->id)->withExists([
            'resenas as con_resena' => fn ($consulta) => $consulta->withTrashed(),
            'reacciones as con_reaccion',
            'comentarios as con_comentario' => fn ($consulta) => $consulta->withTrashed(),
            'favoritos as con_favorito',
        ])->firstOrFail();

        $pasos = [
            'resena' => (bool) $actividad->con_resena,
            'interaccion' => $actividad->con_reaccion || $actividad->con_comentario,
            'favorito' => (bool) $actividad->con_favorito,
            'foto' => $actividad->foto_perfil !== null,
        ];

        return in_array(false, $pasos, true) ? $pasos : null;
    }

    /** Oculta el panel de bienvenida; repetirlo conserva la fecha original. */
    public function ocultarBienvenida(User $usuario): void
    {
        DB::transaction(fn () => User::whereKey($usuario->id)->whereNull('bienvenida_oculta_en')
            ->update(['bienvenida_oculta_en' => now()]));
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

        // El JWT guarda la hora en segundos. Si la marca fuera «ahora», un token emitido
        // en este mismo segundo con la contraseña anterior seguiría sirviendo. La marca es
        // el inicio del segundo siguiente; el token nuevo se emite desde ella y la
        // tolerancia de reloj (jwt.tolerancia) lo acepta de inmediato.
        $usuario->password = $nueva;
        $usuario->tokens_validos_desde = now()->startOfSecond()->addSecond();
        $usuario->save();

        Log::channel('autenticacion')->info('Contraseña cambiada; tokens anteriores invalidados', ['usuario' => $usuario->id]);

        return $this->jwt->emitir($usuario);
    }
}
