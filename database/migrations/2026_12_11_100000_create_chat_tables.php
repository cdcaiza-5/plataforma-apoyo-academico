<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participante_a')->constrained('users')->cascadeOnDelete();
            $table->foreignId('participante_b')->constrained('users')->cascadeOnDelete();
            $table->string('origen', 40);
            $table->foreignId('resena_id')->nullable()->constrained('resenas')->nullOnDelete();
            $table->foreignId('recurso_id')->nullable()->constrained('recursos')->nullOnDelete();
            $table->timestamps();
            $table->unique(['participante_a', 'participante_b', 'origen']);
            $table->index('participante_b');
        });

        Schema::create('mensajes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversacion_id')->constrained('conversaciones')->cascadeOnDelete();
            $table->foreignId('autor_id')->constrained('users')->cascadeOnDelete();
            $table->text('texto')->nullable();
            $table->string('gif')->nullable();
            $table->timestamps();
            $table->index(['conversacion_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mensajes');
        Schema::dropIfExists('conversaciones');
    }
};
