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
        Schema::table('users', function (Blueprint $table) {
            $table->string('rol', 20)->default('estudiante');
            // Tokens emitidos antes de esta fecha dejan de ser válidos (cambio de contraseña).
            $table->timestamp('tokens_validos_desde')->nullable();
            $table->unique('name');
        });

        DB::statement("ALTER TABLE users ADD CONSTRAINT users_rol_valido CHECK (rol IN ('estudiante', 'administrador'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_rol_valido');

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['name']);
            $table->dropColumn(['rol', 'tokens_validos_desde']);
        });
    }
};
