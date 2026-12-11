<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('resenas', fn (Blueprint $table) => $table->string('clave_demo', 100)->nullable()->unique());
    }

    public function down(): void
    {
        Schema::table('resenas', function (Blueprint $table) {
            $table->dropUnique(['clave_demo']);
            $table->dropColumn('clave_demo');
        });
    }
};
