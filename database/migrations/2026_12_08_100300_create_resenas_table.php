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
        Schema::create('resenas', function (Blueprint $table) {
            $table->id();
            // El autor se guarda siempre, aunque la reseña sea anónima (RF-14).
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            // Una reseña pertenece a un profesor O a una materia (ver CHECK abajo).
            $table->foreignId('profesor_id')->nullable()->constrained('profesores')->restrictOnDelete();
            $table->foreignId('materia_id')->nullable()->constrained('materias')->restrictOnDelete();
            $table->text('texto');
            $table->unsignedTinyInteger('calificacion');
            $table->boolean('anonima')->default(false);
            $table->boolean('retirada_por_moderacion')->default(false);
            $table->timestamps();
            // Eliminar = ocultar: los reportes y el historial conservan la referencia.
            $table->softDeletes();

            $table->index(['profesor_id', 'deleted_at']);
            $table->index(['materia_id', 'deleted_at']);
        });

        DB::statement('ALTER TABLE resenas ADD CONSTRAINT resenas_un_objetivo CHECK ((profesor_id IS NULL) <> (materia_id IS NULL))');
        DB::statement('ALTER TABLE resenas ADD CONSTRAINT resenas_calificacion_1_a_5 CHECK (calificacion BETWEEN 1 AND 5)');
        DB::statement("ALTER TABLE resenas ADD CONSTRAINT resenas_texto_no_vacio CHECK (length(trim(texto)) > 0)");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('resenas');
    }
};
