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
        Schema::create('materias', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120);
            $table->string('codigo', 20)->nullable()->unique();
            $table->text('descripcion')->nullable();
            $table->boolean('activo')->default(true);
            $table->decimal('promedio', 3, 2)->nullable();
            $table->unsignedInteger('total_resenas')->default(0);
            $table->timestamps();
        });

        DB::statement('CREATE UNIQUE INDEX materias_nombre_unico ON materias (lower(nombre))');

        // Qué profesores dictan cada materia (para enlazar las fichas).
        Schema::create('materia_profesor', function (Blueprint $table) {
            $table->foreignId('materia_id')->constrained('materias')->cascadeOnDelete();
            $table->foreignId('profesor_id')->constrained('profesores')->cascadeOnDelete();
            $table->primary(['materia_id', 'profesor_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('materia_profesor');
        Schema::dropIfExists('materias');
    }
};
