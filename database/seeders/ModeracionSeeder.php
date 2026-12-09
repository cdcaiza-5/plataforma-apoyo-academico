<?php

namespace Database\Seeders;

use App\Enums\DecisionReporte;
use App\Enums\EstadoReporte;
use App\Enums\MotivoReporte;
use App\Models\Comentario;
use App\Models\Favorito;
use App\Models\Profesor;
use App\Models\Recurso;
use App\Models\Reporte;
use App\Models\Resena;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Favoritos del estudiante de demostración y reportes (pendientes y resueltos)
 * para que el panel de moderación tenga datos.
 */
class ModeracionSeeder extends Seeder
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

        $cardenas = Profesor::where('nombre', 'Ing. Fernando Cárdenas')->firstOrFail();
        $salazar = Profesor::where('nombre', 'Dr. Mauricio Salazar')->firstOrFail();

        // 1) Reseña ofensiva con dos reportes pendientes de estudiantes distintos.
        $ofensiva = Resena::create([
            'user_id' => $usuario('kevin_t')->id,
            'profesor_id' => $cardenas->id,
            'texto' => 'El peor profesor de la universidad, no sabe nada y encima se burla de los estudiantes. No pierdan su tiempo con este señor.',
            'calificacion' => 1,
            'anonima' => true,
            'created_at' => now()->subDays(2),
            'updated_at' => now()->subDays(2),
        ]);
        $this->reportar($ofensiva, null, $usuario('valeria_g'), MotivoReporte::Ofensivo, 'Es un ataque personal, no una opinión sobre la clase.', 30);
        $this->reportar($ofensiva, null, $usuario('dani.p'), MotivoReporte::Ofensivo, null, 20);

        // 2) Comentario con datos personales, pendiente.
        $resenaSalazar = Resena::where('profesor_id', $salazar->id)->oldest('id')->firstOrFail();
        $comentario = Comentario::create([
            'resena_id' => $resenaSalazar->id,
            'user_id' => $usuario('nico.b')->id,
            'texto' => 'Si quieren los exámenes pasados escríbanle a mi compañero al 0991234567, él los vende.',
            'created_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ]);
        $this->reportar(null, $comentario, $usuario('camila.v'), MotivoReporte::DatosPersonales, 'Publica un número de teléfono.', 8);

        // 3) Reseña con un reporte que no procede, pendiente.
        $discutida = Resena::where('calificacion', '<=', 2)->where('id', '!=', $ofensiva->id)->oldest('id')->firstOrFail();
        $this->reportar($discutida, null, $usuario($discutida->user_id === $usuario('joel.m')->id ? 'ana.lu' : 'joel.m'), MotivoReporte::Falso, 'No estoy de acuerdo con la calificación.', 4);

        // 4) Spam ya retirado por un administrador.
        $spam = Resena::create([
            'user_id' => $usuario('andres.f')->id,
            'materia_id' => $resenaSalazar->profesor->materias()->value('materias.id'),
            'texto' => 'Vendo resúmenes y deberes resueltos de todas las materias, precios por WhatsApp. ¡Aprovechen!',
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
