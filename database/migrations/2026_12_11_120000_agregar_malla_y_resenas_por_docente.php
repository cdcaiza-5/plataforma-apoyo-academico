<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('materias', fn (Blueprint $table) => $table->unsignedSmallInteger('semestre')->nullable()->index());
        DB::statement('ALTER TABLE materias ADD CONSTRAINT materias_semestre_valido CHECK (semestre BETWEEN 1 AND 8)');
        Schema::create('materia_prerrequisito', function (Blueprint $table) {
            $table->foreignId('materia_id')->constrained('materias')->cascadeOnDelete();
            $table->foreignId('prerrequisito_id')->constrained('materias')->cascadeOnDelete();
            $table->primary(['materia_id', 'prerrequisito_id']);
            $table->index('prerrequisito_id');
        });
        DB::statement('ALTER TABLE materia_prerrequisito ADD CHECK (materia_id <> prerrequisito_id)');
        DB::statement('ALTER TABLE resenas DROP CONSTRAINT resenas_un_objetivo');
        DB::statement('ALTER TABLE resenas ADD CONSTRAINT resenas_tiene_objetivo CHECK (profesor_id IS NOT NULL OR materia_id IS NOT NULL)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE resenas ADD CONSTRAINT resenas_un_objetivo CHECK ((profesor_id IS NULL) <> (materia_id IS NULL))');
        DB::statement('ALTER TABLE resenas DROP CONSTRAINT resenas_tiene_objetivo');
        Schema::dropIfExists('materia_prerrequisito');
        Schema::table('materias', fn (Blueprint $table) => $table->dropColumn('semestre'));
    }
};
