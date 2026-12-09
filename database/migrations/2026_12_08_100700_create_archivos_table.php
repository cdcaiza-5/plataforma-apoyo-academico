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
        Schema::create('archivos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resena_id')->nullable()->constrained('resenas')->cascadeOnDelete();
            $table->foreignId('recurso_id')->nullable()->constrained('recursos')->cascadeOnDelete();
            $table->string('nombre_original');
            // Nombre interno generado por el sistema (RNF-06).
            $table->string('ruta')->unique();
            $table->string('mime', 100);
            $table->unsignedInteger('tamano');
            $table->timestamps();
        });

        DB::statement('ALTER TABLE archivos ADD CONSTRAINT archivos_una_publicacion CHECK ((resena_id IS NULL) <> (recurso_id IS NULL))');
        DB::statement('ALTER TABLE archivos ADD CONSTRAINT archivos_tamano_maximo CHECK (tamano <= 10485760)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('archivos');
    }
};
