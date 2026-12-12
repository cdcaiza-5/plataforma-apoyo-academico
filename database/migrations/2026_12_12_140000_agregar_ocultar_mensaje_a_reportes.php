<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Quien reporta un mensaje puede ocultarlo en su propio chat. No se borra nada:
 * el autor lo sigue viendo y administración lo revisa desde el reporte.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reportes', function (Blueprint $table) {
            $table->boolean('oculta_mensaje')->default(false);
        });

        DB::statement('ALTER TABLE reportes ADD CONSTRAINT reportes_oculta_solo_mensajes CHECK (NOT oculta_mensaje OR mensaje_id IS NOT NULL)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE reportes DROP CONSTRAINT reportes_oculta_solo_mensajes');

        Schema::table('reportes', fn (Blueprint $table) => $table->dropColumn('oculta_mensaje'));
    }
};
