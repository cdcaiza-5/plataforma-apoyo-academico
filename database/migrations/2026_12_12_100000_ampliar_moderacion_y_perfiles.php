<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('foto_perfil')->nullable();
            $table->text('advertencia_moderacion')->nullable();
            $table->timestamp('advertido_en')->nullable();
            $table->timestamp('bloqueado_en')->nullable();
        });

        Schema::create('bloqueos_chat', function (Blueprint $table) {
            $table->foreignId('bloqueante_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('bloqueado_id')->constrained('users')->cascadeOnDelete();
            $table->primary(['bloqueante_id', 'bloqueado_id']);
        });

        Schema::table('reportes', function (Blueprint $table) {
            $table->foreignId('mensaje_id')->nullable()->constrained('mensajes')->cascadeOnDelete();
            $table->unique(['user_id', 'mensaje_id']);
            $table->index('mensaje_id');
        });

        DB::statement('ALTER TABLE reportes DROP CONSTRAINT reportes_un_contenido, DROP CONSTRAINT reportes_decision_valida');
        DB::statement('ALTER TABLE reportes ADD CONSTRAINT reportes_un_contenido CHECK (num_nonnulls(resena_id, comentario_id, mensaje_id) = 1)');
        DB::statement("ALTER TABLE reportes ADD CONSTRAINT reportes_decision_valida CHECK (decision IS NULL OR decision IN ('conservado', 'retirado', 'advertido', 'bloqueado'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE reportes DROP CONSTRAINT reportes_un_contenido, DROP CONSTRAINT reportes_decision_valida');
        DB::table('reportes')->whereNotNull('mensaje_id')->delete();
        DB::table('reportes')->whereIn('decision', ['advertido', 'bloqueado'])->update(['decision' => 'conservado']);
        Schema::table('reportes', fn (Blueprint $table) => $table->dropConstrainedForeignId('mensaje_id'));
        DB::statement('ALTER TABLE reportes ADD CONSTRAINT reportes_un_contenido CHECK ((resena_id IS NULL) <> (comentario_id IS NULL))');
        DB::statement("ALTER TABLE reportes ADD CONSTRAINT reportes_decision_valida CHECK (decision IS NULL OR decision IN ('conservado', 'retirado'))");

        Schema::dropIfExists('bloqueos_chat');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn([
            'foto_perfil', 'advertencia_moderacion', 'advertido_en', 'bloqueado_en',
        ]));
    }
};
