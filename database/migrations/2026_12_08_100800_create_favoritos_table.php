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
        Schema::create('favoritos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('resena_id')->nullable()->constrained('resenas')->cascadeOnDelete();
            $table->foreignId('recurso_id')->nullable()->constrained('recursos')->cascadeOnDelete();
            $table->timestamps();

            // Sin duplicados del mismo elemento (RF-15). En PostgreSQL los NULL no chocan entre sí.
            $table->unique(['user_id', 'resena_id']);
            $table->unique(['user_id', 'recurso_id']);
        });

        DB::statement('ALTER TABLE favoritos ADD CONSTRAINT favoritos_un_elemento CHECK ((resena_id IS NULL) <> (recurso_id IS NULL))');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('favoritos');
    }
};
