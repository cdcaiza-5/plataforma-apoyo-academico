<?php

namespace App\Http\Requests;

/**
 * Primera barrera para adjuntos (RNF-06). ArchivoService vuelve a comprobar
 * extensión, tipo declarado y contenido antes de guardar.
 */
trait ReglasArchivos
{
    /**
     * @return array<string, array<int, string>>
     */
    protected function reglasArchivos(bool $obligatorio): array
    {
        return [
            'archivos' => [$obligatorio ? 'required' : 'nullable', 'array', $obligatorio ? 'min:1' : 'min:0', 'max:5'],
            'archivos.*' => ['file', 'max:10240', 'extensions:pdf,jpg,jpeg,png', 'mimes:pdf,jpg,jpeg,png'],
        ];
    }
}
