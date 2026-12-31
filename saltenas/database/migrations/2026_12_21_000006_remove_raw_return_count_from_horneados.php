<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('produccion_horneados') && Schema::hasColumn('produccion_horneados', 'cantidad_regresadas_crudas')) {
            Schema::table('produccion_horneados', function (Blueprint $table) {
                $table->dropColumn('cantidad_regresadas_crudas');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('produccion_horneados') && !Schema::hasColumn('produccion_horneados', 'cantidad_regresadas_crudas')) {
            Schema::table('produccion_horneados', function (Blueprint $table) {
                $table->unsignedInteger('cantidad_regresadas_crudas')->default(0);
            });
        }
    }
};
