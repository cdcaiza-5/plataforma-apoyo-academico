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
        Schema::create('comentarios', function (Blueprint $table) {
            $table->id();
            // No existen comentarios sin reseña (RNF-07).
            $table->foreignId('resena_id')->constrained('resenas')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->text('texto');
            $table->boolean('retirado_por_moderacion')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['resena_id', 'deleted_at']);
        });

        DB::statement("ALTER TABLE comentarios ADD CONSTRAINT comentarios_texto_no_vacio CHECK (length(trim(texto)) > 0)");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('comentarios');
    }
};
