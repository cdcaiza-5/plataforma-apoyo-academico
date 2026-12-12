<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comentarios', fn (Blueprint $table) => $table->boolean('anonimo')->default(false));

        Schema::create('presencias', function (Blueprint $table) {
            $table->uuid('jti')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('emitido_en');
            $table->timestamp('visible_hasta')->index();
            $table->index(['user_id', 'visible_hasta']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presencias');
        Schema::table('comentarios', fn (Blueprint $table) => $table->dropColumn('anonimo'));
    }
};
