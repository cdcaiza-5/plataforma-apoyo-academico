<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE resenas ALTER COLUMN texto DROP NOT NULL');

        Schema::create('adjuntos_mensaje', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mensaje_id')->constrained('mensajes')->cascadeOnDelete();
            $table->index('mensaje_id');
            $table->string('nombre_original');
            $table->string('ruta')->unique();
            $table->string('mime');
            $table->unsignedInteger('tamano');
        });
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE resenas ALTER COLUMN texto SET NOT NULL');
        Schema::dropIfExists('adjuntos_mensaje');
    }
};
