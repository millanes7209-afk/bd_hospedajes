<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('preparaciones', function (Blueprint $table) {
            if (!Schema::hasColumn('preparaciones', 'stock_tapas_45')) $table->decimal('stock_tapas_45', 12, 3)->default(0);
            if (!Schema::hasColumn('preparaciones', 'stock_tapas_38')) $table->decimal('stock_tapas_38', 12, 3)->default(0);
        });
        Schema::table('produccion_tandas', function (Blueprint $table) {
            if (!Schema::hasColumn('produccion_tandas', 'cantidad_tapas_45')) $table->decimal('cantidad_tapas_45', 12, 3)->default(0);
            if (!Schema::hasColumn('produccion_tandas', 'cantidad_tapas_38')) $table->decimal('cantidad_tapas_38', 12, 3)->default(0);
        });
        Schema::table('variante_receta', function (Blueprint $table) {
            if (!Schema::hasColumn('variante_receta', 'gramos_por_tapa')) $table->decimal('gramos_por_tapa', 6, 2)->nullable();
        });
        Schema::table('produccion_armados', function (Blueprint $table) {
            if (!Schema::hasColumn('produccion_armados', 'gramos_tapa')) $table->decimal('gramos_tapa', 6, 2)->nullable();
        });
        DB::statement("UPDATE variante_receta vr JOIN preparaciones p ON p.id = vr.preparacion_id SET vr.gramos_por_tapa = 45 WHERE vr.tipo_componente = 'preparacion' AND p.tipo_preparacion = 'masa' AND vr.gramos_por_tapa IS NULL");
        DB::statement("UPDATE produccion_armados pa JOIN preparaciones p ON p.id = pa.tapa_preparacion_id SET pa.gramos_tapa = 45 WHERE p.tipo_preparacion = 'masa' AND pa.gramos_tapa IS NULL");
    }

    public function down(): void
    {
        Schema::table('preparaciones', function (Blueprint $table) {
            if (Schema::hasColumn('preparaciones', 'stock_tapas_45')) $table->dropColumn('stock_tapas_45');
            if (Schema::hasColumn('preparaciones', 'stock_tapas_38')) $table->dropColumn('stock_tapas_38');
        });
        Schema::table('produccion_tandas', function (Blueprint $table) {
            if (Schema::hasColumn('produccion_tandas', 'cantidad_tapas_45')) $table->dropColumn('cantidad_tapas_45');
            if (Schema::hasColumn('produccion_tandas', 'cantidad_tapas_38')) $table->dropColumn('cantidad_tapas_38');
        });
        Schema::table('variante_receta', function (Blueprint $table) {
            if (Schema::hasColumn('variante_receta', 'gramos_por_tapa')) $table->dropColumn('gramos_por_tapa');
        });
        Schema::table('produccion_armados', function (Blueprint $table) {
            if (Schema::hasColumn('produccion_armados', 'gramos_tapa')) $table->dropColumn('gramos_tapa');
        });
    }
};
