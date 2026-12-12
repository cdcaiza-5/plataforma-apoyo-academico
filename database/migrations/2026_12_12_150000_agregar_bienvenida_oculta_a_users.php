<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Panel «Primeros pasos» del inicio: cuándo lo ocultó la cuenta. Nulo = se muestra
| mientras falte algún paso. Se guarda en la base, no en el navegador, para que valga
| en cualquier dispositivo.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->timestamp('bienvenida_oculta_en')->nullable());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('bienvenida_oculta_en'));
    }
};
