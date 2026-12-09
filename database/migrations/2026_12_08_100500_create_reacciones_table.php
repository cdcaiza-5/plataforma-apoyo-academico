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
        Schema::create('reacciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resena_id')->constrained('resenas')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('tipo', 20);
            $table->timestamps();

            // Una sola reacción activa por usuario y reseña (RF-09).
            $table->unique(['resena_id', 'user_id']);
        });

        DB::statement("ALTER TABLE reacciones ADD CONSTRAINT reacciones_tipo_valido CHECK (tipo IN ('util', 'me_encanta', 'divertido', 'sorpresa', 'desacuerdo'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reacciones');
    }
};
