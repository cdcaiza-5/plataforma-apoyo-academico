<?php

use App\Models\Materia;
use App\Models\Profesor;
use App\Services\JwtService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Clave HS256 con la que se firman los JWT (equivalente a key:generate).
| Cambiarla invalida todos los tokens emitidos.
*/
Artisan::command('jwt:secreto {--force : Reemplaza la clave actual (cierra todas las sesiones)}', function () {
    $ruta = base_path('.env');
    $contenido = (string) file_get_contents($ruta);

    if (preg_match('/^JWT_SECRET=\S+/m', $contenido) && ! $this->option('force')) {
        $this->warn('JWT_SECRET ya tiene un valor. Usa --force para reemplazarlo.');

        return;
    }

    $linea = 'JWT_SECRET='.base64_encode(random_bytes(48));
    $contenido = preg_match('/^JWT_SECRET=.*$/m', $contenido)
        ? preg_replace('/^JWT_SECRET=.*$/m', $linea, $contenido)
        : rtrim($contenido).PHP_EOL.$linea.PHP_EOL;

    file_put_contents($ruta, $contenido);
    $this->info('JWT_SECRET generado en .env');
})->purpose('Genera la clave para firmar los JWT');

/*
| La revocación de un JWT solo importa mientras el token no haya expirado.
| El nodo scheduler borra las filas que ya no protegen nada.
*/
Artisan::command('tokens:purgar', function (JwtService $jwt) {
    $borrados = $jwt->purgarRevocados();

    $this->info("Tokens revocados purgados: {$borrados}");
})->purpose('Borra las revocaciones de JWT ya expirados');

Schedule::command('tokens:purgar')->hourly();
Schedule::call(fn () => DB::table('registros_pendientes')->where('expira_en', '<=', now())->delete())
    ->name('registros-pendientes:purgar')->hourly();

/*
| Verificación de consistencia: recalcula los promedios desde las reseñas.
| Si la aplicación es correcta, no debería cambiar ningún valor.
*/
Artisan::command('resenas:recalcular', function () {
    $cambios = 0;

    foreach ([Profesor::class, Materia::class] as $modelo) {
        foreach ($modelo::pluck('id') as $id) {
            DB::transaction(function () use ($modelo, $id, &$cambios) {
                $registro = $modelo::lockForUpdate()->find($id);
                $antes = [$registro->promedio, $registro->total_resenas];
                $registro->recalcularPromedio();

                if ($antes !== [$registro->promedio, $registro->total_resenas]) {
                    $cambios++;
                    $this->warn("{$registro->tipo()} {$registro->id}: {$antes[0]} ({$antes[1]}) → {$registro->promedio} ({$registro->total_resenas})");
                }
            });
        }
    }

    $this->info("Promedios corregidos: {$cambios}");
})->purpose('Recalcula promedio y total de reseñas de cada profesor y materia');
