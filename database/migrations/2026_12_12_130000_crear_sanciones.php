<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Las sanciones pasan de tres columnas en users (una sola advertencia, bloqueo
 * permanente) a una tabla propia: cada advertencia o bloqueo tiene motivo,
 * vencimiento, quién la impuso y quién la levantó, y queda en el historial.
 * La decisión del reporte vuelve a describir solo el contenido.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sanciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('tipo', 20);
            $table->text('motivo');
            // Sin vencimiento solo para bloqueos «hasta que se levante».
            $table->timestamp('vence_en')->nullable();
            $table->foreignId('impuesta_por')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reporte_id')->nullable()->constrained('reportes')->nullOnDelete();
            $table->timestamp('levantada_en')->nullable();
            $table->foreignId('levantada_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'tipo']);
        });

        DB::statement("ALTER TABLE sanciones ADD CONSTRAINT sanciones_tipo_valido CHECK (tipo IN ('advertencia', 'bloqueo'))");
        DB::statement("ALTER TABLE sanciones ADD CONSTRAINT sanciones_advertencia_vence CHECK (tipo = 'bloqueo' OR vence_en IS NOT NULL)");
        DB::statement('ALTER TABLE sanciones ADD CONSTRAINT sanciones_vence_despues CHECK (vence_en IS NULL OR vence_en > created_at)');
        DB::statement("ALTER TABLE sanciones ADD CONSTRAINT sanciones_con_motivo CHECK (btrim(motivo) <> '')");

        $this->trasladarSancionesAnteriores();

        DB::table('reportes')->whereIn('decision', ['advertido', 'bloqueado'])->update(['decision' => 'conservado']);
        DB::statement('ALTER TABLE reportes DROP CONSTRAINT reportes_decision_valida');
        DB::statement("ALTER TABLE reportes ADD CONSTRAINT reportes_decision_valida CHECK (decision IS NULL OR decision IN ('conservado', 'retirado'))");

        Schema::table('users', fn (Blueprint $table) => $table->dropColumn([
            'advertencia_moderacion', 'advertido_en', 'bloqueado_en',
        ]));
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('advertencia_moderacion')->nullable();
            $table->timestamp('advertido_en')->nullable();
            $table->timestamp('bloqueado_en')->nullable();
        });

        DB::statement('ALTER TABLE reportes DROP CONSTRAINT reportes_decision_valida');
        DB::statement("ALTER TABLE reportes ADD CONSTRAINT reportes_decision_valida CHECK (decision IS NULL OR decision IN ('conservado', 'retirado', 'advertido', 'bloqueado'))");

        // El esquema anterior guarda una sola advertencia y un bloqueo sin fin.
        foreach (DB::table('sanciones')->orderBy('created_at')->get() as $sancion) {
            $vigente = $sancion->levantada_en === null && ($sancion->vence_en === null || $sancion->vence_en > now());

            if ($sancion->tipo === 'advertencia') {
                DB::table('users')->where('id', $sancion->user_id)->update([
                    'advertencia_moderacion' => $sancion->motivo,
                    'advertido_en' => $sancion->created_at,
                ]);
            } elseif ($vigente) {
                DB::table('users')->where('id', $sancion->user_id)->update(['bloqueado_en' => $sancion->created_at]);
            }

            if ($sancion->reporte_id !== null) {
                DB::table('reportes')->where('id', $sancion->reporte_id)->where('decision', 'conservado')
                    ->update(['decision' => $sancion->tipo === 'advertencia' ? 'advertido' : 'bloqueado']);
            }
        }

        Schema::dropIfExists('sanciones');
    }

    /**
     * Cada cuenta advertida o bloqueada conserva su sanción. Se enlaza con el
     * último reporte que la aplicó, si se encuentra.
     */
    private function trasladarSancionesAnteriores(): void
    {
        $cuentas = DB::table('users')
            ->where(fn ($q) => $q->whereNotNull('advertido_en')->orWhereNotNull('bloqueado_en'))
            ->get(['id', 'advertencia_moderacion', 'advertido_en', 'bloqueado_en']);

        foreach ($cuentas as $cuenta) {
            $motivo = trim((string) $cuenta->advertencia_moderacion) ?: 'Sanción registrada antes del historial de sanciones.';

            if ($cuenta->advertido_en !== null) {
                $this->insertarSancion($cuenta->id, 'advertencia', $motivo, $cuenta->advertido_en,
                    date('Y-m-d H:i:s', strtotime($cuenta->advertido_en.' +30 days')));
            }

            if ($cuenta->bloqueado_en !== null) {
                $this->insertarSancion($cuenta->id, 'bloqueo', $motivo, $cuenta->bloqueado_en, null);
            }
        }
    }

    private function insertarSancion(int $cuenta, string $tipo, string $motivo, string $desde, ?string $vence): void
    {
        $reporte = DB::table('reportes as r')
            ->leftJoin('resenas as re', 're.id', '=', 'r.resena_id')
            ->leftJoin('comentarios as co', 'co.id', '=', 'r.comentario_id')
            ->leftJoin('mensajes as me', 'me.id', '=', 'r.mensaje_id')
            ->where('r.decision', $tipo === 'advertencia' ? 'advertido' : 'bloqueado')
            ->whereRaw('COALESCE(re.user_id, co.user_id, me.autor_id) = ?', [$cuenta])
            ->orderByDesc('r.resuelto_en')
            ->first(['r.id', 'r.resuelto_por']);

        DB::table('sanciones')->insert([
            'user_id' => $cuenta,
            'tipo' => $tipo,
            'motivo' => $motivo,
            'vence_en' => $vence,
            'impuesta_por' => $reporte?->resuelto_por,
            'reporte_id' => $reporte?->id,
            'created_at' => $desde,
            'updated_at' => $desde,
        ]);
    }
};
