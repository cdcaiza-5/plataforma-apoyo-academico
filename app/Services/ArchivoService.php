<?php

namespace App\Services;

use App\Exceptions\ArchivoInvalidoException;
use App\Models\AdjuntoMensaje;
use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Validación y almacenamiento de adjuntos (RF-10, RNF-06).
 */
class ArchivoService
{
    public const TAMANO_MAXIMO = 10 * 1024 * 1024;

    public const DISCO = 'local';

    /** Extensión permitida => tipo MIME que debe tener su contenido. */
    public const TIPOS = [
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
    ];

    private const TIPOS_CHAT = ['gif' => 'image/gif', 'webp' => 'image/webp'] + self::TIPOS;

    /** Variantes del tipo declarado que envían algunos navegadores. */
    private const ALIAS_DECLARADOS = [
        'application/pdf' => ['application/pdf', 'application/x-pdf'],
        'image/jpeg' => ['image/jpeg', 'image/jpg', 'image/pjpeg'],
        'image/png' => ['image/png', 'image/x-png'],
    ];

    /**
     * Comprueba extensión, tipo declarado y contenido real del archivo.
     */
    public function validar(UploadedFile $archivo, bool $paraChat = false): void
    {
        $nombre = $archivo->getClientOriginalName();

        if (! $archivo->isValid()) {
            throw new ArchivoInvalidoException($nombre, 'no se recibió completo (¿supera 10 MB?)');
        }

        if ($archivo->getSize() === 0) {
            throw new ArchivoInvalidoException($nombre, 'está vacío');
        }

        if ($archivo->getSize() > self::TAMANO_MAXIMO) {
            throw new ArchivoInvalidoException($nombre, 'supera el máximo de 10 MB');
        }

        // 1. Extensión
        $extension = strtolower($archivo->getClientOriginalExtension());

        $tipos = $paraChat ? self::TIPOS_CHAT : self::TIPOS;
        $esperado = $tipos[$extension] ?? null;

        if ($esperado === null) {
            $permitidos = $paraChat ? 'PDF, JPG, PNG, WebP y GIF' : 'PDF, JPG y PNG';
            throw new ArchivoInvalidoException($nombre, 'solo se permiten archivos '.$permitidos);
        }

        // 2. Tipo declarado por el navegador
        if (! in_array(strtolower((string) $archivo->getClientMimeType()), self::ALIAS_DECLARADOS[$esperado] ?? [$esperado], true)) {
            throw new ArchivoInvalidoException($nombre, 'el tipo declarado no coincide con la extensión');
        }

        // 3. Contenido: fileinfo lee los primeros bytes ("números mágicos") del
        // archivo recibido; no depende del nombre ni de lo que diga el cliente.
        $real = (new finfo(FILEINFO_MIME_TYPE))->file($archivo->getRealPath());

        if ($real !== $esperado) {
            throw new ArchivoInvalidoException($nombre, 'su contenido no corresponde a un '.strtoupper($extension).' válido');
        }
    }

    /**
     * Valida todos y luego los guarda con nombres internos generados.
     *
     * @param  array<int, UploadedFile>  $archivos
     * @return array<int, array{nombre_original: string, ruta: string, mime: string, tamano: int}>
     */
    public function guardarTodos(array $archivos, ?int $chatId = null): array
    {
        foreach ($archivos as $archivo) {
            $this->validar($archivo, paraChat: $chatId !== null);
        }

        $directorio = $chatId === null ? 'archivos/'.now()->format('Y/m') : 'chats/'.$chatId;

        $guardados = [];

        try {
            foreach ($archivos as $archivo) {
                // store() usa un nombre aleatorio de 40 caracteres; el nombre original solo se muestra.
                $ruta = $archivo->store($directorio, self::DISCO);

                if ($ruta === false) {
                    throw new RuntimeException('No se pudo escribir el archivo en el almacenamiento');
                }

                $guardados[] = [
                    'nombre_original' => mb_substr(basename($archivo->getClientOriginalName()), 0, 255),
                    'ruta' => $ruta,
                    'mime' => $archivo->getMimeType(),
                    'tamano' => $archivo->getSize(),
                ];
            }
        } catch (Throwable $e) {
            $this->eliminar(array_column($guardados, 'ruta'));

            throw $e;
        }

        return $guardados;
    }

    public function servirAdjuntoMensaje(AdjuntoMensaje $adjunto)
    {
        $disco = Storage::disk(self::DISCO);
        abort_unless($disco->exists($adjunto->ruta), 404);

        return $disco->response($adjunto->ruta, $adjunto->nombre_original, [
            'Content-Type' => $adjunto->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], $adjunto->esImagen() ? 'inline' : 'attachment');
    }

    /**
     * @param  array<int, string>  $rutas
     */
    public function eliminar(array $rutas): void
    {
        if ($rutas !== []) {
            Storage::disk(self::DISCO)->delete($rutas);
        }
    }
}
