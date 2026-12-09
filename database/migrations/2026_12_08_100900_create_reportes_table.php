<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reportes', function (Blueprint $table) {
            $table->id();
            // Autor del reporte (RF-13).
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('resena_id')->nullable()->constrained('resenas')->cascadeOnDelete();
            $table->foreignId('comentario_id')->nullable()->constrained('comentarios')->cascadeOnDelete();
            $table->string('motivo', 30);
            $table->text('detalle')->nullable();
            $table->string('estado', 15)->default('pendiente');
            $table->string('decision', 15)->nullable();
            $table->foreignId('resuelto_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resuelto_en')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'resena_id']);
            $table->unique(['user_id', 'comentario_id']);
            $table->index(['estado', 'created_at']);
        });

        DB::statement('ALTER TABLE reportes ADD CONSTRAINT reportes_un_contenido CHECK ((resena_id IS NULL) <> (comentario_id IS NULL))');
        DB::statement("ALTER TABLE reportes ADD CONSTRAINT reportes_estado_valido CHECK (estado IN ('pendiente', 'resuelto'))");
        DB::statement("ALTER TABLE reportes ADD CONSTRAINT reportes_decision_valida CHECK (decision IS NULL OR decision IN ('conservado', 'retirado'))");
        // Un reporte resuelto siempre tiene decisión, y uno pendiente no la tiene.
        DB::statement("ALTER TABLE reportes ADD CONSTRAINT reportes_resuelto_con_decision CHECK ((estado = 'resuelto') = (decision IS NOT NULL))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reportes');
    }
};
