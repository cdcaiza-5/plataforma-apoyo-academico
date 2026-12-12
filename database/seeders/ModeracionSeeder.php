<?php

namespace Database\Seeders;

use App\Enums\DecisionReporte;
use App\Enums\EstadoReporte;
use App\Enums\MotivoReporte;
use App\Models\Comentario;
use App\Models\Favorito;
use App\Models\Recurso;
use App\Models\Reporte;
use App\Models\Resena;
use App\Models\User;

/**
 * Favoritos del estudiante de demostración y reportes (pendientes y resueltos)
 * para que el panel de moderación tenga datos.
 */
class ModeracionSeeder extends SeederDemostracion
{
    public function run(): void
    {
        $usuario = fn (string $nombre) => User::where('name', $nombre)->firstOrFail();
        $admin = $usuario('admin');
        $demo = $usuario('estudiante');

        // Favoritos del estudiante de demostración.
        Resena::where('user_id', '!=', $demo->id)->where('calificacion', '>=', 4)->oldest('id')->limit(3)->get()
            ->each(fn ($r) => Favorito::create(['user_id' => $demo->id, 'resena_id' => $r->id, 'created_at' => now()->subDays(5), 'updated_at' => now()->subDays(5)]));
        Recurso::where('user_id', '!=', $demo->id)->oldest('id')->limit(2)->get()
            ->each(fn ($r) => Favorito::create(['user_id' => $demo->id, 'recurso_id' => $r->id, 'created_at' => now()->subDays(3), 'updated_at' => now()->subDays(3)]));

        $poo = Resena::where('clave_demo', 'poo-materia')->firstOrFail();
        $web = Resena::where('clave_demo', 'web-campana')->firstOrFail();

        // 1) Dos reportes pendientes sobre la misma publicación de demostración.
        $this->reportar($poo, null, $usuario('valeria_g'), MotivoReporte::Otro, 'Sugiero comprobar a qué semestre se refiere.', 30);
        $this->reportar($poo, null, $usuario('dani.p'), MotivoReporte::Otro, 'Me queda la duda de si describe el mismo curso.', 20);

        // 2) Comentario de ejemplo enviado a revisión.
        $comentario = Comentario::create([
            'resena_id' => $web->id,
            'user_id' => $usuario('nico.b')->id,
            'anonimo' => true,
            'texto' => '¿Alguien sabe dónde podemos conseguir apuntes para la próxima semana?',
            'created_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ]);
        $this->reportar(null, $comentario, $usuario('camila.v'), MotivoReporte::Otro, 'Tal vez esta consulta debería ir en Recursos.', 8);

        // 3) Reseña con un reporte que no procede, pendiente.
        $discutida = Resena::where('clave_demo', 'calidad-materia')->firstOrFail();
        $this->reportar($discutida, null, $usuario($discutida->user_id === $usuario('joel.m')->id ? 'ana.lu' : 'joel.m'), MotivoReporte::Falso, 'No estoy de acuerdo con la calificación.', 4);

        // 4) Spam ya retirado por un administrador.
        $spam = Resena::create([
            'user_id' => $usuario('andres.f')->id,
            'materia_id' => $web->materia_id,
            'clave_demo' => 'moderacion-recurso-retirado',
            'texto' => 'Ofrezco paquetes de resúmenes para varias materias. Pueden escribirme para más información.',
            'calificacion' => 5,
            'anonima' => false,
            'created_at' => now()->subDays(12),
            'updated_at' => now()->subDays(12),
        ]);
        $reporteSpam = $this->reportar($spam, null, $usuario('majo.s'), MotivoReporte::Spam, null, 60 * 24 * 11);
        $reporteSpam->forceFill([
            'estado' => EstadoReporte::Resuelto,
            'decision' => DecisionReporte::Retirado,
            'resuelto_por' => $admin->id,
            'resuelto_en' => now()->subDays(10),
        ])->save();
        $spam->forceFill(['retirada_por_moderacion' => true])->save();
        $spam->delete();

        // 5) Reporte resuelto conservando el contenido.
        $conservada = Resena::where('calificacion', 3)->oldest('id')->firstOrFail();
        $reporteConservado = $this->reportar($conservada, null, $usuario($conservada->user_id === $usuario('sofi.e')->id ? 'mateo.r' : 'sofi.e'), MotivoReporte::Otro, 'Creo que exagera.', 60 * 24 * 6);
        $reporteConservado->forceFill([
            'estado' => EstadoReporte::Resuelto,
            'decision' => DecisionReporte::Conservado,
            'resuelto_por' => $admin->id,
            'resuelto_en' => now()->subDays(5),
        ])->save();
    }

    private function reportar(?Resena $resena, ?Comentario $comentario, User $reportante, MotivoReporte $motivo, ?string $detalle, int $minutosAtras): Reporte
    {
        return Reporte::create([
            'user_id' => $reportante->id,
            'resena_id' => $resena?->id,
            'comentario_id' => $comentario?->id,
            'motivo' => $motivo,
            'detalle' => $detalle,
            'estado' => EstadoReporte::Pendiente,
            'created_at' => now()->subMinutes($minutosAtras),
            'updated_at' => now()->subMinutes($minutosAtras),
        ]);
    }
}
