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
        // Búsqueda sin tildes: "algebra" encuentra "Álgebra".
        DB::statement('CREATE EXTENSION IF NOT EXISTS unaccent');

        Schema::create('profesores', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120);
            $table->string('departamento', 120)->nullable();
            $table->text('descripcion')->nullable();
            $table->boolean('activo')->default(true);
            // Dato derivado de las reseñas vigentes; se recalcula en la misma transacción.
            $table->decimal('promedio', 3, 2)->nullable();
            $table->unsignedInteger('total_resenas')->default(0);
            $table->timestamps();
        });

        // Sin nombres idénticos, sin importar mayúsculas (RF-12).
        DB::statement('CREATE UNIQUE INDEX profesores_nombre_unico ON profesores (lower(nombre))');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profesores');
    }
};
