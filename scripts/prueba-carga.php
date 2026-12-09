<?php

/**
 * Prueba de carga para RNF-02: 20 usuarios concurrentes consultando el
 * catálogo y las reseñas; el 95 % de las respuestas debe tardar ≤ 3 s.
 *
 * Uso (desde el host, con la aplicación levantada):
 *   php scripts/prueba-carga.php [url_base] [usuarios] [peticiones_por_usuario]
 *   php scripts/prueba-carga.php http://localhost:8010 20 50
 *
 * Cada usuario virtual recorre las páginas en orden aleatorio sin tiempo de
 * espera entre peticiones (más exigente que un uso real). Se usa curl_multi
 * para mantener siempre "usuarios" peticiones en curso.
 */

$base = rtrim($argv[1] ?? 'http://localhost:8010', '/');
$usuarios = (int) ($argv[2] ?? 20);
$porUsuario = (int) ($argv[3] ?? 50);
$limite = 3.0;

// Rutas de consulta (se excluye la descarga de archivos, como indica RNF-02).
$rutas = [
    '/', '/profesores', '/materias', '/buscar?q=base', '/buscar?q=ing',
    '/api/profesores', '/api/materias',
];
for ($id = 1; $id <= 10; $id++) {
    $rutas[] = "/profesores/{$id}";
    $rutas[] = "/materias/{$id}";
    $rutas[] = "/profesores/{$id}?orden=mayor";
    $rutas[] = "/api/profesores/{$id}/resenas";
}
$rutas[] = '/materias/1?pestana=recursos';

// Cola de trabajo: usuarios × peticiones, con el recorrido de cada usuario mezclado.
$cola = [];
for ($u = 0; $u < $usuarios; $u++) {
    for ($i = 0; $i < $porUsuario; $i++) {
        $cola[] = $rutas[random_int(0, count($rutas) - 1)];
    }
}
shuffle($cola);

$multi = curl_multi_init();
$tiempos = [];
$porRuta = [];
$errores = 0;
$enCurso = 0;

$lanzar = function () use (&$cola, $multi, $base, &$enCurso) {
    $ruta = array_pop($cola);
    $h = curl_init($base.$ruta);
    curl_setopt_array($h, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => [str_starts_with($ruta, '/api/') ? 'Accept: application/json' : 'Accept: text/html'],
        CURLOPT_PRIVATE => $ruta,
    ]);
    curl_multi_add_handle($multi, $h);
    $enCurso++;
};

$inicio = microtime(true);
for ($i = 0; $i < $usuarios && $cola; $i++) {
    $lanzar();
}

do {
    curl_multi_exec($multi, $activos);
    curl_multi_select($multi, 0.05);

    while ($info = curl_multi_info_read($multi)) {
        $h = $info['handle'];
        $ruta = curl_getinfo($h, CURLINFO_PRIVATE);
        $codigo = curl_getinfo($h, CURLINFO_RESPONSE_CODE);
        $segundos = curl_getinfo($h, CURLINFO_TOTAL_TIME);

        if ($info['result'] !== CURLE_OK || $codigo >= 400) {
            $errores++;
        } else {
            $tiempos[] = $segundos;
            $clave = preg_replace('/\d+/', '{id}', strtok($ruta, '?')).(str_contains($ruta, '?') ? ' (con filtros)' : '');
            $porRuta[$clave][] = $segundos;
        }

        curl_multi_remove_handle($multi, $h);
        curl_close($h);
        $enCurso--;

        if ($cola) {
            $lanzar();
        }
    }
} while ($enCurso > 0);

$duracion = microtime(true) - $inicio;
curl_multi_close($multi);

function percentil(array $valores, float $p): float
{
    sort($valores);

    return $valores[max(0, (int) ceil($p / 100 * count($valores)) - 1)] ?? 0.0;
}

$total = count($tiempos) + $errores;
$dentro = count(array_filter($tiempos, fn ($t) => $t <= $limite));
$porcentaje = $total ? 100 * $dentro / $total : 0;

printf("Prueba de carga RNF-02 — %s\n", date('Y-m-d H:i'));
printf("Destino: %s · %d usuarios concurrentes · %d peticiones\n\n", $base, $usuarios, $total);
printf("%-34s %6s %8s %8s %8s\n", 'Ruta', 'n', 'p50 (s)', 'p95 (s)', 'max (s)');
ksort($porRuta);
foreach ($porRuta as $ruta => $valores) {
    printf("%-34s %6d %8.3f %8.3f %8.3f\n", $ruta, count($valores), percentil($valores, 50), percentil($valores, 95), max($valores));
}
printf("%'-70s\n", '');
printf("%-34s %6d %8.3f %8.3f %8.3f\n\n", 'TOTAL', count($tiempos), percentil($tiempos, 50), percentil($tiempos, 95), $tiempos ? max($tiempos) : 0);
printf("Errores (HTTP ≥ 400 o red): %d\n", $errores);
printf("Rendimiento: %.1f peticiones/s en %.1f s\n", $total / $duracion, $duracion);
printf("Respuestas ≤ %.0f s: %.1f %% (requisito: ≥ 95 %%)\n", $limite, $porcentaje);
printf("Resultado: %s\n", $porcentaje >= 95 && $errores === 0 ? 'CUMPLE RNF-02' : 'NO CUMPLE RNF-02');

exit($porcentaje >= 95 ? 0 : 1);
