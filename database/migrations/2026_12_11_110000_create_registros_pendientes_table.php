<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registros_pendientes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nombre', 40);
            $table->string('email');
            $table->string('password');
            $table->string('codigo');
            $table->unsignedSmallInteger('intentos')->default(0);
            $table->timestamp('expira_en')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registros_pendientes');
    }
};
