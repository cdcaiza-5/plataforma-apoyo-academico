<?php

namespace App\Services;

use App\Exceptions\ArchivoInvalidoException;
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

    /** Variantes del tipo declarado que envían algunos navegadores. */
    private const ALIAS_DECLARADOS = [
        'application/pdf' => ['application/pdf', 'application/x-pdf'],
        'image/jpeg' => ['image/jpeg', 'image/jpg', 'image/pjpeg'],
        'image/png' => ['image/png', 'image/x-png'],
    ];

    /**
     * Comprueba extensión, tipo declarado y contenido real del archivo.
     */
    public function validar(UploadedFile $archivo): void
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

        if (! isset(self::TIPOS[$extension])) {
            throw new ArchivoInvalidoException($nombre, 'solo se permiten archivos PDF, JPG y PNG');
        }

        $esperado = self::TIPOS[$extension];

        // 2. Tipo declarado por el navegador
        if (! in_array(strtolower((string) $archivo->getClientMimeType()), self::ALIAS_DECLARADOS[$esperado], true)) {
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
    public function guardarTodos(array $archivos): array
    {
        foreach ($archivos as $archivo) {
            $this->validar($archivo);
        }

        $guardados = [];

        try {
            foreach ($archivos as $archivo) {
                // store() usa un nombre aleatorio de 40 caracteres; el nombre original solo se muestra.
                $ruta = $archivo->store('archivos/'.now()->format('Y/m'), self::DISCO);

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
