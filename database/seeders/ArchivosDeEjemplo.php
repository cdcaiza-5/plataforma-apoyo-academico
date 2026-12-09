<?php

namespace Database\Seeders;

use App\Models\Archivo;
use App\Services\ArchivoService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Genera PDF y PNG válidos (sin dependencias externas) para los datos de
 * ejemplo y los guarda en el mismo disco privado que usa ArchivoService.
 */
class ArchivosDeEjemplo
{
    /**
     * @param  list<string>  $lineas
     */
    public static function pdf(string $nombre, string $titulo, array $lineas): Archivo
    {
        return self::guardar($nombre, 'pdf', 'application/pdf', self::contenidoPdf($titulo, $lineas));
    }

    /**
     * @param  list<array{int, int, int, int, array{int, int, int}}>  $cajas  [x, y, ancho, alto, [r, g, b]]
     */
    public static function png(string $nombre, int $ancho, int $alto, array $cajas): Archivo
    {
        return self::guardar($nombre, 'png', 'image/png', self::contenidoPng($ancho, $alto, $cajas));
    }

    private static function guardar(string $nombre, string $extension, string $mime, string $bytes): Archivo
    {
        $ruta = 'archivos/'.now()->format('Y/m').'/'.Str::random(40).'.'.$extension;
        Storage::disk(ArchivoService::DISCO)->put($ruta, $bytes);

        return new Archivo([
            'nombre_original' => $nombre,
            'ruta' => $ruta,
            'mime' => $mime,
            'tamano' => strlen($bytes),
        ]);
    }

    /**
     * PDF 1.4 de una página con Helvetica (WinAnsi para tildes y eñes).
     *
     * @param  list<string>  $lineas
     */
    private static function contenidoPdf(string $titulo, array $lineas): string
    {
        $texto = fn (string $s) => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], mb_convert_encoding($s, 'Windows-1252', 'UTF-8'));

        $flujo = "0.12 0.45 0.33 rg 0 792 m 612 792 l 612 742 l 0 742 l f\n";
        $flujo .= "BT /F2 20 Tf 1 1 1 rg 56 760 Td (".$texto($titulo).") Tj ET\n";
        $flujo .= "BT /F1 11 Tf 0.15 0.15 0.15 rg 56 700 Td 16 TL\n";
        foreach ($lineas as $linea) {
            $flujo .= '('.$texto($linea).") Tj T*\n";
        }
        $flujo .= "ET\n";
        $flujo .= "BT /F1 8 Tf 0.5 0.5 0.5 rg 56 40 Td (".$texto('Material de ejemplo · Plataforma de Apoyo Académico').") Tj ET\n";

        $objetos = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
            '<< /Length '.strlen($flujo)." >>\nstream\n".$flujo."endstream",
        ];

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $posiciones = [];
        foreach ($objetos as $i => $objeto) {
            $posiciones[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n".$objeto."\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objetos) + 1)."\n0000000000 65535 f \n";
        foreach ($posiciones as $posicion) {
            $pdf .= sprintf("%010d 00000 n \n", $posicion);
        }

        return $pdf."trailer\n<< /Size ".(count($objetos) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }

    /**
     * PNG RGB de 8 bits: fondo claro y cajas de colores (un "diagrama" simple).
     *
     * @param  list<array{int, int, int, int, array{int, int, int}}>  $cajas
     */
    private static function contenidoPng(int $ancho, int $alto, array $cajas): string
    {
        $crudo = '';
        for ($y = 0; $y < $alto; $y++) {
            $fila = str_repeat("\xF5\xF5\xF4", $ancho);
            foreach ($cajas as [$cx, $cy, $cw, $ch, [$r, $g, $b]]) {
                if ($y >= $cy && $y < $cy + $ch) {
                    $borde = $y === $cy || $y === $cy + $ch - 1;
                    $pixel = $borde ? chr(intdiv($r, 2)).chr(intdiv($g, 2)).chr(intdiv($b, 2)) : chr($r).chr($g).chr($b);
                    $fila = substr_replace($fila, str_repeat($pixel, $cw), $cx * 3, $cw * 3);
                }
            }
            $crudo .= "\x00".$fila;
        }

        $bloque = fn (string $tipo, string $datos) => pack('N', strlen($datos)).$tipo.$datos.pack('N', crc32($tipo.$datos));

        return "\x89PNG\r\n\x1A\n"
            .$bloque('IHDR', pack('NNCCCCC', $ancho, $alto, 8, 2, 0, 0, 0))
            .$bloque('IDAT', gzcompress($crudo, 9))
            .$bloque('IEND', '');
    }
}
